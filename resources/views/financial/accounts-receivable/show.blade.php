<x-app-layout>
    @php
        $statusLabels = [
            'pending' => 'Pendente',
            'partially_paid' => 'Parcialmente recebida',
            'paid' => 'Recebida',
            'canceled' => 'Cancelada',
        ];
        $statusColors = [
            'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300',
            'partially_paid' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
            'paid' => 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300',
            'canceled' => 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300',
        ];
        $receivedTotal = $account->installments->sum(fn ($installment) => (float) $installment->received_amount);
        $balance = $account->status === 'canceled' ? 0 : $account->installments->sum(
            fn ($installment) => max(
                0,
                (float) $installment->amount
                    + (float) $installment->interest
                    + (float) $installment->fine
                    - (float) $installment->discount
                    - (float) $installment->received_amount,
            )
        );
        $canCancel = ! in_array($account->status, ['paid', 'canceled'], true);
    @endphp

    <div class="-mt-4 sm:-mt-6 lg:-mt-8 px-4 md:px-8 pt-2 pb-6 space-y-4">
        <div class="sticky top-0 z-30 -mx-4 md:-mx-8 px-4 md:px-8 pt-2 pb-3 bg-gray-50/95 dark:bg-slate-950/95 backdrop-blur border-b border-gray-200 dark:border-gray-700"
             data-account-detail-header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-2xl font-bold text-gray-800 dark:text-white">Conta a Receber #{{ $account->id }}</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400 break-words">{{ $account->description }}</p>
                </div>
                <div class="flex w-full flex-wrap gap-2 md:ml-auto md:w-auto md:max-w-3xl md:shrink-0 md:justify-end">
                    <a href="{{ route('accounts-receivable.index') }}"
                       class="px-2.5 py-1.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-bold text-gray-700 dark:text-gray-200">Voltar</a>
                    <a href="{{ route('accounts-receivable.export.pdf', ['customer_id' => $account->customer_id]) }}"
                       target="_blank" rel="noopener noreferrer"
                       class="px-2.5 py-1.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-bold text-gray-700 dark:text-gray-200">PDF</a>
                    <button type="button" onclick="document.getElementById('email-report').classList.toggle('hidden')"
                            class="px-2.5 py-1.5 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-bold text-gray-700 dark:text-gray-200">Enviar e-mail</button>
                    @if($account->customer->phone)
                        @php
                            $phone = preg_replace('/\D/', '', $account->customer->phone);
                            $phone = str_starts_with($phone, '55') ? $phone : '55' . $phone;
                            $message = urlencode('Olá, ' . $account->customer->name . '. Confira o lançamento da conta #' . $account->id . '.');
                        @endphp
                        <a href="https://wa.me/{{ $phone }}?text={{ $message }}" target="_blank" rel="noopener noreferrer"
                           class="px-2.5 py-1.5 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-bold">WhatsApp</a>
                    @endif
                    @if($canCancel)
                        <form method="POST" action="{{ route('accounts-receivable.cancel', $account) }}"
                              onsubmit="return confirm('Cancelar esta conta a receber?')">
                            @csrf
                            @method('PATCH')
                            <button class="px-2.5 py-1.5 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-bold">Cancelar conta</button>
                        </form>
                    @endif
                </div>
            </div>

            <section class="grid grid-cols-2 xl:grid-cols-4 gap-2 mt-3" data-account-summary>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                    <p class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Cliente</p>
                    <p class="font-bold mt-1 text-gray-800 dark:text-gray-100">{{ $account->customer->name }}</p>
                    @if($account->customer->email)
                        <p class="text-sm text-gray-500 dark:text-gray-400 break-all">{{ $account->customer->email }}</p>
                    @endif
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                    <p class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Valor total</p>
                    <p class="text-lg font-black text-orange-600 mt-1">R$ {{ number_format($account->total, 2, ',', '.') }}</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700">
                    <p class="text-xs font-bold uppercase text-gray-500 dark:text-gray-400">Total recebido</p>
                    <p class="text-lg font-black text-green-700 dark:text-green-400 mt-1">R$ {{ number_format($receivedTotal, 2, ',', '.') }}</p>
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
                        <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Origem</dt>
                        <dd class="font-semibold text-gray-800 dark:text-gray-200">
                            @if($account->serviceOrder)
                                <a href="{{ route('service-orders.show', $account->serviceOrder) }}" class="text-blue-600 dark:text-blue-400 underline">
                                    OS #{{ $account->serviceOrder->number }}
                                </a>
                            @else
                                Cadastro direto
                            @endif
                        </dd>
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
                    <div>
                        <dt class="text-xs uppercase text-gray-500 dark:text-gray-400">Descrição</dt>
                        <dd class="font-semibold text-gray-800 dark:text-gray-200">{{ $account->description }}</dd>
                    </div>
                </dl>
            </section>

            <div id="email-report" class="hidden mt-2">
                <form method="POST" action="{{ route('accounts-receivable.send-email') }}"
                      class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700 grid grid-cols-1 md:grid-cols-4 gap-2">
                    @csrf
                    <input type="hidden" name="filters[customer_id]" value="{{ $account->customer_id }}">
                    <input type="email" name="email" value="{{ $account->customer->email }}" placeholder="E-mail" required
                           class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <input type="text" name="subject" value="Conta a receber #{{ $account->id }}" aria-label="Assunto"
                           class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <input type="text" name="message" value="Segue o relatório da conta a receber." aria-label="Mensagem"
                           class="rounded-xl border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <button class="px-4 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl font-bold">Enviar</button>
                </form>
            </div>
        </div>

        @include('components.flash-message')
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
                <h3 class="text-lg font-black text-gray-800 dark:text-gray-100">Parcelas e recebimentos</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Registre recebimentos parciais ou quite cada parcela individualmente.</p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-x-auto">
                <table class="w-full min-w-[1250px] text-left">
                    <thead class="bg-gray-50 dark:bg-gray-900/30">
                        <tr>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Parcela</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Vencimento</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Valor base</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Juros</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Multa</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Desconto</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Recebido</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Saldo</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Status</th>
                            <th class="p-4 text-xs uppercase text-gray-500 dark:text-gray-400">Baixa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($account->installments as $installment)
                            @php
                                $installmentDue = max(
                                    0,
                                    (float) $installment->amount
                                        + (float) $installment->interest
                                        + (float) $installment->fine
                                        - (float) $installment->discount,
                                );
                                $installmentBalance = $account->status === 'canceled'
                                    ? 0
                                    : max(0, $installmentDue - (float) $installment->received_amount);
                                $installmentLabel = $installment->received_amount > 0 && $installment->status === 'pending'
                                    ? 'Parcial'
                                    : ($statusLabels[$installment->status] ?? ucfirst($installment->status));
                                $installmentColor = $installment->received_amount > 0 && $installment->status === 'pending'
                                    ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300'
                                    : ($statusColors[$installment->status] ?? 'bg-gray-100 text-gray-700');
                            @endphp
                            <tr id="parcela-{{ $installment->id }}" class="align-top">
                                <td class="p-4 font-bold text-gray-800 dark:text-gray-200">{{ $installment->number }}/{{ $account->installments->count() }}</td>
                                <td class="p-4 text-sm {{ $installment->due_date->lt(today()) && $installmentBalance > 0 ? 'font-bold text-red-600 dark:text-red-400' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ $installment->due_date->format('d/m/Y') }}
                                </td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installment->amount, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installment->interest, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installment->fine, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installment->discount, 2, ',', '.') }}</td>
                                <td class="p-4 font-mono text-sm text-green-700 dark:text-green-400">
                                    R$ {{ number_format($installment->received_amount, 2, ',', '.') }}
                                    @if($installment->paid_at)
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $installment->paid_at->format('d/m/Y H:i') }}</div>
                                    @endif
                                </td>
                                <td class="p-4 font-mono text-sm text-gray-800 dark:text-gray-200">R$ {{ number_format($installmentBalance, 2, ',', '.') }}</td>
                                <td class="p-4">
                                    <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold {{ $installmentColor }}">
                                        {{ $installmentLabel }}
                                    </span>
                                </td>
                                <td class="p-4 min-w-[400px]">
                                    @if($installment->status === 'pending' && $account->status !== 'canceled')
                                        <form method="POST" action="{{ route('accounts-receivable.installments.receive', $installment) }}"
                                              data-receipt-form
                                              data-amount="{{ number_format($installment->amount, 2, '.', '') }}"
                                              data-received="{{ number_format($installment->received_amount, 2, '.', '') }}"
                                              class="space-y-2">
                                            @csrf
                                            <div class="grid grid-cols-2 gap-2">
                                                <div>
                                                    <label for="received-amount-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Valor a receber</label>
                                                    <input id="received-amount-{{ $installment->id }}" type="number" name="received_amount" step="0.01" min="0"
                                                           max="{{ number_format($installmentBalance, 2, '.', '') }}" required data-received-input
                                                           value="{{ number_format($installmentBalance, 2, '.', '') }}"
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                                <div>
                                                    <label for="interest-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Juros</label>
                                                    <input id="interest-{{ $installment->id }}" type="number" name="interest" min="0" step="0.01"
                                                           value="{{ number_format($installment->interest, 2, '.', '') }}" data-receipt-adjustment
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                                <div>
                                                    <label for="fine-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Multa</label>
                                                    <input id="fine-{{ $installment->id }}" type="number" name="fine" min="0" step="0.01"
                                                           value="{{ number_format($installment->fine, 2, '.', '') }}" data-receipt-adjustment
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                                <div>
                                                    <label for="discount-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Desconto</label>
                                                    <input id="discount-{{ $installment->id }}" type="number" name="discount" min="0" step="0.01"
                                                           max="{{ number_format($installment->amount, 2, '.', '') }}"
                                                           value="{{ number_format($installment->discount, 2, '.', '') }}" data-receipt-adjustment
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                                <div>
                                                    <label for="payment-method-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Forma</label>
                                                    <select id="payment-method-{{ $installment->id }}" name="payment_method" required
                                                            class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                        <option value="transfer">Transferência</option>
                                                        <option value="pix">PIX</option>
                                                        <option value="cash">Espécie</option>
                                                        <option value="boleto">Boleto</option>
                                                        <option value="card">Cartão</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label for="received-at-{{ $installment->id }}" class="block text-xs font-bold text-gray-600 dark:text-gray-300">Data</label>
                                                    <input id="received-at-{{ $installment->id }}" type="date" name="paid_at" value="{{ now()->toDateString() }}"
                                                           class="w-full rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 text-sm">
                                                </div>
                                            </div>
                                            <button class="w-full px-3 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-bold">
                                                Registrar recebimento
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
        document.querySelectorAll('[data-receipt-form]').forEach((form) => {
            const amount = Number(form.dataset.amount);
            const alreadyReceived = Number(form.dataset.received);
            const receivedInput = form.querySelector('[data-received-input]');
            const adjustments = form.querySelectorAll('[data-receipt-adjustment]');

            const updateBalance = () => {
                const interest = Number(form.querySelector('[name="interest"]').value || 0);
                const fine = Number(form.querySelector('[name="fine"]').value || 0);
                const discount = Number(form.querySelector('[name="discount"]').value || 0);
                const amountDue = Math.max(0, amount + interest + fine - discount);
                const remaining = Math.max(0, amountDue - alreadyReceived);

                receivedInput.max = remaining.toFixed(2);
                if (!receivedInput.dataset.edited) {
                    receivedInput.value = remaining.toFixed(2);
                }
            };

            receivedInput.addEventListener('input', () => {
                receivedInput.dataset.edited = 'true';
            });
            adjustments.forEach((input) => input.addEventListener('input', updateBalance));
        });
    </script>
</x-app-layout>
