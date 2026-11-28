<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Rules\EmailList;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;

#[Title('Settings')]
class Settings extends AdminComponent
{
    protected string $ability = 'admin';

    /** Editable keys: [key => [label, rules, type]]. */
    public const FIELDS = [
        'site_name' => ['Site name', 'required|string|max:60', 'text'],
        'site_tagline' => ['Tagline / short description', 'nullable|string|max:200', 'text'],
        'phone_main' => ['Main phone', 'required|string|max:30', 'text'],
        'phone_mobile' => ['Mobile phone', 'nullable|string|max:30', 'text'],
        'phone_service' => ['Service phone', 'nullable|string|max:30', 'text'],
        'email' => ['Email', 'nullable|email|max:120', 'text'],
        'contact_email' => ['Contact form: send messages to (several addresses separated by commas; empty = Email)', ['nullable', 'string', 'max:500', 'EMAIL_LIST'], 'text'],
        'order_email' => ['Orders: send new orders to (several addresses separated by commas; empty = contact form address)', ['nullable', 'string', 'max:500', 'EMAIL_LIST'], 'text'],
        'order_subject' => ['Orders: email subject for the shop ({number}, {name}, {total}, {site})', 'nullable|string|max:150', 'text'],
        'contact_subject' => ['Contact form: email subject ({name}, {subject}, {site})', 'nullable|string|max:150', 'text'],
        'address' => ['Address', 'nullable|string|max:200', 'text'],
        'address_ru' => ['Address (RU)', 'nullable|string|max:200', 'text'],
        'working_hours_ru' => ['Opening hours (RU)', 'nullable|string|max:200', 'text'],
        'working_hours' => ['Opening hours', 'nullable|string|max:120', 'text'],
        'free_delivery_from' => ['Free delivery from (lei)', 'nullable|numeric|min:0', 'text'],
        'facebook_url' => ['Facebook URL', 'nullable|url|max:255', 'text'],
        'instagram_url' => ['Instagram URL', 'nullable|url|max:255', 'text'],
        'telegram_url' => ['Telegram URL', 'nullable|url|max:255', 'text'],
        'chat_enabled' => ['Chat enabled on the site', 'in:0,1', 'toggle'],
        'chat_model' => ['OpenAI model (empty = from .env)', 'nullable|string|max:60|regex:/^[a-z0-9.\-]+$/', 'text'],
        'chat_greeting_ro' => ['Welcome message (RO)', 'nullable|string|max:300', 'textarea'],
        'chat_greeting_ru' => ['Welcome message (RU)', 'nullable|string|max:300', 'textarea'],
        'chat_instructions' => ['Additional instructions for the assistant', 'nullable|string|max:3000', 'textarea'],
    ];

    public array $values = [];

    public function mount(): void
    {
        $stored = Setting::pluck('value', 'key');
        foreach (array_keys(self::FIELDS) as $k) {
            $this->values[$k] = (string) ($stored[$k] ?? '');
        }
    }

    public function save(): void
    {
        $rules = collect(self::FIELDS)->mapWithKeys(fn ($f, $k) => ["values.{$k}" => is_array($f[1])
            ? array_map(fn ($r) => $r === 'EMAIL_LIST' ? new EmailList : $r, $f[1]) : $f[1]])->all();
        $this->validate($rules);
        foreach (array_keys(self::FIELDS) as $k) {
            Setting::put($k, strip_tags(trim((string) $this->values[$k])));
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
