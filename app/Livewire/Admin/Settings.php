<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Rules\EmailList;
use App\Rules\TextLines;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;

#[Title('Settings')]
class Settings extends AdminComponent
{
    protected string $ability = 'admin';

    /** Editable keys: [key => [label, rules, type]]. */
    public const FIELDS = [
        'site_name' => ['Site name', 'required|string|max:60', 'text'],
        'company_name' => ['Company legal name (privacy policy, e.g. Kazinst SRL)', 'nullable|string|max:120', 'text'],
        'company_idno' => ['Company IDNO (fiscal code)', 'nullable|string|max:20|regex:/^[0-9]*$/', 'text'],
        'site_tagline' => ['Tagline / short description', 'nullable|string|max:200', 'text'],
        'phone_main' => ['Main phone', 'required|string|max:30', 'text'],
        'phone_mobile' => ['Mobile phone', 'nullable|string|max:30', 'text'],
        'phone_service' => ['Service phone', 'nullable|string|max:30', 'text'],
        'email' => ['Email', 'nullable|email|max:120', 'text'],
        'contact_email' => ['Contact form: recipients (empty = Email above)', ['nullable', 'string', 'max:1000', 'EMAIL_LIST'], 'emails'],
        'order_email' => ['Orders: recipients of new orders (empty = contact form recipients)', ['nullable', 'string', 'max:1000', 'EMAIL_LIST'], 'emails'],
        'order_subject' => ['Orders: email subject for the shop ({number}, {name}, {total}, {site})', 'nullable|string|max:150', 'text'],
        'contact_subject' => ['Contact form: email subject ({name}, {subject}, {site})', 'nullable|string|max:150', 'text'],
        'address' => ['Address', 'nullable|string|max:200', 'text'],
        'address_ru' => ['Address (RU)', 'nullable|string|max:200', 'text'],
        'working_hours_ru' => ['Opening hours (RU)', 'nullable|string|max:200', 'text'],
        'working_hours' => ['Opening hours', 'nullable|string|max:120', 'text'],
        'free_delivery_from' => ['Free delivery from (lei)', 'nullable|numeric|min:0', 'text'],
        'facebook_url' => ['Facebook URL', 'nullable|url|max:255', 'text'],
        'instagram_url' => ['Instagram URL', 'nullable|url|max:255', 'text'],
        'tiktok_url' => ['TikTok URL', 'nullable|url|max:255', 'text'],
        'telegram_url' => ['Telegram URL (also the Telegram contact button)', 'nullable|url|max:255', 'text'],
        'whatsapp_phone' => ['WhatsApp number (empty = no WhatsApp button)', 'nullable|string|max:40|regex:/^[+\d\s()-]+$/', 'text'],
        'viber_phone' => ['Viber number (empty = no Viber button)', 'nullable|string|max:40|regex:/^[+\d\s()-]+$/', 'text'],
        'chat_enabled' => ['Chat enabled on the site', 'in:0,1', 'toggle'],
        'chat_model' => ['OpenAI model (empty = from .env)', 'nullable|string|max:60|regex:/^[a-z0-9.\-]+$/', 'text'],
        'chat_greeting_ro' => ['Welcome message (RO)', 'nullable|string|max:300', 'textarea'],
        'chat_operator_name' => ['Name shown for staff replies (RO)', 'nullable|string|max:60', 'text'],
        'chat_operator_name_ru' => ['Name shown for staff replies (RU)', 'nullable|string|max:60', 'text'],
        'chat_suggestions_ro' => ['Suggested questions (RO)', ['nullable', 'string', 'max:2000', 'TEXT_LINES'], 'lines'],
        'chat_suggestions_ru' => ['Suggested questions (RU)', ['nullable', 'string', 'max:2000', 'TEXT_LINES'], 'lines'],
        'chat_greeting_ru' => ['Welcome message (RU)', 'nullable|string|max:300', 'textarea'],
        'chat_instructions' => ['Additional instructions for the assistant', 'nullable|string|max:3000', 'textarea'],
    ];

    /** Maximum addresses per recipient list (contact form, orders). */
    public const MAX_RECIPIENTS = 10;

    /** Maximum suggested questions per language in the chat. */
    public const MAX_SUGGESTIONS = 8;

    public array $values = [];

    public function mount(): void
    {
        $stored = Setting::pluck('value', 'key');
        foreach (array_keys(self::FIELDS) as $k) {
            $this->values[$k] = (string) ($stored[$k] ?? config("shop.defaults.{$k}", ''));
        }
        // Start from the built-in suggested questions, so they can be edited instead of retyped.
        foreach (['ro', 'ru'] as $locale) {
            if ($this->values['chat_suggestions_'.$locale] === '') {
                $this->values['chat_suggestions_'.$locale] = implode('
', (array) trans('shop.chat_suggestions', [], $locale));
            }
        }
    }

    public function save(): void
    {
        $rules = collect(self::FIELDS)->mapWithKeys(fn ($f, $k) => ["values.{$k}" => is_array($f[1])
            ? array_map(fn ($r) => match ($r) {
                'EMAIL_LIST' => new EmailList(self::MAX_RECIPIENTS), 'TEXT_LINES' => new TextLines(self::MAX_SUGGESTIONS), default => $r
            }, $f[1]) : $f[1]])->all();
        $this->validate($rules);
        foreach (array_keys(self::FIELDS) as $k) {
            $value = strip_tags(trim((string) $this->values[$k]));
            Setting::put($k, self::FIELDS[$k][2] === 'lines' ? implode('
', TextLines::parse($value)) : $value);
        }
        Cache::flush(); // contact data is rendered into cached pages and the sitemap
        $this->toast(__('Settings saved.'));
    }

    public function render()
    {
        return view('livewire.admin.settings', [
            'fields' => self::FIELDS,
            'aiConfigured' => (bool) config('shop.openai.key'),
            'model' => config('shop.openai.model'),
        ]);
    }
}
