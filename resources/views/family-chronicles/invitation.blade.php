<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Приглашение в семейное пространство</title>
    <link rel="stylesheet" href="{{ asset('css/family-chronicles.css') }}">
</head>
<body>
<main class="fc-shell" style="max-width: 760px; padding-top: 4rem">
    <section class="fc-card">
        <p class="fc-eyebrow">Family Chronicles</p>
        <h1>Приглашение в «{{ $invitation->workspace->name }}»</h1>
        <p>Роль: <strong>{{ $invitation->role }}</strong>.</p>
        @if ($invitation->email)
            <p>Приглашение предназначено для {{ $invitation->email }}.</p>
        @else
            <p><strong>Это персональная одноразовая ссылка.</strong> Не пересылайте её другим людям.</p>
        @endif
        @if ($invitation->intendedPerson)
            <p>После принятия ваш аккаунт будет связан с карточкой <strong>{{ $invitation->intendedPerson->name }}</strong>@if($invitation->intendedPerson->relationship) — {{ $invitation->intendedPerson->relationship }}@endif.</p>
        @endif
        @if (! $available)
            <p>Эта ссылка уже использована или срок её действия закончился.</p>
        @elseif (! $emailMatches)
            <p>Вы вошли с другим email. Войдите в аккаунт {{ $invitation->email }}.</p>
        @else
            <form method="post" action="{{ route('family-chronicles.invitations.accept', ['token' => $token]) }}">
                @csrf
                <button class="fc-button fc-button-primary" type="submit">Принять приглашение</button>
            </form>
        @endif
        <p><a href="{{ route('family-chronicles.index') }}">Вернуться в Семейную летопись</a></p>
    </section>
</main>
</body>
</html>
