<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="HubFC is the official school football team platform for LearningHub Academy, featuring matches, events, blogs, player development and parent updates.">
        <meta name="keywords" content="LearningHub Academy, HubFC, school football team, youth football, parent updates, academy matches">
        <meta name="author" content="LearningHub Academy">
        <meta property="og:site_name" content="HubFC - LearningHub Academy">
        <meta property="og:type" content="website">
        <meta property="og:title" content="HubFC - LearningHub Academy Football Team">
        <meta property="og:description" content="Follow HubFC fixtures, results, events and player growth at LearningHub Academy.">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="HubFC - LearningHub Academy Football Team">
        <meta name="twitter:description" content="Official school football team portal for LearningHub Academy parents, players and coaches.">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
