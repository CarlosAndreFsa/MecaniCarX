<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>MecaniCarX | Sistema de gestão para oficinas mecânicas</title>
    <meta name="description" content="Sistema de gestão para oficina mecânica: organize ordens de serviço, clientes, veículos e contas a pagar e receber em uma única plataforma.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://mecanicarx.wasmer.app/">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:site_name" content="MecaniCarX">
    <meta property="og:title" content="MecaniCarX | Sistema de gestão para oficinas mecânicas">
    <meta property="og:description" content="Organize ordens de serviço, clientes, veículos e contas da sua oficina em uma única plataforma.">
    <meta property="og:url" content="https://mecanicarx.wasmer.app/">
    <meta property="og:image" content="https://mecanicarx.wasmer.app/assets/img/og-mecanicarx.jpg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="MecaniCarX, sistema de gestão para oficinas mecânicas">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="MecaniCarX | Sistema de gestão para oficinas mecânicas">
    <meta name="twitter:description" content="Organize ordens de serviço, clientes, veículos e contas da sua oficina em uma única plataforma.">
    <meta name="twitter:image" content="https://mecanicarx.wasmer.app/assets/img/og-mecanicarx.jpg">

    <link rel="icon" type="image/png" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,800&display=swap" rel="stylesheet" />

    @php
        $structuredData = [
            '@context' => 'https://schema.org',
            '@type' => 'SoftwareApplication',
            'name' => 'MecaniCarX',
            'url' => 'https://mecanicarx.wasmer.app/',
            'applicationCategory' => 'BusinessApplication',
            'operatingSystem' => 'Web',
            'inLanguage' => 'pt-BR',
            'description' => 'Sistema de gestão para oficina mecânica com ordens de serviço, clientes, veículos e controle financeiro.',
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>
</head>
<body class="antialiased font-sans bg-gray-50 text-gray-900 dark:bg-gray-900 dark:text-gray-100 transition-colors duration-300">

    {{-- Botão Dark Mode --}}
    <button id="theme-toggle" class="fixed bottom-6 right-6 z-50 p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-full shadow-2xl hover:scale-110 transition-all text-orange-600">
        <svg id="theme-toggle-light-icon" class="hidden w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a1 1 0 011 1v1a1 1 0 11-2 0V3a1 1 0 011-1zm4 8a4 4 0 11-8 0 4 4 0 018 0zm-.464 4.95l.707.707a1 1 0 001.414-1.414l-.707-.707a1 1 0 00-1.414 1.414zm2.12-10.607a1 1 0 010 1.414l-.706.707a1 1 0 11-1.414-1.414l.707-.707a1 1 0 011.414 0zM17 11a1 1 0 100-2h-1a1 1 0 100 2h1zm-7 4a1 1 0 011 1v1a1 1 0 11-2 0v-1a1 1 0 011-1zM5.05 6.464A1 1 0 106.465 5.05l-.708-.707a1 1 0 00-1.414 1.414l.707.707zm1.414 8.486l-.707.707a1 1 0 01-1.414-1.414l.707-.707a1 1 0 011.414 1.414zM4 11a1 1 0 100-2H3a1 1 0 000 2h1z"></path></svg>
        <svg id="theme-toggle-dark-icon" class="hidden w-6 h-6" fill="currentColor" viewBox="0 0 20 20"><path d="M17.293 13.293A8 8 0 016.707 2.707a8.001 8.001 0 1010.586 10.586z"></path></svg>
    </button>

    {{-- Botão Voltar ao Topo --}}
    <button id="back-to-top" class="fixed bottom-20 right-6 z-50 p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-full shadow-2xl hover:scale-110 transition-all text-orange-600 opacity-0 pointer-events-none duration-300">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"></path></svg>
    </button>

    {{-- Navegação --}}
    <nav class="sticky top-0 z-40 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-b border-gray-200 dark:border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                <div class="flex items-center gap-3">
                    <span class="text-4xl font-black tracking-tighter md:text-5xl">Mecani<span class="text-orange-600">CarX</span></span>
                </div>
                
                <div class="hidden md:flex space-x-8 text-[10px] font-black uppercase tracking-[0.2em]">
                    <a href="#features" class="text-gray-700 transition hover:text-orange-700 dark:text-gray-200 dark:hover:text-orange-400">Recursos</a>
                    <a href="#finance" class="text-gray-700 transition hover:text-orange-700 dark:text-gray-200 dark:hover:text-orange-400">Financeiro</a>
                    <a href="#pricing" class="text-gray-700 transition hover:text-orange-700 dark:text-gray-200 dark:hover:text-orange-400">Preços</a>
                    <a href="#contact" class="text-gray-700 transition hover:text-orange-700 dark:text-gray-200 dark:hover:text-orange-400">Contato</a>
                </div>

                <div class="flex items-center gap-4">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="bg-orange-600 text-white px-6 py-2 rounded-xl text-xs font-black uppercase tracking-widest hover:bg-orange-700 transition">Dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="text-xs font-black uppercase text-gray-700 transition hover:text-orange-700 dark:text-gray-200 dark:hover:text-orange-400">Entrar</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    {{-- Hero Section --}}
    <section class="relative py-32 bg-white dark:bg-gray-900 transition-colors overflow-hidden border-b border-gray-200 dark:border-gray-800">
        <!-- Efeito Visual Tecnológico (Grid Background) -->
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px]"></div>
        <div class="absolute left-1/2 top-0 -z-10 -translate-x-1/2 mt-10 h-[300px] w-[600px] rounded-full bg-orange-500/20 blur-[120px]"></div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 text-[10px] font-mono font-black uppercase tracking-widest mb-8 border border-orange-200 dark:border-orange-800/50">
                <span class="w-2 h-2 rounded-full bg-orange-600 animate-pulse"></span> Sistema SaaS Multi-Tenant v1.0
            </div>
            <h1 class="text-5xl md:text-7xl font-black tracking-tighter mb-6 leading-none text-gray-900 dark:text-white relative z-10">
                Sistema de gestão para <br> <span class="text-orange-600 italic">oficinas mecânicas.</span>
            </h1>
            <p class="text-lg md:text-xl text-gray-500 dark:text-gray-400 max-w-3xl mx-auto mb-10 font-medium leading-relaxed relative z-10">
                Organize ordens de serviço, clientes, veículos e contas a pagar e receber em uma única plataforma.
            </p>
            <div class="flex flex-col sm:flex-row justify-center gap-4 relative z-10">
                <a href="#contact" class="bg-gray-900 dark:bg-white text-white dark:text-gray-900 px-8 py-4 rounded-xl font-black uppercase tracking-widest text-xs shadow-xl hover:scale-105 transition-all">Solicitar Acesso</a>
                <a href="#features" class="bg-white dark:bg-gray-800 text-gray-900 dark:text-white border border-gray-200 dark:border-gray-700 px-8 py-4 rounded-xl font-black uppercase tracking-widest text-xs hover:bg-gray-50 dark:hover:bg-gray-700 transition-all flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                    Explorar Arquitetura
                </a>
            </div>
        </div>
    </section>

    {{-- SEÇÃO RECURSOS (O que o sistema já faz) --}}
    <section id="features" class="py-24 bg-gray-50 dark:bg-gray-800/30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="sr-only">Recursos do MecaniCarX para oficinas</h2>
            <div class="grid md:grid-cols-3 gap-8">
                <div class="p-8 bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 hover:border-orange-500 transition-colors group shadow-sm hover:shadow-xl">
                    <div class="text-orange-600 mb-4 font-mono font-black text-xl group-hover:scale-110 transition-transform origin-left">01_</div>
                    <h3 class="font-black uppercase mb-2">Ordens de Serviço</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Abertura de OS, checklist de entrada, parecer técnico e impressão térmica/A4 com sua logo.</p>
                </div>
                <div class="p-8 bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 hover:border-orange-500 transition-colors group shadow-sm hover:shadow-xl">
                    <div class="text-orange-600 mb-4 font-mono font-black text-xl group-hover:scale-110 transition-transform origin-left">02_</div>
                    <h3 class="font-black uppercase mb-2">CRM de Veículos</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Cadastro de veículos vinculado aos clientes e consulta do histórico de ordens de serviço.</p>
                </div>
                <div class="p-8 bg-white dark:bg-gray-800 rounded-3xl border border-gray-200 dark:border-gray-700 hover:border-orange-500 transition-colors group shadow-sm hover:shadow-xl">
                    <div class="text-orange-600 mb-4 font-mono font-black text-xl group-hover:scale-110 transition-transform origin-left">03_</div>
                    <h3 class="font-black uppercase mb-2">Multi-Tenant</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Acesso organizado por empresa para manter os dados de cada oficina separados.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SEÇÃO ARQUITETURA (Tech Stack) --}}
    <section class="py-24 bg-gray-900 dark:bg-gray-950 text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-10 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-orange-500 via-transparent to-transparent"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="text-center mb-16">
                <h2 class="text-3xl md:text-5xl font-black uppercase tracking-tighter">Tecnologia por trás da gestão da sua oficina</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <div class="p-6 border border-gray-800 rounded-2xl bg-gray-800/40 hover:bg-gray-800 hover:border-red-500/50 transition-colors">
                    <div class="text-red-500 mb-3 font-black text-xl">Laravel 12</div>
                    <p class="text-xs text-gray-400 font-mono leading-relaxed">Backend seguro, estruturado e escalável. Rotas otimizadas e lógica MVC limpa.</p>
                </div>
                <div class="p-6 border border-gray-800 rounded-2xl bg-gray-800/40 hover:bg-gray-800 hover:border-cyan-400/50 transition-colors">
                    <div class="text-cyan-400 mb-3 font-black text-xl">TailwindCSS</div>
                    <p class="text-xs text-gray-400 font-mono leading-relaxed">Design System avançado, garantindo uma interface fluida, responsiva e com Dark Mode nativo.</p>
                </div>
                <div class="p-6 border border-gray-800 rounded-2xl bg-gray-800/40 hover:bg-gray-800 hover:border-blue-500/50 transition-colors">
                    <div class="text-blue-500 mb-3 font-black text-xl">Banco de dados</div>
                    <p class="text-xs text-gray-400 font-mono leading-relaxed">Dados organizados em uma estrutura relacional para apoiar a gestão da oficina.</p>
                </div>
                <div class="p-6 border border-gray-800 rounded-2xl bg-gray-800/40 hover:bg-gray-800 hover:border-yellow-400/50 transition-colors">
                    <div class="text-yellow-400 mb-3 font-black text-xl">JavaScript ES6</div>
                    <p class="text-xs text-gray-400 font-mono leading-relaxed">Buscas assíncronas (AJAX), manipulação de DOM inteligente e interatividade reativa.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="finance" class="py-24 border-y border-gray-200 dark:border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-black uppercase tracking-tighter mb-12 flex items-center gap-4">
                Financeiro para a oficina <span class="h-px grow bg-gray-200 dark:bg-gray-800"></span>
            </h2>
            <div class="grid md:grid-cols-3 gap-6">
                <div class="p-6 bg-white dark:bg-gray-800 rounded-2xl border dark:border-gray-700">
                    <h3 class="font-black uppercase text-xs text-orange-600 mb-3">Contas a pagar</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Acompanhe despesas, vencimentos, parcelas e pagamentos da oficina.</p>
                </div>
                <div class="p-6 bg-white dark:bg-gray-800 rounded-2xl border dark:border-gray-700">
                    <h3 class="font-black uppercase text-xs text-blue-600 mb-3">Contas a receber</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Monitore valores em aberto e registre recebimentos por parcela.</p>
                </div>
                <div class="p-6 bg-white dark:bg-gray-800 rounded-2xl border dark:border-gray-700">
                    <h3 class="font-black uppercase text-xs text-gray-400 mb-3">Ordens de serviço</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Mantenha os serviços e o histórico dos veículos organizados.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SEÇÃO PREÇOS --}}
    <section id="pricing" class="py-24 bg-gray-50 dark:bg-gray-900/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center mb-16">
            <h2 class="text-4xl font-black uppercase tracking-tighter">Planos de Assinatura</h2>
        </div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-3 gap-8">
            {{-- Starter --}}
            <div class="bg-white dark:bg-gray-800 p-8 rounded-3xl border border-gray-200 dark:border-gray-700 hover:shadow-xl transition-shadow flex flex-col">
                <h3 class="text-[10px] font-black text-gray-400 uppercase mb-4">Starter</h3>
                <div class="text-4xl font-black mb-6 italic text-gray-800 dark:text-white">R$ 97</div>
                <ul class="space-y-4 mb-8 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase flex-1">
                    <li>✅ Até 100 OS/mês</li>
                    <li>✅ Clientes Ilimitados</li>
                    <li>✅ Suporte Ticket</li>
                </ul>
                <button class="w-full py-3 border-2 border-orange-600 text-orange-600 dark:text-orange-400 hover:bg-orange-600 hover:text-white transition-colors font-black rounded-xl uppercase text-[10px] tracking-widest mt-auto">Assinar</button>
            </div>
            {{-- Professional --}}
            <div class="bg-gray-900 dark:bg-orange-600 p-8 rounded-3xl border-4 border-orange-600 text-white md:scale-105 shadow-2xl flex flex-col relative">
                <div class="absolute -top-4 left-1/2 -translate-x-1/2 bg-orange-600 text-white px-3 py-1 text-[10px] font-black uppercase tracking-widest rounded-full">Recomendado</div>
                <h3 class="text-[10px] font-black uppercase opacity-70 mb-4">Professional</h3>
                <div class="text-4xl font-black mb-6 italic">R$ 197</div>
                <ul class="space-y-4 mb-8 text-xs font-black uppercase flex-1">
                    <li>🚀 OS Ilimitadas</li>
                    <li>🚀 Financeiro Completo</li>
                    <li>🚀 Backup em Nuvem</li>
                </ul>
                <button class="w-full py-3 bg-white text-orange-600 hover:bg-gray-100 transition-colors font-black rounded-xl uppercase text-[10px] tracking-widest mt-auto">Escolher</button>
            </div>
            {{-- Enterprise --}}
            <div class="bg-white dark:bg-gray-800 p-8 rounded-3xl border border-gray-200 dark:border-gray-700 hover:shadow-xl transition-shadow flex flex-col">
                <h3 class="text-[10px] font-black text-gray-400 uppercase mb-4">Enterprise</h3>
                <div class="text-2xl font-black mb-6 uppercase">Sob Consulta</div>
                <ul class="space-y-4 mb-8 text-xs font-bold text-gray-500 dark:text-gray-400 uppercase flex-1">
                    <li>🌐 Integração API</li>
                    <li>🌐 Multi-Unidades</li>
                    <li>🌐 Gerente Dedicado</li>
                </ul>
                <button class="w-full py-3 bg-gray-900 hover:bg-gray-800 text-white dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200 transition-colors font-black rounded-xl uppercase text-[10px] tracking-widest mt-auto">Falar com Consultor</button>
            </div>
        </div>
    </section>

    {{-- CONTATO --}}
    <section id="contact" class="border-t border-gray-200 py-20 dark:border-gray-800">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <div class="flex flex-col items-center">
                    <p class="mb-3 text-xs font-black uppercase tracking-[0.25em] text-orange-600">Fale com a gente</p>
                    <h2 class="mb-4 text-3xl font-black uppercase italic tracking-tight text-gray-900 dark:text-white sm:text-4xl">
                        Entre em contato com a <span class="text-orange-600">MecaniCarX</span>
                    </h2>
                    <p class="mb-8 max-w-2xl text-gray-500 dark:text-gray-400">
                        Envie sua dúvida ou solicitação pelo formulário. Nossa equipe responderá pelo e-mail informado.
                    </p>
                    <div class="flex flex-col gap-3 sm:flex-row sm:justify-center">
                        <a href="https://wa.me/5575999198876" target="_blank" rel="noopener noreferrer"
                           class="flex h-12 items-center justify-center rounded-xl bg-green-600 px-6 text-sm font-bold text-white transition hover:bg-green-700">
                            WhatsApp Suporte
                        </a>
                        <button id="contact-toggle" type="button" aria-controls="contact-panel"
                                aria-expanded="{{ $errors->any() ? 'true' : 'false' }}"
                                class="flex h-12 items-center justify-center rounded-xl border border-gray-300 px-6 text-sm font-bold text-gray-800 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">
                            Contato
                        </button>
                    </div>
                </div>

                <div id="contact-panel" class="mx-auto mt-10 max-w-2xl {{ $errors->any() || session('success') ? '' : 'hidden' }}">
                    @if (session('success'))
                        <div id="contact-success" role="status" class="rounded-2xl border border-green-200 bg-green-50 p-8 text-center dark:border-green-800 dark:bg-green-900/30">
                            <svg class="mx-auto mb-4 h-12 w-12 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            <h3 class="text-xl font-bold text-green-800 dark:text-green-200">Mensagem enviada!</h3>
                            <p class="mt-2 text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p>
                        </div>
                    @endif

                    <form id="contact-form" method="POST" action="{{ route('contact.send') }}"
                          class="space-y-4 rounded-[2rem] border border-gray-200 bg-white p-6 text-left shadow-sm dark:border-gray-700 dark:bg-gray-800 md:p-8 {{ session('success') ? 'hidden' : '' }}">
                        @if ($errors->any())
                            <div role="alert" class="mb-5 rounded-xl border-l-4 border-red-500 bg-red-100 p-4 text-sm text-red-800 dark:bg-red-900/30 dark:text-red-200">
                                <p class="mb-1 font-bold">Confira os campos do formulário:</p>
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        @endif
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact-name" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Nome *</label>
                                <input id="contact-name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name"
                                       class="w-full rounded-xl border-gray-300 bg-gray-50 text-gray-800 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            </div>
                            <div>
                                <label for="contact-email" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">E-mail *</label>
                                <input id="contact-email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"
                                       class="w-full rounded-xl border-gray-300 bg-gray-50 text-gray-800 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            </div>
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="contact-phone" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Telefone</label>
                                <input id="contact-phone" name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"
                                       class="w-full rounded-xl border-gray-300 bg-gray-50 text-gray-800 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            </div>
                            <div>
                                <label for="contact-subject" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Assunto *</label>
                                <input id="contact-subject" name="subject" value="{{ old('subject') }}" required maxlength="150"
                                       class="w-full rounded-xl border-gray-300 bg-gray-50 text-gray-800 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                            </div>
                        </div>
                        <div>
                            <label for="contact-message" class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-300">Mensagem *</label>
                            <textarea id="contact-message" name="message" rows="5" required maxlength="5000"
                                      class="w-full rounded-xl border-gray-300 bg-gray-50 text-gray-800 shadow-sm focus:border-orange-500 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">{{ old('message') }}</textarea>
                        </div>
                        <button type="submit"
                                class="flex w-full items-center justify-center rounded-xl bg-orange-600 px-6 py-3 text-sm font-bold text-white shadow-lg shadow-orange-600/20 transition hover:bg-orange-700">
                            Enviar mensagem
                        </button>
                        <p class="text-center text-xs text-gray-500 dark:text-gray-400">Seus dados serão usados somente para responder a esta mensagem.</p>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- Rodapé --}}
    <footer class="py-20 bg-white dark:bg-gray-950 border-t border-gray-200 dark:border-gray-800">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p class="mb-8 text-4xl font-black tracking-tighter text-gray-800 dark:text-gray-100">Mecani<span class="text-orange-600">CarX</span></p>
            <p class="text-sm font-black uppercase text-gray-500 dark:text-gray-400 tracking-[0.3em]">
                Desenvolvido por <span class="text-orange-600">Carlos André</span> | Full Stack Developer
            </p>
            <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 mt-4 uppercase">Feira de Santana - BA | MecaniCarX &copy; 2026</p>
        </div>
    </footer>

    <script>
        const themeToggleBtn = document.getElementById('theme-toggle');
        const themeToggleDarkIcon = document.getElementById('theme-toggle-dark-icon');
        const themeToggleLightIcon = document.getElementById('theme-toggle-light-icon');

        function updateTheme() {
            if (document.documentElement.classList.contains('dark')) {
                themeToggleLightIcon.classList.remove('hidden');
                themeToggleDarkIcon.classList.add('hidden');
            } else {
                themeToggleLightIcon.classList.add('hidden');
                themeToggleDarkIcon.classList.remove('hidden');
            }
        }
        updateTheme();
        themeToggleBtn.addEventListener('click', function() {
            document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', document.documentElement.classList.contains('dark') ? 'dark' : 'light');
            updateTheme();
        });

        // Lógica do botão Voltar ao Topo
        const backToTopBtn = document.getElementById('back-to-top');

        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                backToTopBtn.classList.remove('opacity-0', 'pointer-events-none');
            } else {
                backToTopBtn.classList.add('opacity-0', 'pointer-events-none');
            }
        });

        backToTopBtn.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        const contactToggle = document.getElementById('contact-toggle');
        const contactPanel = document.getElementById('contact-panel');
        const contactForm = document.getElementById('contact-form');
        const contactSuccess = document.getElementById('contact-success');
        let contactSuccessTimer;

        contactToggle.addEventListener('click', () => {
            if (contactSuccessTimer) {
                window.clearTimeout(contactSuccessTimer);
                contactSuccessTimer = null;
            }

            if (contactSuccess && !contactSuccess.classList.contains('hidden')) {
                contactSuccess.classList.add('hidden');
                contactForm.classList.remove('hidden');
                contactPanel.classList.remove('hidden');
            } else {
                contactPanel.classList.toggle('hidden');
            }

            const isOpen = !contactPanel.classList.contains('hidden');
            contactToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');

            if (isOpen) {
                if (contactSuccess) {
                    contactSuccess.classList.add('hidden');
                }
                contactForm.classList.remove('hidden');
                contactForm.querySelector('[name="name"]').focus();
            }
        });

        if (contactSuccess) {
            contactSuccessTimer = window.setTimeout(() => {
                contactSuccess.classList.add('hidden');
                contactPanel.classList.add('hidden');
                contactToggle.setAttribute('aria-expanded', 'false');
            }, 5000);
        }
    </script>
</body>
</html>