<?php

use App\Models\Setting;
use App\Rules\TextLines;
use Illuminate\Support\HtmlString;

if (! function_exists('localized_url')) {
    /** URL for a path in a locale. Romanian (default) has no prefix, Russian uses /ru. */
    function localized_url(string $path = '', ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = trim($path, '/');
        $prefix = $locale === config('shop.default_locale') ? '' : $locale;

        return url(trim($prefix.'/'.$path, '/') ?: '/');
    }
}

if (! function_exists('switch_locale_url')) {
    /** Current URL translated into another locale (same path, other prefix). */
    function switch_locale_url(string $locale): string
    {
        $path = trim(request()->path(), '/');
        foreach (config('shop.locales') as $l) {
            if ($path === $l || str_starts_with($path, $l.'/')) {
                $path = substr($path, strlen($l) + 1);
                break;
            }
        }

        return localized_url($path, $locale);
    }
}

if (! function_exists('media_url')) {
    /** Resized WebP thumbnail URL (generated on first request, then served statically). */
    function media_url(?string $path, int $width = 600): string
    {
        if (! $path) {
            return asset('images/placeholder.svg');
        }
        if (str_starts_with($path, 'http')) {
            return $path;
        }
        $width = collect(config('shop.image_widths'))->first(fn ($w) => $w >= $width) ?? max(config('shop.image_widths'));

        return asset('thumbs/'.$width.'/'.implode('/', array_map('rawurlencode', explode('/', $path))).'.webp');
    }
}

if (! function_exists('media_original')) {
    function media_original(?string $path): string
    {
        return $path ? asset('storage/media/'.implode('/', array_map('rawurlencode', explode('/', $path)))) : asset('images/placeholder.svg');
    }
}

if (! function_exists('format_price')) {
    function format_price(mixed $amount, bool $currency = true): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }
        $amount = (float) $amount;
        $decimals = floor($amount) == $amount ? 0 : 2;

        return number_format($amount, $decimals, ',', ' ').($currency ? ' '.__('shop.currency_short') : '');
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        try {
            $all = Setting::allCached();
        } catch (Throwable) {
            return $default;
        }
        $value = $all[$key] ?? null;
        if ($value === null || $value === '') {
            $value = config("shop.defaults.{$key}");
        }

        return ($value === null || $value === '') ? $default : $value;
    }
}

if (! function_exists('setting_localized')) {
    /** Setting in the current locale: `{key}_{locale}` (e.g. address_ru) when filled, otherwise `{key}`. */
    function setting_localized(string $key, mixed $default = null): mixed
    {
        $locale = app()->getLocale();

        return $locale !== config('shop.default_locale')
            ? setting($key.'_'.$locale, setting($key, $default))
            : setting($key, $default);
    }
}

if (! function_exists('tel_href')) {
    function tel_href(?string $phone): string
    {
        return 'tel:'.preg_replace('/[^\d+]/', '', (string) $phone);
    }
}

if (! function_exists('notification_recipients')) {
    /**
     * Recipients from a Settings email list ("contact_email", "order_email"); when that list is empty,
     * only the fallback address (config shop.fallback_email, info@kazinst.md).
     *
     * @return list<string>
     */
    function notification_recipients(string $key): array
    {
        return \App\Rules\EmailList::parse((string) setting($key)) ?: [config('shop.fallback_email')];
    }
}

if (! function_exists('messenger_links')) {
    /**
     * "Write to us" buttons next to the phone numbers: label => [url, icon, brand colour]. Empty settings are skipped.
     *
     * @return array<string, array{0:string,1:string,2:string}>
     */
    function messenger_links(): array
    {
        $digits = fn (?string $phone) => preg_replace('/\D/', '', (string) $phone);
        $wa = $digits(setting('whatsapp_phone'));
        $viber = $digits(setting('viber_phone'));

        return array_filter([
            'WhatsApp' => $wa ? ['https://wa.me/'.$wa, 'whatsapp', '#25d366'] : null,
            'Viber' => $viber ? ['viber://chat?number=%2B'.$viber, 'viber', '#7360f2'] : null,
            'Telegram' => setting('telegram_url') ? [setting('telegram_url'), 'telegram', '#229ed9'] : null,
        ]);
    }
}

if (! function_exists('social_links')) {
    /** Social profiles: label => [url, icon, brand colour]. Empty settings are skipped. */
    function social_links(): array
    {
        return array_filter([
            'Facebook' => setting('facebook_url') ? [setting('facebook_url'), 'facebook', '#1877f2'] : null,
            'Instagram' => setting('instagram_url') ? [setting('instagram_url'), 'instagram', '#e1306c'] : null,
            'TikTok' => setting('tiktok_url') ? [setting('tiktok_url'), 'tiktok', '#111111'] : null,
        ]);
    }
}

if (! function_exists('site_path')) {
    /**
     * Root-relative path ("/storage/x.png") prefixed with the folder the app runs in,
     * e.g. "/nou/storage/x.png" when APP_URL is https://kazinst.md/nou. Other values are returned unchanged.
     */
    function site_path(string $path): string
    {
        $base = rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/');
        if ($base === '' || ! str_starts_with($path, '/') || str_starts_with($path, '//')
            || $path === $base || str_starts_with($path, $base.'/')) {
            return $path;
        }

        return $base.$path;
    }
}

if (! function_exists('rich_html')) {
    /** Stored rich text (descriptions, pages) ready for output: root-relative links and images follow the app folder. */
    function rich_html(?string $html): string
    {
        if (! $html || rtrim((string) parse_url((string) config('app.url'), PHP_URL_PATH), '/') === '') {
            return (string) $html;
        }

        return preg_replace_callback('~\b(src|href|poster)=(["\'])(/[^/"\'][^"\']*)\2~i',
            fn (array $m) => $m[1].'='.$m[2].site_path($m[3]).$m[2], $html);
    }
}

if (! function_exists('working_hours_lines')) {
    /**
     * Opening hours in the current locale, one entry per line
     * ("Luni–Vineri 08:00–18:00, Sâmbătă 08:00–14:00" → two lines). Commas, semicolons or line breaks separate entries.
     *
     * @return list<string>
     */
    function working_hours_lines(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/u', (string) setting_localized('working_hours')))));
    }
}

if (! function_exists('working_hours_html')) {
    /** Opening hours as escaped HTML with a line break between entries. */
    function working_hours_html(): HtmlString
    {
        return new HtmlString(implode('<br>', array_map('e', working_hours_lines())));
    }
}

if (! function_exists('page_tokens')) {
    /**
     * Fills the company placeholders used in editable page texts (e.g. the privacy policy) from Admin → Settings:
     * {company}, {idno}, {address}, {email}, {phone}, {site}, {domain}. Values are HTML-escaped.
     */
    function page_tokens(?string $html): string
    {
        if (! $html || ! str_contains($html, '{')) {
            return (string) $html;
        }
        $site = (string) setting('site_name', 'Kazinst');
        $idno = trim((string) setting('company_idno'));

        return strtr($html, array_map(fn ($v) => e((string) $v), [
            '{company}' => setting('company_name') ?: $site,
            '{idno}' => $idno !== '' ? ' (IDNO '.$idno.')' : '',
            '{address}' => setting_localized('address'),
            '{email}' => setting('email'),
            '{phone}' => setting('phone_main'),
            '{site}' => $site,
            '{domain}' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'kazinst.md',
        ]));
    }
}

if (! function_exists('chat_suggestions')) {
    /**
     * Suggested questions shown when the chat opens, in the current language:
     * the list from Admin → Settings, or the built-in defaults when none is saved.
     *
     * @return list<string>
     */
    function chat_suggestions(): array
    {
        $saved = TextLines::parse(setting('chat_suggestions_'.app()->getLocale()));

        return $saved ?: (array) __('shop.chat_suggestions');
    }
}
