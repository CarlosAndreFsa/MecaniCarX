<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex, nofollow">

        <title>{{ config('app.name', 'MecaniCarX') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">


        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script>
            if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        </script>
    </head>
    <body class="font-sans text-gray-900 dark:text-gray-100 antialiased bg-gray-100 dark:bg-gray-950 transition-colors duration-300">
        <button type="button" id="guest-theme-toggle" aria-label="Alternar tema" title="Alternar tema"
            class="fixed right-4 top-4 rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-orange-600 dark:hover:bg-gray-700">
            <svg id="guest-theme-icon-light" class="hidden h-6 w-6 text-orange-500" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"></path>
            </svg>
            <svg id="guest-theme-icon-dark" class="hidden h-6 w-6 text-slate-400" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
            </svg>
        </button>
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100 dark:bg-gray-950 transition-colors duration-300">
            <div>
                    <a href="{{ route('home') }}" wire:navigate class="text-4xl font-black tracking-tighter text-gray-900 dark:text-white">
                        Mecani<span class="text-orange-600">CarX</span>
                    </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 border border-transparent dark:border-gray-800 shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>
        </div>
        <script>
            (() => {
                const themeToggle = document.getElementById('guest-theme-toggle');
                const lightIcon = document.getElementById('guest-theme-icon-light');
                const darkIcon = document.getElementById('guest-theme-icon-dark');

                function updateIcons() {
                    const darkMode = document.documentElement.classList.contains('dark');
                    lightIcon.classList.toggle('hidden', !darkMode);
                    darkIcon.classList.toggle('hidden', darkMode);
                }

                themeToggle.addEventListener('click', function () {
                    document.documentElement.classList.toggle('dark');
                    localStorage.setItem('theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
                    updateIcons();
                });
                updateIcons();
            })();
        </script>
    </body>
</html>
