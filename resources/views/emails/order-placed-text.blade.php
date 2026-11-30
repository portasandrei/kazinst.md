@php($o = $order->loadMissing('items'))
{{ $forShop ? 'Comandă nouă '.$o->number : __('shop.order_mail_title', ['number' => $o->number]) }}

@unless ($forShop)
{{ __('shop.order_mail_hello', ['name' => $o->customer_name]) }}
{{ __('shop.order_mail_intro') }}

@endunless
@foreach ($o->items as $item)
- {{ $item->name }} — {{ $item->qty }} × {{ format_price($item->price) }} = {{ format_price($item->total) }}
@endforeach

{{ $forShop ? 'Total' : __('shop.total') }}: {{ format_price($o->total) }}

{{ $o->customer_name }} · {{ $o->customer_phone }}@if ($o->customer_email) · {{ $o->customer_email }}@endif
{{ $forShop ? 'Livrare' : __('shop.delivery') }}: {{ $forShop ? ($o->delivery === 'courier' ? 'Curier' : 'Ridicare din showroom') : __('shop.'.$o->delivery) }}
@if ($o->delivery === 'courier')
{{ trim($o->city.', '.$o->address, ', ') }}
@endif
@if ($o->note)

{{ $o->note }}
@endif

@if ($forShop)
{{ route('admin.orders') }}
@else
{{ __('shop.order_mail_next') }}
{{ implode(' · ', array_filter([setting('phone_main'), setting('phone_mobile')])) }}
@endif
