<x-app-layout>
    <x-slot name="header">
        <div class="px-4 md:px-8">
            <h2 class="text-2xl font-bold text-gray-800 dark:text-white tracking-tight">
                {{ auth()->user()->role === 'client' ? 'Meu cadastro' : 'Dados do Cliente' }}
                <span class="text-orange-600">{{ $customer->name }}</span>
            </h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 font-medium italic">Detalhes e informações de contato</p>
        </div>
    </x-slot>

    <div class="pt-6 pb-12 w-full max-w-7xl mx-auto">
        <div class="px-4 md:px-8 space-y-6">
            <div class="sticky top-0 z-30 -mx-4 md:-mx-8 px-4 md:px-8 py-3 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur border-b border-gray-200 dark:border-gray-700">
                <div class="flex flex-col sm:flex-row sm:justify-end gap-3">
                    <a href="{{ auth()->user()->role === 'client' ? route('painel') : route('customer.index') }}"
                       class="w-full sm:w-auto px-5 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition font-semibold text-sm shadow-sm text-center">
                        {{ auth()->user()->role === 'client' ? 'Voltar ao painel' : 'Voltar' }}
                    </a>
                    @if($clientPreviewAvailable)
                        <form method="POST" action="{{ route('client-preview.start', $customer) }}" class="m-0 w-full sm:w-auto">
                            @csrf
                            <button type="submit"
                                    class="w-full sm:w-auto rounded-xl bg-orange-600 px-5 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-orange-700">
                                Simular portal do cliente
                            </button>
                        </form>
                    @endif
                    @if (auth()->user()->role !== 'client')
                        <button type="button" @click="$dispatch('open-customer-vehicle-modal')"
                           class="w-full sm:w-auto px-5 py-2 bg-green-600 text-white rounded-xl hover:bg-green-700 transition font-bold text-sm text-center shadow-sm">
                            Cadastrar Veículo
                        </button>
                        <a href="{{ route('service-orders.create', array_filter([
                                'customer_id' => $customer->id,
                                'vehicle_id' => $serviceOrderVehicleId,
                            ])) }}" target="_blank" rel="noopener"
                           class="w-full sm:w-auto inline-flex items-center justify-center rounded-lg border border-blue-200 bg-white px-3 py-1.5 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-800 dark:bg-gray-800 dark:text-blue-300 dark:hover:bg-gray-700">
                            Nova OS
                        </a>
                        <form method="POST" action="{{ route('customer.active', $customer) }}" class="m-0 w-full sm:w-auto">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                                    class="w-full sm:w-auto px-5 py-2 rounded-xl transition font-bold text-sm shadow-sm border {{ $customer->active ? 'bg-red-50 text-red-600 hover:bg-red-100 border-red-200 dark:bg-red-900/20 dark:border-red-900/50 dark:hover:bg-red-900/40' : 'bg-green-50 text-green-600 hover:bg-green-100 border-green-200 dark:bg-green-900/20 dark:border-green-900/50 dark:hover:bg-green-900/40' }}">
                                {{ $customer->active ? 'Desativar' : 'Ativar' }}
                            </button>
                        </form>
                        <a href="{{ route('customer.edit', $customer) }}"
                           class="w-full sm:w-auto px-5 py-2 bg-orange-600 text-white rounded-xl hover:bg-orange-700 shadow-lg shadow-orange-600/20 transition font-bold text-sm text-center">
                            Editar Cliente
                        </a>
                    @endif
                </div>
            </div>

            @include('customer.partials.flash-message')
            @if(auth()->user()->role !== 'client' && session('temporary_password'))
                <div class="rounded-xl border-l-4 border-blue-500 bg-blue-50 p-4 text-blue-800 dark:border-blue-400 dark:bg-blue-900/30 dark:text-blue-300" role="status">
                    <p class="font-bold">Acesso temporário criado</p>
                    <p class="mt-1 text-sm">E-mail: <strong>{{ session('temporary_email') }}</strong></p>
                    <p class="text-sm">Senha temporária: <strong>{{ session('temporary_password') }}</strong></p>
                </div>
            @endif
            @if(auth()->user()->role !== 'client')
                @include('customer.partials.vehicle-modal')
            @endif

            <section class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6 overflow-hidden relative">
                <div class="absolute top-0 left-0 w-1 h-full {{ $customer->active ? 'bg-green-500 dark:bg-green-400' : 'bg-red-500 dark:bg-red-400' }}"></div>
                <div class="flex justify-between items-start mb-6 border-b border-gray-100 dark:border-gray-700 pb-4">
                    <h3 class="text-lg font-black text-gray-700 dark:text-gray-200 flex items-center gap-2 uppercase tracking-tighter">
                        <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7-7h14a7 7 0 00-7 7z"/>
                        </svg>
                        Informações Gerais
                    </h3>
                    <span class="px-3 py-1 text-[10px] font-black rounded-lg uppercase {{ $customer->active ? 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-400' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-400' }}">
                        {{ $customer->active ? 'Ativo' : 'Inativo' }}
                    </span>
                </div>
                <dl class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">CPF / CNPJ</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $customer->cpf_cnpj ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Razão Social / Nome</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $customer->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Nome Fantasia</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $customer->name_fantasy ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">E-mail</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-all">{{ $customer->email ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Telefone</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $customer->phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Website</dt>
                        <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-all">
                            @if($customer->website)
                                <a href="{{ str_starts_with($customer->website, 'http') ? $customer->website : 'https://' . $customer->website }}"
                                   target="_blank" rel="noopener noreferrer" class="text-orange-600 hover:underline">{{ $customer->website }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm p-6 border-l-4 border-l-orange-600 dark:border-l-orange-400">
                <h3 class="text-lg font-black text-gray-700 dark:text-gray-200 mb-6 flex items-center gap-2 uppercase tracking-tighter border-b border-gray-100 dark:border-gray-700 pb-4">
                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    Endereço
                </h3>
                @if($customer->address && ($customer->address->street || $customer->address->number || $customer->address->complement || $customer->address->district || $customer->address->city || $customer->address->state || $customer->address->zip_code || $customer->address->country))
                    <dl class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">CEP</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $customer->address->zip_code ?: '—' }}</dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Logradouro</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $customer->address->street ?: '—' }}, {{ $customer->address->number ?: 'S/N' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Complemento</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $customer->address->complement ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Bairro</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $customer->address->district ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">Cidade / Estado</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200 break-words">{{ $customer->address->city ?: '—' }} / {{ $customer->address->state ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-black text-gray-500 dark:text-gray-400 uppercase tracking-widest mb-1">País</dt>
                            <dd class="text-base font-bold text-gray-800 dark:text-gray-200">{{ $customer->address->country ?: '—' }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="text-center py-6">
                        <p class="text-gray-500 dark:text-gray-400 font-medium">Nenhum endereço cadastrado para este cliente.</p>
                    </div>
                @endif
            </section>

            <section x-data="{ activeTab: @js($activeTab) }" class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl shadow-sm overflow-hidden">
                <div class="border-b border-gray-100 dark:border-gray-700 px-4 sm:px-6">
                    <nav class="flex gap-2 -mb-px overflow-x-auto" role="tablist" aria-label="Informações relacionadas ao cliente">
                        <button type="button" role="tab"
                                @click="activeTab = 'vehicles'"
                                :aria-selected="activeTab === 'vehicles'"
                                :class="activeTab === 'vehicles' ? 'border-orange-600 text-orange-600 dark:border-orange-400 dark:text-orange-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                class="shrink-0 border-b-2 px-4 py-4 text-sm font-bold transition">
                            Veículos <span class="ml-1 rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs">{{ $vehicles->total() }}</span>
                        </button>
                        <button type="button" role="tab"
                                @click="activeTab = 'service-orders'"
                                :aria-selected="activeTab === 'service-orders'"
                                :class="activeTab === 'service-orders' ? 'border-orange-600 text-orange-600 dark:border-orange-400 dark:text-orange-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                                class="shrink-0 border-b-2 px-4 py-4 text-sm font-bold transition">
                            Ordens de Serviço <span class="ml-1 rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs">{{ $serviceOrders->total() }}</span>
                        </button>
                    </nav>
                </div>

                <div x-cloak x-show="activeTab === 'vehicles'" role="tabpanel" class="p-4 sm:p-6 space-y-4">
                    @forelse($vehicles as $vehicle)
                        <article class="flex flex-col gap-3 rounded-xl border border-l-4 border-gray-100 border-l-green-500 p-4 dark:border-gray-700 dark:border-l-green-400 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h4 class="font-bold text-gray-800 dark:text-gray-200">{{ $vehicle->brand?->name }} {{ $vehicle->model }}</h4>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    Placa: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $vehicle->plate }}</span>
                                    <span class="mx-1">·</span>
                                    Ano: {{ $vehicle->year ?: '—' }}
                                    <span class="mx-1">·</span>
                                    Cor: {{ $vehicle->color ?: '—' }}
                                </p>
                            </div>
                            <a href="{{ route('vehicles.show', $vehicle) }}" target="_blank" rel="noopener"
                               class="shrink-0 rounded-lg px-4 py-2 text-center text-sm font-bold text-orange-600 hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-gray-700">
                                Ver veículo
                            </a>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 px-4 py-10 text-center">
                            <p class="font-semibold text-gray-700 dark:text-gray-200">Nenhum veículo cadastrado para este cliente.</p>
                            @if(auth()->user()->role !== 'client')
                                <button type="button" @click="$dispatch('open-customer-vehicle-modal')"
                                   class="mt-4 inline-flex rounded-xl bg-orange-600 px-5 py-2 text-sm font-bold text-white transition hover:bg-orange-700">
                                    Cadastrar primeiro veículo
                                </button>
                            @endif
                        </div>
                    @endforelse
                    @if($vehicles->hasPages())
                        <div class="pt-2">{{ $vehicles->links() }}</div>
                    @endif
                </div>

                <div x-cloak x-show="activeTab === 'service-orders'" role="tabpanel" class="p-4 sm:p-6 space-y-4">
                    @forelse($serviceOrders as $serviceOrder)
                        @php
                            $statusLabels = [
                                'open' => 'Aberta',
                                'in_progress' => 'Em andamento',
                                'completed' => 'Concluída',
                                'canceled' => 'Cancelada',
                            ];
                            $statusStyles = [
                                'open' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300',
                                'in_progress' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/40 dark:text-yellow-300',
                                'completed' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300',
                                'canceled' => 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300',
                            ];
                        @endphp
                        <article class="flex flex-col gap-3 rounded-xl border border-l-4 border-gray-100 border-l-orange-600 p-4 dark:border-gray-700 dark:border-l-orange-400 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="font-bold text-gray-800 dark:text-gray-200">OS {{ $serviceOrder->number }}</h4>
                                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusStyles[$serviceOrder->status] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
                                        {{ $statusLabels[$serviceOrder->status] ?? ucfirst($serviceOrder->status) }}
                                    </span>
                                </div>
                                <p class="mt-1 truncate text-sm font-medium text-gray-600 dark:text-gray-300">{{ $serviceOrder->title }}</p>
                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $serviceOrder->vehicle ? $serviceOrder->vehicle->plate . ' · ' . $serviceOrder->vehicle->model : 'Sem veículo vinculado' }}
                                    <span class="mx-1">·</span>
                                    Entrada: {{ \Illuminate\Support\Carbon::parse($serviceOrder->entry_date)->format('d/m/Y') }}
                                    @if($serviceOrder->entry_time)
                                        às {{ substr($serviceOrder->entry_time, 0, 5) }}
                                    @endif
                                    @if(auth()->user()->role !== 'client')
                                        <span class="mx-1">·</span>
                                        Total: R$ {{ number_format((float) $serviceOrder->total, 2, ',', '.') }}
                                    @endif
                                </p>
                            </div>
                            <a href="{{ route('service-orders.show', $serviceOrder) }}" target="_blank" rel="noopener"
                               class="shrink-0 rounded-lg px-4 py-2 text-center text-sm font-bold text-orange-600 hover:bg-orange-50 dark:text-orange-400 dark:hover:bg-gray-700">
                                Ver ordem
                            </a>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-300 dark:border-gray-600 px-4 py-10 text-center">
                            <p class="font-semibold text-gray-700 dark:text-gray-200">Nenhuma ordem de serviço cadastrada para este cliente.</p>
                        </div>
                    @endforelse
                    @if($serviceOrders->hasPages())
                        <div class="pt-2">{{ $serviceOrders->links() }}</div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
