<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="nome-usuario" content="{{ auth()->user()?->nome }}">
    <meta name="email-anterior" content="{{ old('email') }}">
    <meta name="erro-entrada" content="{{ $errors->first() }}">
    @isset($demonstracao)
        <meta name="demonstracao-email" content="{{ $demonstracao['email'] }}">
        <meta name="demonstracao-senha" content="{{ $demonstracao['senha'] }}">
    @endisset
    <title>{{ auth()->check() ? config('app.name') : 'Entrar | '.config('app.name') }}</title>
    @viteReactRefresh
    @vite('resources/js/app.tsx')
</head>
<body>
    <div id="app"></div>
</body>
</html>
