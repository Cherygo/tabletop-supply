<!doctype html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Page not found — Tabletop Supply</title>
        @fonts
        @vite('resources/css/app.css')
    </head>
    <body>
        <header class="store-header"><p class="demo-notice">Demo store · Fictional products &amp; prices</p><div class="header-inner page-width"><a class="wordmark" href="{{ route('home') }}">Tabletop Supply</a></div></header>
        <main class="not-found page-width"><h1>Page not found.</h1><p>This page isn't available. You can return to the catalogue to explore the accessories.</p><a class="store-button store-button--primary" href="{{ route('catalogue.index') }}">Browse accessories</a></main>
    </body>
</html>
