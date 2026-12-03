<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>MecaniCarX - Sistema</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia(
                '(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    </script>
</head>

<body
    class="font-sans antialiased bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 transition-colors duration-300"
    x-data="{ sidebarOpen: window.innerWidth >= 1280, mobileMenuOpen: false, openMenu: null }"
    @resize.window="if (window.innerWidth >= 1024) mobileMenuOpen = false"
    @keydown.escape.window="mobileMenuOpen = false">

    <div class="flex h-screen overflow-hidden">

        {{-- SIDEBAR --}}
        <button x-show="mobileMenuOpen"
            x-transition.opacity
            @click="mobileMenuOpen = false; sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden"
            aria-label="Fechar menu"></button>

        <aside :class="[
                mobileMenuOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                sidebarOpen ? 'lg:w-64' : 'lg:w-20'
            ]"
            class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-gray-200 bg-white text-slate-600 transition-all duration-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 lg:relative lg:inset-auto lg:translate-x-0">
            {{-- Logo --}}
            <a href="{{ url('/') }}"
                :class="sidebarOpen ? 'justify-start px-6' : 'justify-center px-4'"
                class="h-16 flex items-center bg-gray-50 dark:bg-slate-950/50 shrink-0 border-b border-gray-200 dark:border-transparent hover:opacity-80 transition-opacity cursor-pointer">
                <span x-show="sidebarOpen"
                    x-cloak
                    class="font-bold text-xl text-slate-900 dark:text-white whitespace-nowrap">
                    Mecani<span class="text-orange-600">CarX</span>
                </span>
                <img x-show="!sidebarOpen" x-cloak
                    src="{{ asset('assets/img/favicon.png') }}" class="h-8 w-8 min-w-[32px]" alt="MecaniCarX">
            </a>

            {{-- Navegação --}}
            <nav class="flex-1 space-y-2 overflow-y-auto px-3 py-4"
                @click="if (window.innerWidth < 1024 && $event.target.closest('a')) { mobileMenuOpen = false; sidebarOpen = false; }">
                {{-- Item Simples: Dashboard --}}
                <a href="{{ route('painel') }}"
                    class="flex items-center p-3 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition group {{ request()->routeIs('painel') ? 'bg-gray-100 text-slate-900 dark:bg-slate-800 dark:text-white' : '' }}">
                    <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    <span x-show="sidebarOpen" class="ml-3 font-medium">Dashboard</span>
                </a>

                @if (auth()->user()->role === 'client')
                    @if (auth()->user()->customer_id)
                        <a href="{{ route('customer.show', auth()->user()->customer_id) }}"
                            class="flex items-center rounded-lg p-3 transition hover:bg-gray-100 dark:hover:bg-slate-800 {{ request()->routeIs('customer.show') ? 'bg-gray-100 text-slate-900 dark:bg-slate-800 dark:text-white' : '' }}">
                            <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span x-show="sidebarOpen" class="ml-3 font-medium">Meu cadastro</span>
                        </a>
                    @endif
                    <a href="{{ route('vehicles.index') }}"
                        class="flex items-center rounded-lg p-3 transition hover:bg-gray-100 dark:hover:bg-slate-800 {{ request()->routeIs('vehicles.*') ? 'bg-gray-100 text-slate-900 dark:bg-slate-800 dark:text-white' : '' }}">
                        <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 17h14l1-5-2-5H6l-2 5 1 5zm0 0v2m14-2v2M5 12h14M7 15h.01M17 15h.01"/>
                        </svg>
                        <span x-show="sidebarOpen" class="ml-3 font-medium">Meus veículos</span>
                    </a>
                    <a href="{{ route('service-orders.index') }}"
                        class="flex items-center rounded-lg p-3 transition hover:bg-gray-100 dark:hover:bg-slate-800 {{ request()->routeIs('service-orders.*') ? 'bg-gray-100 text-slate-900 dark:bg-slate-800 dark:text-white' : '' }}">
                        <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 12h6m-6 4h6"/>
                        </svg>
                        <span x-show="sidebarOpen" class="ml-3 font-medium">Minhas OS</span>
                    </a>
                    <a href="{{ route('client.accounts-receivable.index') }}"
                        class="flex items-center rounded-lg p-3 transition hover:bg-gray-100 dark:hover:bg-slate-800 {{ request()->routeIs('client.accounts-receivable.*') ? 'bg-gray-100 text-slate-900 dark:bg-slate-800 dark:text-white' : '' }}">
                        <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 6h18M5 6v14h14V6M8 10h8m-8 4h5"/>
                        </svg>
                        <span x-show="sidebarOpen" class="ml-3 font-medium">Contas em aberto</span>
                    </a>
                @else
                {{-- Categoria Expansível: Cadastros --}}
                <div x-data="{ open: false }">
                    <button @click="open = !open; sidebarOpen = true"
                        class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition group">
                        <div class="flex items-center">
                            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span x-show="sidebarOpen" class="ml-3 font-medium">Cadastros</span>
                        </div>
                        <svg x-show="sidebarOpen" :class="open ? 'rotate-180' : ''" class="w-4 h-4 transition-transform"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open && sidebarOpen" x-cloak class="mt-1 ml-9 space-y-1">
                        @if (auth()->user()->role !== 'client')
                            <a href="{{ route('customer.index') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Clientes</a>
                            <a href="{{ route('suppliers.index') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300 {{ request()->routeIs('suppliers.*') ? 'text-orange-700 dark:text-orange-300' : '' }}">Fornecedores</a>
                            <a href="{{ route('users.index') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Funcionários</a>
                        @endif
                        <a href="{{ route('vehicles.index') }}"
                            class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Veículos</a>
                        @if (auth()->user()->role === 'super-admin')
                            <a href="{{ route('brands.index') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Marcas</a>
                        @endif
                    </div>
                </div>

                {{-- Categoria Expansível: Oficina --}}
                <div x-data="{ open: false }">
                    <button @click="open = !open; sidebarOpen = true"
                        class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition group">
                        <div class="flex items-center">
                            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span x-show="sidebarOpen" class="ml-3 font-medium">Oficina</span>
                        </div>
                        <svg x-show="sidebarOpen" :class="open ? 'rotate-180' : ''" class="w-4 h-4 transition-transform"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open && sidebarOpen" x-cloak class="mt-1 ml-9 space-y-1">
                        <a href="{{ route('service-orders.index') }}"
                            class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Ordens de Serviço</a>
                        <a href="#" class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Agendamentos</a>
                    </div>
                </div>

                @if (in_array(auth()->user()->role, ['admin', 'super-admin']))
                    <div x-data="{ open: {{ request()->routeIs('accounts-receivable.*', 'accounts-payable.*') ? 'true' : 'false' }} }">
                        <button @click="open = !open; sidebarOpen = true"
                            class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition group">
                            <div class="flex items-center">
                                <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 3v18h18M8 16V9m4 7V5m4 11v-4" />
                                </svg>
                                <span x-show="sidebarOpen" class="ml-3 font-medium">Financeiro</span>
                            </div>
                            <svg x-show="sidebarOpen" :class="open ? 'rotate-180' : ''" class="w-4 h-4 transition-transform"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open && sidebarOpen" x-cloak class="mt-1 ml-9 space-y-1">
                            <a href="{{ route('accounts-receivable.index') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300 {{ request()->routeIs('accounts-receivable.*') ? 'text-orange-700 dark:text-orange-300' : '' }}">
                                Contas a Receber
                            </a>
                            <a href="{{ route('accounts-payable.index') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300 {{ request()->routeIs('accounts-payable.*') ? 'text-orange-700 dark:text-orange-300' : '' }}">
                                Contas a Pagar
                            </a>
                        </div>
                    </div>
                @endif

                {{-- Categoria Expansível: Configurações --}}
                <div x-data="{ open: false }">
                    <button @click="open = !open; sidebarOpen = true"
                        class="w-full flex items-center justify-between p-3 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-800 transition group">
                        <div class="flex items-center">
                            <svg class="w-6 h-6 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span x-show="sidebarOpen" class="ml-3 font-medium">Configurações</span>
                        </div>
                        <svg x-show="sidebarOpen" :class="open ? 'rotate-180' : ''" class="w-4 h-4 transition-transform"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>
                    <div x-show="open && sidebarOpen" x-cloak class="mt-1 ml-9 space-y-1">
                        @if (auth()->user()->role === 'super-admin')
                            <a href="{{ route('companies.index') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300 {{ request()->routeIs('companies.*') ? 'text-orange-700 dark:text-orange-300' : '' }}">Empresas</a>
                        @elseif (in_array(auth()->user()->role, ['admin', 'employee']))
                            <a href="{{ route('company.show') }}"
                                class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Minha Empresa</a>
                        @endif
                        <a href="{{ route('profile') }}"
                            class="block rounded-md p-2 text-sm text-slate-600 transition-colors hover:bg-gray-100 hover:text-orange-700 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-orange-300">Meu
                            Perfil</a>
                    </div>
                </div>
                @endif

            </nav>

            {{-- Botão de Minimizar --}}
            <button @click="if (window.innerWidth < 1024) { mobileMenuOpen = false; sidebarOpen = false; } else { sidebarOpen = !sidebarOpen; }"
                class="p-4 bg-gray-50 dark:bg-slate-950/30 hover:bg-gray-100 dark:hover:bg-slate-800 flex justify-center transition border-t border-gray-200 dark:border-slate-800">
                <svg :class="sidebarOpen ? '' : 'rotate-180'" class="w-5 h-5 transition-transform" fill="none"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                </svg>
            </button>
        </aside>

        {{-- CONTEÚDO --}}
        <div class="flex-1 flex flex-col overflow-hidden">

            {{-- TOPBAR --}}
            <header
                class="z-40 flex h-16 items-center justify-between border-b border-gray-200 bg-white px-4 dark:border-gray-700 dark:bg-gray-800 sm:px-8">
                <div class="flex items-center gap-4">
                    <button
                        @click="if (window.innerWidth < 1024) { mobileMenuOpen = !mobileMenuOpen; sidebarOpen = mobileMenuOpen; } else { sidebarOpen = !sidebarOpen; }"
                        :aria-expanded="window.innerWidth < 1024 ? mobileMenuOpen : sidebarOpen"
                        aria-label="Abrir ou recolher menu"
                        class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-orange-600 dark:hover:bg-gray-700">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>

                <div class="flex min-w-0 items-center gap-1 sm:gap-4">
                    {{-- BOTÃO DARK MODE DIRETO AQUI --}}
                    <button onclick="toggleTheme()"
                        aria-label="Alternar tema"
                        class="relative rounded-lg p-1 text-gray-500 transition hover:bg-gray-100 dark:hover:bg-gray-700 sm:p-2">
                        <svg id="theme-icon-light" class="hidden w-6 h-6 text-orange-500" fill="currentColor"
                            viewBox="0 0 20 20">
                            <path
                                d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z">
                            </path>
                        </svg>
                        <svg id="theme-icon-dark" class="hidden w-6 h-6 text-slate-400" fill="currentColor"
                            viewBox="0 0 20 20">
                            <path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path>
                        </svg>
                    </button>

                    {{-- LIVEWIRE NAV (Perfil / Logout) --}}
                    <livewire:layout.navigation />
                </div>
            </header>

            {{-- ÁREA DE SCROLL --}}
<main class="min-w-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 bg-gray-50 dark:bg-slate-950 transition-colors duration-300">
                    @if(app()->environment('local') && session()->has('client_preview_original_user_id'))
                        <div class="mb-6 flex flex-col gap-3 rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950 shadow-sm dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-100 sm:flex-row sm:items-center sm:justify-between" role="status">
                            <p class="text-sm font-semibold">
                                Modo de simulação: visualizando o portal como {{ auth()->user()->customer?->name ?? auth()->user()->name }}.
                            </p>
                            <form method="POST" action="{{ route('client-preview.stop') }}" class="m-0">
                                @csrf
                                <button type="submit" class="rounded-lg bg-amber-700 px-4 py-2 text-sm font-bold text-white transition hover:bg-amber-800 dark:bg-amber-500 dark:text-gray-950 dark:hover:bg-amber-400">
                                    Voltar para administração
                                </button>
                            </form>
                        </div>
                    @endif
                    @if (isset($header))
                    <div class="mb-8">
                        {{ $header }}
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <script>
        // Escopo global limpo para evitar erros com Livewire
        window.updateIcons = function () {
            const lightIcon = document.getElementById('theme-icon-light');
            const darkIcon = document.getElementById('theme-icon-dark');
            
            if (document.documentElement.classList.contains('dark')) {
                lightIcon?.classList.remove('hidden');
                darkIcon?.classList.add('hidden');
            } else {
                lightIcon?.classList.add('hidden');
                darkIcon?.classList.remove('hidden');
            }
        };

        window.toggleTheme = function () {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
            window.updateIcons();
        };

        // Inicialização garantida
        document.addEventListener('DOMContentLoaded', window.updateIcons);
        document.addEventListener('livewire:navigated', window.updateIcons);
        window.updateIcons();
    </script>

    {{-- A Pilha (Stack) onde o script do Tom Select das Views entrará --}}
    @stack('scripts')
</body>

</html>
