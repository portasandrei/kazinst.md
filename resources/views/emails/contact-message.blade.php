<!DOCTYPE html>
<html lang="ro">
<body style="margin:0;background:#f7f7f7;font-family:Arial,Helvetica,sans-serif;color:#242424">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f7f7;padding:24px 12px">
    <tr><td align="center">
        <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden">
            <tr><td style="background:#990000;color:#ffffff;padding:18px 24px;font-size:18px;font-weight:bold">Mesaj nou din formularul de contact</td></tr>
            <tr><td style="padding:24px">
                <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.6">
                    <tr><td style="color:#777777;padding-right:16px">Nume</td><td><strong>{{ $contact->name }}</strong></td></tr>
                    <tr><td style="color:#777777;padding-right:16px">Email</td><td><a href="mailto:{{ $contact->email }}" style="color:#990000">{{ $contact->email }}</a></td></tr>
                    @if ($contact->phone)
                        <tr><td style="color:#777777;padding-right:16px">Telefon</td><td><a href="{{ tel_href($contact->phone) }}" style="color:#990000">{{ $contact->phone }}</a></td></tr>
                    @endif
                    @if ($contact->subject)
                        <tr><td style="color:#777777;padding-right:16px">Subiect</td><td>{{ $contact->subject }}</td></tr>
                    @endif
                    <tr><td style="color:#777777;padding-right:16px">Limba</td><td>{{ strtoupper($contact->locale) }}</td></tr>
                </table>
                <div style="margin-top:20px;padding:16px;background:#f7f7f7;border-radius:8px;font-size:14px;line-height:1.6;white-space:pre-line">{{ $contact->message }}</div>
                <p style="margin-top:24px;font-size:13px;color:#777777">Răspundeți la acest email pentru a-i scrie direct clientului. Toate mesajele: <a href="{{ route('admin.messages') }}" style="color:#990000">Admin → Mesaje contact</a>.</p>
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
