<?php

namespace App\Services;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Rules\EmailList;
use App\Rules\Phone;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Receives contact-form messages: filters spam, stores the message and emails it to the shop.
 *
 * Spam protection, cheapest check first:
 *  1. honeypot field filled in, or form sent faster than a person can type → silently dropped (the bot sees "sent");
 *  2. rate limit per visitor (hashed IP) and per sender address → validation error;
 *  3. content heuristics (many links, link markup, no words) → stored as spam for review, not emailed.
 */
final class ContactService
{
    /** Seconds a person needs at least to fill in the form. */
    public const MIN_SECONDS = 3;

    private const MAX_PER_HOUR = 5;

    private const MAX_LINKS = 2;

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'max:190', 'email:rfc,filter'],
            'phone' => ['nullable', 'string', 'max:30', new Phone],
            'subject' => ['nullable', 'string', 'max:190'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /**
     * @param  array{name: string, email: string, phone?: ?string, subject?: ?string, message: string}  $data  validated input
     * @param  array{honeypot?: ?string, started_at?: ?int, ip: string, user_agent?: ?string, page_url?: ?string}  $context
     * @return ContactMessage|null null when the submission was dropped as a bot
     *
     * @throws ValidationException when the visitor exceeded the hourly limit
     */
    public function receive(array $data, array $context, string $errorField = 'message'): ?ContactMessage
    {
        $ipHash = $this->hash($context['ip']);
        if (filled($context['honeypot'] ?? null) || (now()->timestamp - (int) ($context['started_at'] ?? 0)) < self::MIN_SECONDS) {
            Log::info('Contact form submission dropped as bot', ['ip_hash' => $ipHash]);

            return null;
        }

        $email = mb_strtolower(trim($data['email']));
        $keys = ['contact:ip:'.$ipHash, 'contact:email:'.sha1($email)];
        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
                throw ValidationException::withMessages([$errorField => __('shop.too_many')]);
            }
        }
        foreach ($keys as $key) {
            RateLimiter::hit($key, 3600);
        }

        $clean = fn (?string $v) => ($v = trim(strip_tags((string) $v))) === '' ? null : $v;
        $message = ContactMessage::create([
            'name' => $clean($data['name']),
            'email' => $email,
            'phone' => filled($data['phone'] ?? null) ? Phone::normalize($data['phone']) : null,
            'subject' => $clean($data['subject'] ?? null),
            'message' => $clean($data['message']),
            'locale' => app()->getLocale(),
            'ip_hash' => $ipHash,
            'user_agent' => mb_substr((string) ($context['user_agent'] ?? ''), 0, 255) ?: null,
            'page_url' => mb_substr((string) ($context['page_url'] ?? ''), 0, 255) ?: null,
        ]);

        if ($reason = $this->spamReason($data)) {
            $message->update(['status' => 'spam', 'spam_reason' => $reason]);

            return $message;
        }

        $this->notify($message);

        return $message;
    }

    /** Why the text looks like spam, or null. */
    public function spamReason(array $data): ?string
    {
        $text = ($data['subject'] ?? '').' '.$data['message'];

        return match (true) {
            preg_match('~\[(url|link)[=\]]|<a\s~i', $text) === 1 => 'link markup',
            preg_match_all('~https?://|www\.~i', $text) > self::MAX_LINKS => 'too many links',
            preg_match('~https?://|www\.|\.(com|ru|xyz|top)\b~i', $data['name']) === 1 => 'link in name',
            preg_match('/\p{L}{2}/u', $data['message']) !== 1 => 'no words',
            default => null,
        };
    }

    /** Emails the message to the addresses set in Admin → Setări (falls back to the shop email). */
    public function notify(ContactMessage $message): void
    {
        $to = EmailList::parse(setting('contact_email') ?: setting('email'));
        if (! $to) {
            $message->update(['mail_error' => 'Nicio adresă de destinație în Setări.']);

            return;
        }

        try {
            Mail::to($to)->send(new ContactMessageReceived($message));
            $message->update(['mailed_at' => now(), 'mail_error' => null]);
        } catch (Throwable $e) {
            // The message is saved either way; the admin page shows that the email failed.
            report($e);
            $message->update(['mail_error' => mb_substr($e->getMessage(), 0, 255)]);
        }
    }

    private function hash(string $ip): string
    {
        return hash_hmac('sha256', $ip, (string) config('app.key'));
    }
}
