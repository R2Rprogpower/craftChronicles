@extends('layouts.master-without-nav')

@section('title', 'Вход — Family Chronicles')

@section('body')
    <body>
@endsection

@section('content')
    <div class="account-pages my-5 pt-sm-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="card overflow-hidden">
                        <div class="bg-primary-subtle p-4">
                            <h1 class="h4 text-primary mb-2">Family Chronicles</h1>
                            <p class="mb-0">Семейная летопись — тестовая версия</p>
                        </div>

                        <div class="card-body p-4">
                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if (config('family-chronicles.demo_accounts_enabled'))
                                <section aria-labelledby="demoAccessTitle">
                                    <h2 class="h5" id="demoAccessTitle">Хотите просто протестировать?</h2>
                                    <p>Нажмите одну кнопку. Мы создадим отдельный временный аккаунт и сразу откроем приложение.</p>
                                    <div class="alert alert-warning" role="note">
                                        <strong>Только вымышленные данные.</strong> Не вводите настоящие имена,
                                        истории, адреса, медицинские сведения и не загружайте личные файлы.
                                    </div>
                                    <form method="POST" action="{{ route('demo.start', [], false) }}">
                                        @csrf
                                        <div class="d-grid">
                                            <button class="btn btn-outline-success btn-lg" type="submit">Начать с пустого аккаунта</button>
                                        </div>
                                    </form>
                                    <form class="mt-2" method="POST" action="{{ route('demo.filled.start', [], false) }}">
                                        @csrf
                                        <div class="d-grid">
                                            <button class="btn btn-success btn-lg" type="submit">Открыть заполненное демо</button>
                                        </div>
                                    </form>
                                    <p class="form-text mt-2 mb-4">
                                        Полное демо содержит вымышленную семью Доу: 5 подробных профилей, 50 ответов,
                                        родственные связи, события, версии фактов и медицинские записи.
                                        Каждый запуск создаёт отдельный аккаунт на 7 дней. После выхода восстановить его нельзя.
                                    </p>
                                </section>
                                <hr>
                            @endif

                            <section aria-labelledby="regularLoginTitle">
                                <h2 class="h5" id="regularLoginTitle">Уже есть постоянный аккаунт?</h2>
                                <form method="POST" action="{{ route('login.submit', [], false) }}">
                                    @csrf

                                    <div class="mb-3">
                                        <label for="email" class="form-label">Email</label>
                                        <input id="email" name="email" type="email" class="form-control"
                                            value="{{ old('email') }}" autocomplete="email" required>
                                    </div>

                                    <div class="mb-3">
                                        <label for="password" class="form-label">Пароль</label>
                                        <input id="password" name="password" type="password" class="form-control"
                                            autocomplete="current-password" required>
                                    </div>

                                    <div class="d-grid">
                                        <button class="btn btn-primary" type="submit">Войти</button>
                                    </div>
                                </form>
                            </section>
                        </div>
                    </div>

                    <p class="text-center">Нужен постоянный аккаунт?
                        <a href="{{ route('register', [], false) }}">Зарегистрироваться</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
