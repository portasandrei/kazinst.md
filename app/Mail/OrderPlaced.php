<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Order email. One class, two audiences:
 *  - the shop (Romanian, Reply-To = customer, subject from Admin → Setări);
 *  - the customer (in the order's language, Reply-To = shop email).
 */
class OrderPlaced extends Mailable
{
    public const DEFAULT_ADMIN_SUBJECT = 'Comandă nouă {number} — {total}';

    public function __construct(public readonly Order $order, public readonly bool $forShop) {}

    public function envelope(): Envelope
    {
        $order = $this->order;
        $replyTo = $this->forShop
            ? ($order->customer_email ? new Address($order->customer_email, $order->customer_name) : null)
            : (setting('email') ? new Address(setting('email'), setting('site_name', 'Kazinst')) : null);

        return new Envelope(subject: $this->subjectLine(), replyTo: array_filter([$replyTo]));
    }

    public function subjectLine(): string
    {
        $vars = [
            '{number}' => $this->order->number,
            '{name}' => $this->order->customer_name,
            '{total}' => format_price($this->order->total),
            '{site}' => setting('site_name', 'Kazinst'),
        ];
        $template = $this->forShop
            ? (setting('order_subject') ?: self::DEFAULT_ADMIN_SUBJECT)
            : __('shop.order_mail_subject');

        return trim(preg_replace('/\s+/u', ' ', strtr($template, $vars))); // no header injection
    }

    public function content(): Content
    {
        return new Content(view: 'emails.order-placed', text: 'emails.order-placed-text');
    }
}
