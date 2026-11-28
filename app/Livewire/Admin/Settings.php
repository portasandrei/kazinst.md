<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Rules\EmailList;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Title;

#[Title('Setări')]
class Settings extends AdminComponent
{
    protected string $ability = 'admin';

    /** Editable keys: [key => [label, rules, type]]. */
    public const FIELDS = [
        'site_name' => ['Nume site', 'required|string|max:60', 'text'],
        'site_tagline' => ['Slogan / descriere scurtă', 'nullable|string|max:200', 'text'],
        'phone_main' => ['Telefon principal', 'required|string|max:30', 'text'],
        'phone_mobile' => ['Telefon mobil', 'nullable|string|max:30', 'text'],
        'phone_service' => ['Telefon service', 'nullable|string|max:30', 'text'],
        'email' => ['Email', 'nullable|email|max:120', 'text'],
        'contact_email' => ['Formular contact: trimite mesajele la (mai multe adrese separate prin virgulă; gol = Email)', ['nullable', 'string', 'max:500', 'EMAIL_LIST'], 'text'],
        'order_email' => ['Comenzi: trimite comenzile noi la (mai multe adrese separate prin virgulă; gol = adresa formularului de contact)', ['nullable', 'string', 'max:500', 'EMAIL_LIST'], 'text'],
        'order_subject' => ['Comenzi: subiectul emailului pentru magazin ({number}, {name}, {total}, {site})', 'nullable|string|max:150', 'text'],
        'contact_subject' => ['Formular contact: subiectul emailului ({name}, {subject}, {site})', 'nullable|string|max:150', 'text'],
        'address' => ['Adresă', 'nullable|string|max:200', 'text'],
        'address_ru' => ['Adresă (RU)', 'nullable|string|max:200', 'text'],
        'working_hours_ru' => ['Program (RU)', 'nullable|string|max:200', 'text'],
        'working_hours' => ['Program', 'nullable|string|max:120', 'text'],
        'free_delivery_from' => ['Livrare gratuită de la (lei)', 'nullable|numeric|min:0', 'text'],
        'facebook_url' => ['Facebook URL', 'nullable|url|max:255', 'text'],
        'instagram_url' => ['Instagram URL', 'nullable|url|max:255', 'text'],
        'telegram_url' => ['Telegram URL', 'nullable|url|max:255', 'text'],
        'chat_enabled' => ['Chat activ pe site', 'in:0,1', 'toggle'],
        'chat_model' => ['Model OpenAI (gol = din .env)', 'nullable|string|max:60|regex:/^[a-z0-9.\-]+$/', 'text'],
        'chat_greeting_ro' => ['Mesaj de bun venit (RO)', 'nullable|string|max:300', 'textarea'],
        'chat_greeting_ru' => ['Mesaj de bun venit (RU)', 'nullable|string|max:300', 'textarea'],
        'chat_instructions' => ['Instrucțiuni suplimentare pentru asistent', 'nullable|string|max:3000', 'textarea'],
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
        $this->toast('Setările au fost salvate.');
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
