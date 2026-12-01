<section x-data="{ activeTab: @js($activeTab) }" class="mt-6 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
    <div class="border-b border-gray-100 px-4 dark:border-gray-700 sm:px-6">
        <nav class="flex gap-2 -mb-px overflow-x-auto" role="tablist" aria-label="Informações relacionadas ao cliente">
            <button type="button" role="tab" @click="activeTab = 'vehicles'"
                    :aria-selected="activeTab === 'vehicles'"
                    :class="activeTab === 'vehicles' ? 'border-orange-600 text-orange-600 dark:border-orange-400 dark:text-orange-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="shrink-0 border-b-2 px-4 py-4 text-sm font-bold transition">
                Veículos <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs dark:bg-gray-700">{{ $vehicles->total() }}</span>
            </button>
            <button type="button" role="tab" @click="activeTab = 'service-orders'"
                    :aria-selected="activeTab === 'service-orders'"
                    :class="activeTab === 'service-orders' ? 'border-orange-600 text-orange-600 dark:border-orange-400 dark:text-orange-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200'"
                    class="shrink-0 border-b-2 px-4 py-4 text-sm font-bold transition">
                Ordens de Serviço <span class="ml-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs dark:bg-gray-700">{{ $serviceOrders->total() }}</span>
            </button>
        </nav>
    </div>

    <div x-cloak x-show="activeTab === 'vehicles'" role="tabpanel" class="space-y-4 p-4 sm:p-6">
        @forelse($vehicles as $vehicle)
            <article class="rounded-xl border border-l-4 border-gray-100 border-l-green-500 p-4 dark:border-gray-700 dark:border-l-green-400">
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
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 px-4 py-10 text-center dark:border-gray-600">
                <p class="font-semibold text-gray-700 dark:text-gray-200">Nenhum veículo cadastrado para este cliente.</p>
                <button type="button" data-open-customer-vehicle-modal
                        class="mt-4 inline-flex rounded-xl bg-green-600 px-5 py-2 text-sm font-bold text-white transition hover:bg-green-700">
                    Cadastrar primeiro veículo
                </button>
            </div>
        @endforelse
        @if($vehicles->hasPages())
            <div class="pt-2">{{ $vehicles->links() }}</div>
        @endif
    </div>

    <div x-cloak x-show="activeTab === 'service-orders'" role="tabpanel" class="space-y-4 p-4 sm:p-6">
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
            <article class="rounded-xl border border-l-4 border-gray-100 border-l-orange-600 p-4 dark:border-gray-700 dark:border-l-orange-400">
                <div>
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
                        <span class="mx-1">·</span>
                        Total: R$ {{ number_format((float) $serviceOrder->total, 2, ',', '.') }}
                    </p>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-dashed border-gray-300 px-4 py-10 text-center dark:border-gray-600">
                <p class="font-semibold text-gray-700 dark:text-gray-200">Nenhuma ordem de serviço cadastrada para este cliente.</p>
            </div>
        @endforelse
        @if($serviceOrders->hasPages())
            <div class="pt-2">{{ $serviceOrders->links() }}</div>
        @endif
    </div>
</section>
