<?php

namespace App\Services;

use App\Models\Lead;
use App\Rules\Phone;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Single entry point for capturing leads (contact form, product page, chat). */
final class LeadService
{
    private const MAX_PER_HOUR = 6;

    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'name' => ['required', 'string', 'max:120'],
            $prefix.'phone' => ['required', 'string', 'max:30', new Phone],
            $prefix.'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @param  array{name: string, phone: string, message?: ?string, type?: string, product_id?: ?int,
     *               source?: string, page_url?: ?string, chat_session_id?: ?string}  $data
     *
     * @throws ValidationException when the visitor exceeded the hourly limit
     */
    public function capture(array $data, string $ip, string $errorField = 'phone'): Lead
    {
        $key = 'lead:'.sha1($ip);
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            throw ValidationException::withMessages([$errorField => __('shop.too_many')]);
        }
        RateLimiter::hit($key, 3600);

        return Lead::create([
            'name' => strip_tags(trim($data['name'])),
            'phone' => Phone::normalize($data['phone']),
            'message' => isset($data['message']) ? strip_tags(trim($data['message'])) ?: null : null,
            'type' => array_key_exists($data['type'] ?? '', Lead::TYPES) ? $data['type'] : 'consultation',
            'product_id' => $data['product_id'] ?? null,
            'source' => $data['source'] ?? 'form',
            'page_url' => isset($data['page_url']) ? mb_substr($data['page_url'], 0, 250) : null,
            'chat_session_id' => $data['chat_session_id'] ?? null,
            'locale' => app()->getLocale(),
        ]);
    }
}
