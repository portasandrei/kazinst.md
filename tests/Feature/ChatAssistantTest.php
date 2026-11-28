<?php

namespace Tests\Feature;

use App\Models\ChatSession;
use App\Services\Chat\OpenAiClient;
use App\Services\Chat\SimulatedChatClient;
use App\Services\ChatAssistant;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class ChatAssistantTest extends ShopTestCase
{
    private function chatSession(string $locale = 'ro'): ChatSession
    {
        return ChatSession::create(['locale' => $locale, 'ip' => '127.0.0.1']);
    }

    private function simulated(): ChatAssistant
    {
        return new ChatAssistant(new SimulatedChatClient);
    }

    public function test_auto_driver_uses_simulator_without_a_key(): void
    {
        config(['shop.openai.key' => null, 'shop.openai.driver' => 'auto']);
        $this->assertInstanceOf(SimulatedChatClient::class, (fn () => $this->client)->call(app(ChatAssistant::class)));

        config(['shop.openai.key' => 'sk-test']);
        $this->assertInstanceOf(OpenAiClient::class, (fn () => $this->client)->call(app(ChatAssistant::class)));
    }

    public function test_simulator_sizes_a_boiler_and_returns_product_cards(): void
    {
        $cat = $this->category();
        $match = $this->product(['name' => ['ro' => 'Centrala pe gaz Ariston 24 kW'], 'regular_price' => 15000], $cat);
        $this->product(['name' => ['ro' => 'Boiler electric 80 l']], $cat);

        $reply = $this->simulated()->reply($this->chatSession(), 'Ce centrală pe gaz pentru 120 m²?');

        $this->assertSame([$match->id], $reply['products']);
        $this->assertStringContainsString('24 kW', $reply['text']);
        $this->assertStringContainsString('Ariston', $reply['text']);
        $this->assertNull($reply['form']);
    }

    public function test_simulator_opens_the_lead_form_for_a_repair(): void
    {
        $reply = $this->simulated()->reply($this->chatSession('ru'), 'Котёл не работает, нужен ремонт');

        $this->assertSame('repair', $reply['form']['type']);
        $this->assertStringContainsString('не работает', $reply['form']['summary']);
        $this->assertStringContainsString('мастера', $reply['text']);
    }

    public function test_simulator_offers_the_form_when_nothing_matches(): void
    {
        $reply = $this->simulated()->reply($this->chatSession(), 'panou solar fotovoltaic');

        $this->assertSame([], $reply['products']);
        $this->assertSame('consultation', $reply['form']['type']);
    }

    public function test_openai_client_runs_the_tool_loop(): void
    {
        $product = $this->product(['name' => ['ro' => 'Boiler electric 80 l']], $this->category('boilere'));

        Http::fakeSequence('api.openai.test/*')
            ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => null, 'tool_calls' => [[
                'id' => 'call_1', 'type' => 'function',
                'function' => ['name' => 'search_products', 'arguments' => '{"query":"boiler 80"}'],
            ]]]]]])
            ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Vă recomand boilerul de 80 l.']]]]);

        $assistant = new ChatAssistant(new OpenAiClient('sk-test', 'https://api.openai.test/v1', 'gpt-4.1-mini'));
        $reply = $assistant->reply($this->chatSession(), 'Boiler 80 litri');

        $this->assertSame('Vă recomand boilerul de 80 l.', $reply['text']);
        $this->assertSame([$product->id], $reply['products']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer sk-test')
            && $r['model'] === 'gpt-4.1-mini' && count($r['tools']) === 3);
        Http::assertSentCount(2);
    }

    public function test_api_failure_falls_back_to_keyword_search(): void
    {
        Http::fake(['api.openai.test/*' => Http::response(['error' => 'down'], 500)]);
        $assistant = new ChatAssistant(new OpenAiClient('sk-test', 'https://api.openai.test/v1', 'gpt-4.1-mini'));

        $reply = $assistant->reply($this->chatSession(), 'repar centrala');

        $this->assertSame('service', $reply['form']['type']);
    }
}
