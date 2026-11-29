<x-app-layout>
    @php
        $statusLabels = [
            'pending' => 'Pendente',
            'partially_paid' => 'Parcialmente paga',
            'paid' => 'Paga',
            'canceled' => 'Cancelada',
        ];
        $statusColors = [
            'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
            'partially_paid' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            'paid' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'canceled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        ];
        $paidTotal = $account->installments->sum(fn ($installment) => (float) $installment->paid_amount);
        $balance = $account->status === 'canceled' ? 0 : $account->installments->sum(
            fn ($installment) => max(0, (float) $installment->amount - (float) $installment->discount + (float) $installment->interest_fine - (float) $installment->paid_amount)
        );
        $canCancel = ! in_array($account->status, ['paid', 'canceled'], true) && $paidTotal <= 0;
    @endphp

    <div class="-mt-4 sm:-mt-6 lg:-mt-8 px-4 md:px-8 pt-2 pb-6 space-y-4">
        <div class="sticky top-0 z-30 -mx-4 md:-mx-8 px-4 md:px-8 pt-2 pb-3 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur border-b border-gray-200 dark:border-gray-700"
             data-account-detail-header>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="min-w-0">
                    <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Conta a Pagar #{{ $account->id }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 break-words">{{ $account->description }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('accounts-payable.index') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-xl text-sm font-bold text-gray-700 dark:text-gray-200">Voltar</a>
                    @if($canCancel)
                        <form method="POST" action="{{ route('accounts-payable.cancel', $account) }}"
                              onsubmit="return confirm('Cancelar esta conta a pagar?')">
                            @csrf
                            @method('PATCH')
                            <button class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-bold">Cancelar conta</button>
                        </form>
                    @endif
                </div>
            </div>

            <section class="grid grid-cols-2 xl:grid-cols-4 gap-2 mt-3" data-account-summary>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                    <p class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Fornecedor</p>
                    <p class="font-bold mt-1 text-gray-800 dark:text-gray-100">{{ $account->supplier?->name ?? 'Despesa sem fornecedor' }}</p>
                    @if($account->supplier?->name_fantasy)
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $account->supplier->name_fantasy }}</p>
                    @endif
                    @if($account->supplier?->email)
                        <p class="text-sm text-gray-500 dark:text-gray-400 break-all">{{ $account->supplier->email }}</p>
                    @endif
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                    <p class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Valor total</p>
                    <p class="text-lg font-black text-orange-600 mt-1">R$ {{ number_format($account->total, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                    <p class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Total pago</p>
                    <p class="text-lg font-black text-green-700 dark:text-green-400 mt-1">R$ {{ number_format($paidTotal, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                    <p class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Saldo em aberto</p>
                    <p class="text-lg font-black text-gray-800 dark:text-gray-100 mt-1">R$ {{ number_format($balance, 2, ',', '.') }}</p>
                </div>
            </section>

            <section class="mt-2 rounded-xl bg-white dark:bg-gray-800 px-3 py-2 border border-gray-100 dark:border-gray-700"
                     data-account-details-summary>
                <dl class="grid grid-cols-2 xl:grid-cols-4 gap-x-4 gap-y-2 text-sm">
                    <div>
                        <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Categoria</dt>
                        <dd class="font-semibold text-gray-800 dark:text-gray-200">{{ $account->categoryLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Documento</dt>
                        <dd class="font-semibold text-gray-800 dark:text-gray-200">{{ $account->document_number ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Emissão</dt>
                        <dd class="font-semibold text-gray-800 dark:text-gray-200">{{ $account->issue_date->format('d/m/Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Status</dt>
                        <dd>
                            <span class="inline-flex mt-1 px-3 py-1 rounded-full text-xs font-bold {{ $statusColors[$account->status] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ $statusLabels[$account->status] ?? ucfirst($account->status) }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 dark:bg-green-900/30 dark:border-green-400 dark:text-green-300 p-4 rounded-r-xl" role="status">
                {{ session('success') }}
            </div>
        @endif
        @if($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 dark:bg-red-900/30 dark:border-red-400 dark:text-red-300 p-4 rounded-r-xl" role="alert">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        @if($account->notes)
            <section class="bg-white dark:bg-gray-800 p-4 rounded-2xl border border-gray-100 dark:border-gray-700">
                <h3 class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Observações</h3>
                <p class="mt-1 text-sm text-gray-800 dark:text-gray-200 whitespace-pre-line">{{ $account->notes }}</p>
            </section>
        @endif

        <section id="parcelas" class="space-y-3">
            <div>
                <h3 class="text-lg font-black text-gray-800 dark:text-gray-100">Parcelas e pagamentos</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Registre pagamentos parciais ou quite cada parcela. Juros e multa são armazenados juntos conforme a pagamento.</p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left">
                    <thead class="bg-gray-50 dark:bg-gray-900/30">
                        <tr>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Parcela</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Vencimento</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Valor base</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Juros e multa</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Desconto</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Pago</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Baixa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($account->installments as $installment)
                            @php
                                $installmentDue = max(0, (float) $installment->amount - (float) $installment->discount + (float) $installment->interest_fine);
                                $installmentBalance = max(0, $installmentDue - (float) $installment->paid_amount);
                            @endphp
                            <tr id="parcela-{{ $installment->id }}" class="align-top">
                                <td class="p-4 font-bold text-gray-800 dark:text-gray-200">{{ $installment->number }}/{{ $account->installments->count() }}</td>
                                <td class="p-4 text-sm {{ $installment->due_date->lt(today()) && $installmentBalance > 0 ? 'font-bold text-red-600 dark:text-red-400' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $installment->due_date->format('d/m/Y') }}
                                </td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installment->amount, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installment->interest_fine, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installment->discount, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm text-green-700 dark:text-green-400">
                                    R$ {{ number_format($installment->paid_amount, 2, ',', '.') }}
                                    <div class="text-xs text-gray-500 dark:text-gray-400">Saldo: R$ {{ number_format($installmentBalance, 2, ',', '.') }}</div>
                                </td>
                                <td class="p-4 min-w-[360px]">
                                    <span class="inline-flex px-3 py-1 mb-2 rounded-full text-xs font-bold {{ $statusColors[$installment->status] ?? 'bg-gray-100 text-gray-700' }}">
                                        {{ $statusLabels[$installment->status] ?? ucfirst($installment->status) }}
                                    </span>
                                    @if($installment->status === 'pending' && $account->status !== 'canceled')
                                        <form method="POST" action="{{ route('accounts-payable.installments.pay', $installment) }}"
                                              data-payment-form data-amount="{{ number_format($installment->amount, 2, '.', '') }}"
                                              data-paid="{{ number_format($installment->paid_amount, 2, '.', '') }}"
                                              class="space-y-2">
                                            @csrf
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label for="paid-amount-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Valor a pagar</label>
                                                    <input id="paid-amount-{{ $installment->id }}" type="number" name="paid_amount" min="0.01" step="0.01"
                                                           max="{{ number_format($installmentBalance, 2, '.', '') }}"
                                                           value="{{ number_format($installmentBalance, 2, '.', '') }}" required data-paid-input
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                                <div>
                                                    <label for="interest-fine-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Juros e multa</label>
                                                    <input id="interest-fine-{{ $installment->id }}" type="number" name="interest_fine" min="0" step="0.01"
                                                           value="{{ number_format($installment->interest_fine, 2, '.', '') }}" data-adjustment
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                                <div>
                                                    <label for="discount-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Desconto</label>
                                                    <input id="discount-{{ $installment->id }}" type="number" name="discount" min="0" step="0.01"
                                                           max="{{ number_format($installment->amount, 2, '.', '') }}"
                                                           value="{{ number_format($installment->discount, 2, '.', '') }}" data-adjustment
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                                <div>
                                                    <label for="payment-method-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Forma</label>
                                                    <select id="payment-method-{{ $installment->id }}" name="payment_method" required
                                                            class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                        @foreach(['cash' => 'Espécie', 'pix' => 'PIX', 'boleto' => 'Boleto', 'card' => 'Cartão', 'transfer' => 'Transferência'] as $method => $label)
                                                            <option value="{{ $method }}" @selected($installment->payment_method === $method)>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <details class="text-xs">
                                                <summary class="cursor-pointer font-bold text-gray-600 dark:text-gray-300">Dados adicionais</summary>
                                                <div class="grid grid-cols-1 gap-2 pt-2">
                                                    <label class="font-bold text-gray-600 dark:text-gray-300">
                                                        Código de barras
                                                        <input type="text" name="barcode" maxlength="100" value="{{ $installment->barcode }}"
                                                               class="w-full mt-1 rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm font-normal">
                                                    </label>
                                                    <label class="font-bold text-gray-600 dark:text-gray-300">
                                                        Data do pagamento
                                                        <input type="datetime-local" name="paid_at"
                                                               class="w-full mt-1 rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm font-normal">
                                                    </label>
                                                    <label class="font-bold text-gray-600 dark:text-gray-300">
                                                        Observações
                                                        <input type="text" name="notes" value="{{ $installment->notes }}"
                                                               class="w-full mt-1 rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm font-normal">
                                                    </label>
                                                </div>
                                            </details>
                                            <button class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-bold">
                                                Registrar pagamento
                                            </button>
                                        </form>
                                    @elseif($installment->status === 'paid')
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            @if($installment->paid_at)
                                                Pago em {{ $installment->paid_at->format('d/m/Y H:i') }}
                                            @endif
                                            @if($installment->paidBy) por {{ $installment->paidBy->name }} @endif
                                        </div>
                                        <form method="POST" action="{{ route('accounts-payable.installments.cancel-payment', $installment) }}"
                                              class="mt-2" onsubmit="return confirm('Cancelar o pagamento desta parcela? Ela voltará para contas a pagar.')">
                                            @csrf
                                            @method('PATCH')
                                            <button class="px-3 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-bold">
                                                Cancelar pagamento
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </section>
    </div>

    <script>
        document.querySelectorAll('[data-payment-form]').forEach((form) => {
            const amount = Number(form.dataset.amount);
            const paid = Number(form.dataset.paid);
            const paymentInput = form.querySelector('[data-paid-input]');
            const adjustments = form.querySelectorAll('[data-adjustment]');

            const updateBalance = () => {
                const discount = Number(form.querySelector('[name="discount"]').value || 0);
                const interestFine = Number(form.querySelector('[name="interest_fine"]').value || 0);
                const remaining = Math.max(0, amount - discount + interestFine - paid);

                paymentInput.max = remaining.toFixed(2);
                if (!paymentInput.dataset.edited) {
                    paymentInput.value = remaining.toFixed(2);
                }
            };

            paymentInput.addEventListener('input', () => {
                paymentInput.dataset.edited = 'true';
            });
            adjustments.forEach((input) => input.addEventListener('input', updateBalance));
        });
    </script>
</x-app-layout>
