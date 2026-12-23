<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $campaignName }}</title>
</head>
<body style="margin:0;background:#f4f4f5;color:#18181b;font-family:Arial,sans-serif;line-height:1.6">
    <main style="max-width:620px;margin:32px auto;padding:32px;background:#fff;border:1px solid #e4e4e7;border-radius:16px">
        <div>{!! nl2br(e($messageBody)) !!}</div>
        <hr style="margin:28px 0;border:0;border-top:1px solid #e4e4e7">
        <p style="font-size:12px;color:#71717a">{{ config('mail.from.name') }} · <a href="{{ $unsubscribeUrl }}">Ne plus recevoir ces messages</a></p>
    </main>
</body>
</html>
