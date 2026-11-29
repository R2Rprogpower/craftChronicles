<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Биография — {{ $biography['person']['name'] }}</title>
    <style>
        :root { color-scheme: light; --ink:#252c27; --muted:#68716b; --line:#d9d1c3; --paper:#fffdf8; --green:#315c49; }
        * { box-sizing:border-box; }
        body { margin:0; background:#f3eee4; color:var(--ink); font:18px/1.6 Georgia, serif; }
        main { width:min(860px, calc(100% - 28px)); margin:28px auto 70px; padding:clamp(24px, 6vw, 64px); background:var(--paper); border:1px solid var(--line); border-radius:18px; }
        h1 { margin:0; font-size:clamp(38px, 7vw, 66px); line-height:1; }
        h2 { margin-top:2.2em; padding-bottom:.25em; border-bottom:1px solid var(--line); color:var(--green); }
        h3 { margin-bottom:.25em; }
        p { white-space:pre-wrap; }
        .meta { color:var(--muted); }
        .toolbar { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:28px; }
        .toolbar a,.toolbar button { border:1px solid var(--line); border-radius:9px; background:white; color:var(--green); padding:9px 12px; font:600 14px system-ui,sans-serif; text-decoration:none; cursor:pointer; }
        .entry { margin:24px 0; break-inside:avoid; }
        .event { padding:14px 16px; border-left:4px solid var(--green); background:#f7f3ea; }
        .claim { margin:12px 0; padding:12px 15px; border:1px solid var(--line); border-radius:10px; }
        ul { padding-left:1.2em; }
        @media print { body{background:white;} main{width:auto;margin:0;padding:0;border:0;} .toolbar{display:none;} a{color:inherit;text-decoration:none;} }
    </style>
</head>
<body>
<main>
    @if(!($archive ?? false))
    <div class="toolbar">
        <a href="{{ route('family-chronicles.index') }}">← К вопросам</a>
        <button type="button" onclick="window.print()">Печать / PDF</button>
        <a href="{{ route('family-chronicles.people.exports.json', ['person' => $biography['person']['id']]) }}">JSON-архив</a>
    </div>
    @endif

    <header>
        <h1>{{ $biography['person']['name'] }}</h1>
        <p class="meta">
            @if($biography['person']['birth_date']) {{ $biography['person']['birth_date'] }} @elseif($biography['person']['birth_year']) {{ $biography['person']['birth_year'] }} @endif
            @if($biography['person']['birth_place']) · {{ $biography['person']['birth_place'] }} @endif
            @if($biography['person']['occupation']) · {{ $biography['person']['occupation'] }} @endif
        </p>
        @if($biography['person']['profile_notes'])<p>{{ $biography['person']['profile_notes'] }}</p>@endif
    </header>

    @if($biography['relationships'])
        <section><h2>Семья</h2><ul>
            @foreach($biography['relationships'] as $relationship)
                <li><strong>{{ $relationship['relationship_label'] }}:</strong> {{ $relationship['related_person_name'] }}@if($relationship['notes']) — {{ $relationship['notes'] }}@endif</li>
            @endforeach
        </ul></section>
    @endif

    @if($biography['events'])
        <section><h2>Хронология</h2>
            @foreach($biography['events'] as $event)
                <article class="entry event">
                    <h3>{{ $event['title'] }}</h3>
                    <div class="meta">{{ $event['occurred_on'] ?: ($event['occurred_year'] ?: 'Дата неизвестна') }}@if($event['place']) · {{ $event['place'] }}@endif</div>
                    @if($event['description'])<p>{{ $event['description'] }}</p>@endif
                </article>
            @endforeach
        </section>
    @endif

    @if($biography['answers'])
        <section><h2>Воспоминания</h2>
            @foreach($biography['answers'] as $answer)
                <article class="entry">
                    <h3>{{ $answer['question'] ?: $answer['question_key'] }}</h3>
                    <p>{{ $answer['text'] }}</p>
                    @if($answer['attachments'])
                        <ul>
                            @foreach($answer['attachments'] as $attachment)
                                <li>
                                    <a href="{{ $attachment['download_url'] }}">{{ $attachment['name'] }}</a>@if($attachment['caption']) — {{ $attachment['caption'] }}@endif
                                    @if($attachment['transcript'])
                                        <p><strong>Расшифровка@if($attachment['transcript_language']) ({{ $attachment['transcript_language'] }})@endif:</strong> {{ $attachment['transcript'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </article>
            @endforeach
        </section>
    @endif

    @if($biography['claims'])
        <section><h2>Свидетельства и версии</h2>
            @foreach($biography['claims'] as $claim)
                <article class="claim">
                    <h3>{{ $claim['topic'] }}</h3>
                    <p>{{ $claim['statement'] }}</p>
                    <div class="meta">@if($claim['author_name'])Рассказал(а): {{ $claim['author_name'] }} · @endif{{ $claim['source_type'] }} · {{ $claim['confidence'] }} · {{ $claim['status'] }}</div>
                </article>
            @endforeach
        </section>
    @endif
</main>
</body>
</html>
