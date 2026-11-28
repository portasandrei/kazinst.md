<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Notification to the shop about a new contact-form message. Replying answers the visitor directly. */
class ContactMessageReceived extends Mailable
{
    public const DEFAULT_SUBJECT = 'Mesaj nou de pe site: {subject}';

    public function __construct(public readonly ContactMessage $contact) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine(),
            replyTo: [new Address($this->contact->email, $this->contact->name)],
        );
    }

    /** Subject from Admin → Setări; {name}, {subject} and {site} are replaced. */
    public function subjectLine(): string
    {
        $template = setting('contact_subject') ?: self::DEFAULT_SUBJECT;
        $subject = strtr($template, [
            '{name}' => $this->contact->name,
            '{subject}' => $this->contact->subject ?: mb_strimwidth($this->contact->message, 0, 60, '…'),
            '{site}' => setting('site_name', 'Kazinst'),
        ]);

        return trim(preg_replace('/\s+/u', ' ', $subject)); // no header injection through line breaks
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-message', text: 'emails.contact-message-text');
    }
}
