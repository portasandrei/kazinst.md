@php($o = $order->loadMissing('items'))
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<body style="margin:0;background:#f7f7f7;font-family:Arial,Helvetica,sans-serif;color:#242424">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f7f7;padding:24px 12px">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden">
            <tr><td style="background:#990000;color:#ffffff;padding:18px 24px">
                <div style="font-size:18px;font-weight:bold">{{ setting('site_name', 'Kazinst') }}</div>
                <div style="margin-top:4px;font-size:14px;opacity:.85">{{ $forShop ? 'Comandă nouă '.$o->number : __('shop.order_mail_title', ['number' => $o->number]) }}</div>
            </td></tr>
            <tr><td style="padding:24px">
                @unless ($forShop)
                    <p style="margin:0 0 16px;font-size:15px;line-height:1.6">{{ __('shop.order_mail_hello', ['name' => $o->customer_name]) }}</p>
                    <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#555555">{{ __('shop.order_mail_intro') }}</p>
                @endunless

                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse">
                    <tr style="color:#777777;font-size:12px;text-transform:uppercase">
                        <td style="padding:8px 0;border-bottom:1px solid #eeeeee">{{ $forShop ? 'Produs' : __('shop.order_mail_product') }}</td>
                        <td style="padding:8px 0;border-bottom:1px solid #eeeeee;text-align:center">{{ $forShop ? 'Cant.' : __('shop.order_mail_qty') }}</td>
                        <td style="padding:8px 0;border-bottom:1px solid #eeeeee;text-align:right">{{ $forShop ? 'Sumă' : __('shop.order_mail_sum') }}</td>
                    </tr>
                    @foreach ($o->items as $item)
                        <tr>
                            <td style="padding:10px 8px 10px 0;border-bottom:1px solid #eeeeee">{{ $item->name }}@if ($item->sku)<br><span style="color:#999999;font-size:12px">{{ $item->sku }}</span>@endif</td>
                            <td style="padding:10px 0;border-bottom:1px solid #eeeeee;text-align:center;white-space:nowrap">{{ $item->qty }} × {{ format_price($item->price) }}</td>
                            <td style="padding:10px 0;border-bottom:1px solid #eeeeee;text-align:right;white-space:nowrap">{{ format_price($item->total) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="2" style="padding:14px 0;font-weight:bold">{{ $forShop ? 'Total' : __('shop.total') }}</td>
                        <td style="padding:14px 0;text-align:right;font-weight:bold;font-size:16px;white-space:nowrap">{{ format_price($o->total) }}</td>
                    </tr>
                </table>

                <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:12px;font-size:14px;line-height:1.7">
                    <tr><td style="color:#777777;padding-right:16px">{{ $forShop ? 'Client' : __('shop.name') }}</td><td><strong>{{ $o->customer_name }}</strong></td></tr>
                    <tr><td style="color:#777777;padding-right:16px">{{ $forShop ? 'Telefon' : __('shop.phone') }}</td><td><a href="{{ tel_href($o->customer_phone) }}" style="color:#990000">{{ $o->customer_phone }}</a></td></tr>
                    @if ($o->customer_email)
                    <tr><td style="color:#777777;padding-right:16px">Email</td><td><a href="mailto:{{ $o->customer_email }}" style="color:#990000">{{ $o->customer_email }}</a></td></tr>
                    @endif
                    <tr><td style="color:#777777;padding-right:16px">{{ $forShop ? 'Livrare' : __('shop.delivery') }}</td><td>{{ $forShop ? ($o->delivery === 'courier' ? 'Curier' : 'Ridicare din showroom') : __('shop.'.$o->delivery) }}</td></tr>
                    @if ($o->delivery === 'courier')
                        <tr><td style="color:#777777;padding-right:16px">{{ $forShop ? 'Adresă' : __('shop.contact_address') }}</td><td>{{ trim($o->city.', '.$o->address, ', ') }}</td></tr>
                    @endif
                    @if ($o->note)
                        <tr><td style="color:#777777;padding-right:16px;vertical-align:top">{{ $forShop ? 'Comentariu' : __('shop.note') }}</td><td style="white-space:pre-line">{{ $o->note }}</td></tr>
                    @endif
                </table>

                @if ($forShop)
                    <p style="margin-top:24px;font-size:13px;color:#777777">Limba clientului: {{ strtoupper($o->locale) }}. Gestionați comanda în <a href="{{ route('admin.orders') }}" style="color:#990000">Admin → Comenzi</a>. Răspundeți la acest email pentru a-i scrie clientului.</p>
                @else
                    <p style="margin-top:24px;font-size:14px;line-height:1.6">{{ __('shop.order_mail_next') }}</p>
                    <p style="margin-top:8px;font-size:14px;line-height:1.6">
                        @foreach (array_filter([setting('phone_main'), setting('phone_mobile')]) as $ph)
                            <a href="{{ tel_href($ph) }}" style="color:#990000;font-weight:bold;text-decoration:none">{{ $ph }}</a>@if (! $loop->last) · @endif
                        @endforeach
                    </p>
                    <p style="margin-top:16px;font-size:12px;color:#999999">{{ setting_localized('address') }}<br>{{ working_hours_html() }}</p>
                @endif
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
