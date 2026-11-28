Mesaj nou din formularul de contact

Nume: {{ $contact->name }}
Email: {{ $contact->email }}
@if ($contact->phone)
Telefon: {{ $contact->phone }}
@endif
@if ($contact->subject)
Subiect: {{ $contact->subject }}
@endif

{{ $contact->message }}

Toate mesajele: {{ route('admin.messages') }}
