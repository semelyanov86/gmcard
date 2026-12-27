<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    {{-- Inertia shows an answer to a form in a frame over the page. --}}
    <base target="_top">
    <style>
        @font-face { font-family: 'PT Sans'; font-weight: 400; font-display: swap; src: url('/fonts/pt-sans-cyrillic-400.woff2') format('woff2'); unicode-range: U+0301, U+0400-045F, U+0490-0491, U+04B0-04B1, U+2116; }
        @font-face { font-family: 'PT Sans'; font-weight: 700; font-display: swap; src: url('/fonts/pt-sans-cyrillic-700.woff2') format('woff2'); unicode-range: U+0301, U+0400-045F, U+0490-0491, U+04B0-04B1, U+2116; }
        @font-face { font-family: 'PT Sans'; font-weight: 400; font-display: swap; src: url('/fonts/pt-sans-latin-400.woff2') format('woff2'); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
        @font-face { font-family: 'PT Sans'; font-weight: 700; font-display: swap; src: url('/fonts/pt-sans-latin-700.woff2') format('woff2'); unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD; }
        * { box-sizing: border-box; margin: 0; }
        body { min-height: 100vh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 32px 16px; background: #041a41; color: #fff; font: 18px/1.5 'PT Sans', Arial, sans-serif; text-align: center; }
        img { display: block; width: 72px; height: 72px; }
        .code { margin-top: 32px; color: #f6da14; font-weight: 700; }
        h1 { margin-top: 4px; font-size: 40px; line-height: 1.2; }
        .text { max-width: 520px; margin-top: 16px; color: rgb(255 255 255 / 80%); }
        form { display: flex; gap: 8px; width: 100%; max-width: 520px; margin-top: 32px; }
        input { flex: 1; min-width: 0; height: 48px; padding: 0 16px; border: 0; border-radius: 6px; font: inherit; }
        button, .home { height: 48px; padding: 0 24px; border: 0; border-radius: 6px; background: #f6da14; color: #000; font: inherit; font-weight: 700; cursor: pointer; }
        .home { display: inline-flex; align-items: center; margin-top: 24px; text-decoration: none; }
        form + .home { background: none; color: #fff; text-decoration: underline; }
        a:focus-visible, button:focus-visible, input:focus-visible { outline: 3px solid #1d89f2; outline-offset: 2px; }
        @media (max-width: 480px) { h1 { font-size: 30px; } button { padding: 0 16px; } }
    </style>
</head>
<body>
    <a href="/"><img src="/assets/png/logo.png" alt="GM, на главную"></a>
    <p class="code">Ошибка {{ $status }}</p>
    <h1>{{ $title }}</h1>
    <p class="text">{{ $text }}</p>
    @if($hasSearch)
        <form action="/" role="search">
            <input type="search" name="search" maxlength="255" aria-label="Поиск акций" placeholder="Что вы хотите найти?">
            <button type="submit">Найти</button>
        </form>
    @endif
    <a class="home" href="/">На главную</a>
</body>
</html>
