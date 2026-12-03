<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-black tracking-tight text-gray-800 dark:text-white">
                Olá, {{ $customer->name }}
            </h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Acompanhe seus veículos e serviços.</p>
        </div>
    </x-slot>

    <div class="space-y-8">
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <a href="{{ route('vehicles.index') }}" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Meus veículos</p>
                <p class="mt-2 text-3xl font-black text-gray-900 dark:text-white">{{ $vehiclesCount }}</p>
            </a>
            <a href="{{ route('service-orders.index') }}" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">OS em andamento</p>
                <p class="mt-2 text-3xl font-black text-gray-900 dark:text-white">{{ $openOrdersCount }}</p>
            </a>
            <a href="{{ route('client.accounts-receivable.index') }}" class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm transition hover:border-orange-300 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm font-semibold text-gray-500 dark:text-gray-400">Saldo em aberto</p>
                <p class="mt-2 text-3xl font-black text-gray-900 dark:text-white">R$ {{ number_format($openBalance, 2, ',', '.') }}</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $openInstallmentsCount }} parcela(s) em aberto</p>
            </a>
        </section>

        <section class="grid gap-6 xl:grid-cols-2">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-black text-gray-800 dark:text-white">Meus veículos</h3>
                    <a href="{{ route('vehicles.index') }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">Ver todos</a>
                </div>

                @forelse($vehicles as $vehicle)
                    <a href="{{ route('vehicles.show', $vehicle) }}" class="flex items-center justify-between gap-4 border-t border-gray-100 py-4 first:border-0 dark:border-gray-700">
                        <div>
                            <p class="font-bold text-gray-800 dark:text-gray-200">{{ $vehicle->brand?->name }} {{ $vehicle->model }}</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">{{ $vehicle->plate }} · {{ $vehicle->year ?: 'Ano não informado' }}</p>
                        </div>
                        <span class="text-sm font-bold text-orange-600">Detalhes</span>
                    </a>
                @empty
                    <p class="border-t border-gray-100 py-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">Nenhum veículo cadastrado.</p>
                @endforelse
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <h3 class="text-lg font-black text-gray-800 dark:text-white">Ordens recentes</h3>
                    <a href="{{ route('service-orders.index') }}" class="text-sm font-bold text-orange-600 hover:text-orange-700">Ver todas</a>
                </div>

                @forelse($recentOrders as $order)
                    <a href="{{ route('service-orders.show', $order) }}" class="flex items-center justify-between gap-4 border-t border-gray-100 py-4 first:border-0 dark:border-gray-700">
                        <div>
                            <p class="font-bold text-gray-800 dark:text-gray-200">OS #{{ $order->number }} · {{ $order->title }}</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ $order->vehicle?->plate ?? 'Sem veículo' }} · Entrada {{ \Carbon\Carbon::parse($order->entry_date)->format('d/m/Y') }}
                            </p>
                        </div>
                        @include('serviceOrder.partials.status-badge', ['status' => $order->status])
                    </a>
                @empty
                    <p class="border-t border-gray-100 py-4 text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400">Nenhuma ordem de serviço cadastrada.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
