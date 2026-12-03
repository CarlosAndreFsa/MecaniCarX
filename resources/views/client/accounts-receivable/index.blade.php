<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-black tracking-tight text-gray-800 dark:text-white">Minhas contas em aberto</h2>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Parcelas pendentes vinculadas ao seu cadastro.</p>
        </div>
    </x-slot>

    <div class="space-y-5">
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 dark:bg-gray-900/40">
                        <tr>
                            <th class="p-4 text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Conta / OS</th>
                            <th class="p-4 text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Parcela</th>
                            <th class="p-4 text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Vencimento</th>
                            <th class="p-4 text-right text-xs font-black uppercase tracking-wider text-gray-500 dark:text-gray-400">Saldo da parcela</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($installments as $installment)
                            @php
                                $dueAmount = (float) $installment->amount
                                    + (float) $installment->interest
                                    + (float) $installment->fine
                                    - (float) $installment->discount;
                                $balance = max(0, $dueAmount - (float) $installment->received_amount);
                            @endphp
                            <tr>
                                <td class="p-4">
                                    <p class="font-bold text-gray-800 dark:text-gray-200">{{ $installment->accountReceivable->description }}</p>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        {{ $installment->accountReceivable->serviceOrder
                                            ? 'OS #'.$installment->accountReceivable->serviceOrder->number
                                            : 'Lançamento direto' }}
                                    </p>
                                </td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">
                                    {{ $installment->number }}
                                    @if($installment->received_amount > 0)
                                        <span class="ml-1 rounded-full bg-yellow-100 px-2 py-1 text-xs font-bold text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300">Parcial</span>
                                    @endif
                                </td>
                                <td class="p-4 text-sm text-gray-700 dark:text-gray-300">{{ $installment->due_date->format('d/m/Y') }}</td>
                                <td class="p-4 text-right font-bold text-gray-900 dark:text-white">R$ {{ number_format($balance, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Você não possui parcelas em aberto.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($installments->hasPages())
            <div>{{ $installments->links() }}</div>
        @endif
    </div>
</x-app-layout>
