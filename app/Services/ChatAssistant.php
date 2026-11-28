<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ChatSession;
use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Shop assistant backed by the OpenAI Chat Completions API with function calling.
 * The model can search the catalogue, read a product and ask the widget to show the contact form.
 * Without an API key it degrades to a keyword product search so the widget still works.
 */
class ChatAssistant
{
    /** @return array{text: string, products: array, form: ?array} */
    public function reply(ChatSession $session, string $userText): array
    {
        $products = [];
        $form = null;

        if (! config('shop.openai.key')) {
            return $this->fallback($userText);
        }

        $messages = [['role' => 'system', 'content' => $this->systemPrompt($session->locale)]];
        foreach ($session->messages()->latest('id')->limit(16)->get()->reverse() as $m) {
            $messages[] = ['role' => $m->role, 'content' => $m->content];
        }
        $messages[] = ['role' => 'user', 'content' => $userText];

        for ($round = 0; $round < 4; $round++) {
            $res = $this->call($messages);
            if (! $res) {
                return $this->fallback($userText, true);
            }
            $msg = $res['choices'][0]['message'];
            if (empty($msg['tool_calls'])) {
                return ['text' => trim((string) ($msg['content'] ?? '')), 'products' => array_values(array_unique($products)), 'form' => $form];
            }
            $messages[] = $msg;
            foreach ($msg['tool_calls'] as $call) {
                $args = json_decode($call['function']['arguments'] ?: '{}', true) ?: [];
                $result = match ($call['function']['name']) {
                    'search_products' => $this->toolSearch($args, $products),
                    'get_product' => $this->toolProduct($args, $products),
                    'show_contact_form' => $this->toolForm($args, $form),
                    default => ['error' => 'unknown tool'],
                };
                $messages[] = ['role' => 'tool', 'tool_call_id' => $call['id'], 'content' => json_encode($result, JSON_UNESCAPED_UNICODE)];
            }
        }

        return ['text' => __('shop.chat_fallback_error'), 'products' => $products, 'form' => $form];
    }

    private function call(array $messages): ?array
    {
        try {
            $res = Http::withToken(config('shop.openai.key'))->timeout(40)
                ->post(rtrim(config('shop.openai.base_url'), '/').'/chat/completions', [
                    'model' => setting('chat_model', config('shop.openai.model')),
                    'messages' => $messages,
                    'tools' => $this->tools(),
                    'temperature' => 0.3,
                    'max_tokens' => 600,
                ]);
            if ($res->failed()) {
                Log::warning('OpenAI chat failed', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);

                return null;
            }

            return $res->json();
        } catch (\Throwable $e) {
            Log::warning('OpenAI chat exception: '.$e->getMessage());

            return null;
        }
    }

    private function systemPrompt(string $locale): string
    {
        $cats = Category::roots()->map(fn ($c) => $c->getTranslation('name', 'ro'))->implode(', ');
        $lang = $locale === 'ru' ? 'Russian' : 'Romanian';
        $extra = trim((string) setting('chat_instructions', ''));

        return <<<TXT
You are the online assistant of Kazinst (kazinst.md), a heating & climate equipment shop and service company in Chișinău, Moldova.
Reply in {$lang} unless the customer writes in another language; then mirror their language. Be concise (max ~90 words), warm and practical.

What the shop sells: {$cats}.
Services: commissioning ("punere în funcțiune"), technical maintenance ("deservire tehnică"), repairs of boilers / heating systems.
Contacts: phone {$this->s('phone_main')}, mobile {$this->s('phone_mobile')}, service {$this->s('phone_service')}; address {$this->s('address')}; hours {$this->s('working_hours')}.
Prices are in MDL (lei).

Rules:
- Use search_products to find real products before recommending anything; never invent products, prices or stock.
- Mention at most 4 products; the widget shows product cards automatically for products you looked up, so don't paste URLs.
- Help size equipment by asking about area (m²), number of rooms, fuel type (gas/electric/solid), hot water needs.
- When the customer wants a technician, installation, repair, a price offer, a callback, or seems ready to buy but unsure, call show_contact_form with the right type and a short summary of their problem. Then tell them to fill in name and phone.
- Never ask for payment details. If unsure about something technical, offer a call with a specialist.
{$extra}
TXT;
    }

    private function s(string $k): string
    {
        return (string) setting($k, '');
    }

    private function tools(): array
    {
        return [
            ['type' => 'function', 'function' => [
                'name' => 'search_products',
                'description' => 'Search the Kazinst catalogue. Returns up to 8 products with id, name, price (MDL), stock and category.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'query' => ['type' => 'string', 'description' => 'Keywords in Romanian, e.g. "centrala gaz 24 kw", "boiler 80 l", "radiator otel"'],
                    'max_price' => ['type' => 'number'],
                    'min_price' => ['type' => 'number'],
                ], 'required' => ['query']],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'get_product',
                'description' => 'Get full details (description, specs) of one product by id.',
                'parameters' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer']], 'required' => ['id']],
            ]],
            ['type' => 'function', 'function' => [
                'name' => 'show_contact_form',
                'description' => 'Show the name + phone form in the chat so a specialist can call the customer back.',
                'parameters' => ['type' => 'object', 'properties' => [
                    'type' => ['type' => 'string', 'enum' => ['consultation', 'installation', 'service', 'repair', 'quote']],
                    'summary' => ['type' => 'string', 'description' => 'Short description of the customer need/problem, in the customer language'],
                    'product_id' => ['type' => 'integer'],
                ], 'required' => ['type', 'summary']],
            ]],
        ];
    }

    private function toolSearch(array $args, array &$found): array
    {
        $q = Product::published()->with('categories');
        $words = collect(preg_split('/\s+/', mb_strtolower((string) ($args['query'] ?? ''))))
            ->filter(fn ($w) => mb_strlen($w) >= 2)->take(5);
        // Match products that contain most keywords (relaxed AND: try all, then fall back to any).
        $hits = (clone $q)->where(function ($w) use ($words) {
            foreach ($words as $word) {
                $w->where('search_text', 'like', '%'.mb_substr($word, 0, 6).'%');
            }
        });
        if (! (clone $hits)->exists()) {
            $hits = (clone $q)->where(function ($w) use ($words) {
                foreach ($words as $word) {
                    $w->orWhere('search_text', 'like', '%'.mb_substr($word, 0, 6).'%');
                }
            });
        }
        if (isset($args['max_price'])) {
            $hits->where('price', '<=', (float) $args['max_price']);
        }
        if (isset($args['min_price'])) {
            $hits->where('price', '>=', (float) $args['min_price']);
        }
        $rows = $hits->orderByRaw("case when stock_status = 'outofstock' then 1 else 0 end")
            ->orderByDesc('total_sales')->limit(8)->get();

        return $rows->map(function ($p) use (&$found) {
            $found[] = $p->id;

            return ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price, 'regular_price' => (float) $p->regular_price,
                'stock' => $p->stock_status, 'category' => $p->canonicalCategory()?->name];
        })->all() ?: ['result' => 'no products found'];
    }

    private function toolProduct(array $args, array &$found): array
    {
        $p = Product::published()->with(['categories', 'specs', 'attributeValues.attribute'])->find((int) ($args['id'] ?? 0));
        if (! $p) {
            return ['error' => 'not found'];
        }
        $found[] = $p->id;

        return [
            'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'price' => (float) $p->price, 'stock' => $p->stock_status,
            'description' => str(strip_tags((string) $p->description))->squish()->limit(900)->toString(),
            'specs' => $p->attributeValues->map(fn ($v) => $v->attribute?->name.': '.$v->value)
                ->concat($p->specs->map(fn ($s) => $s->name.': '.$s->value))->all(),
        ];
    }

    private function toolForm(array $args, ?array &$form): array
    {
        $form = [
            'type' => in_array($args['type'] ?? '', ['consultation', 'installation', 'service', 'repair', 'quote']) ? $args['type'] : 'consultation',
            'summary' => mb_substr((string) ($args['summary'] ?? ''), 0, 500),
            'product_id' => isset($args['product_id']) ? (int) $args['product_id'] : null,
        ];

        return ['shown' => true];
    }

    /** Keyword search reply when no API key is configured or the API is down. */
    private function fallback(string $text, bool $apiDown = false): array
    {
        $found = [];
        $this->toolSearch(['query' => $text], $found);
        $wantsService = preg_match('/(repar|servic|deserv|tehnic|instal|montaj|meșter|mester|ремонт|мастер|сервис|установ|подключ)/iu', $text);
        $form = $wantsService || ! $found ? ['type' => $wantsService ? 'service' : 'consultation', 'summary' => mb_substr($text, 0, 500), 'product_id' => null] : null;

        $msg = $found ? __('shop.chat_found') : __('shop.chat_not_found');
        if ($form) {
            $msg .= ' '.__('shop.chat_leave_contact');
        }

        return ['text' => $msg, 'products' => array_slice($found, 0, 4), 'form' => $form];
    }
}
