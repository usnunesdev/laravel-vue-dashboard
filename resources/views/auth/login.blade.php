<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Acesso | Painel Financeiro</title>
    @vite(['resources/css/app.css'])
</head>
<body class="login-page">
    <main class="login-card">
        <a class="brand-mark" href="{{ route('login') }}" aria-label="Painel Financeiro, início">PF</a>
        <p class="eyebrow">AMBIENTE DIDÁTICO</p>
        <h1>Entre no painel</h1>
        <p class="muted">Use os dados de demonstração para explorar os lançamentos e indicadores.</p>

        @if ($errors->any())
            <div class="alert alert-error" role="alert">Confira seu e-mail e sua senha.</div>
        @endif

        <form method="post" action="{{ route('login') }}" class="login-form">
            @csrf
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" autocomplete="username" value="{{ old('email', 'docente@example.test') }}" required autofocus>

            <label for="password">Senha</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            <button class="button button-primary" type="submit">Acessar painel</button>
        </form>

        <p class="demo-credentials"><strong>Acesso local:</strong> docente@example.test<br><strong>Senha:</strong> AulaDemo!2026</p>
        <p class="login-note">Dados fictícios para demonstração local.</p>
    </main>
</body>
</html>
