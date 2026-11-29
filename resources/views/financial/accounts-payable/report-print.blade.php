<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Contas a Pagar</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: Arial, sans-serif; margin: 20px; color: #111827; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #d1d5db; padding: 7px 5px; text-align: left; }
        th { font-size: 10px; text-transform: uppercase; }
        .right { text-align: right; white-space: nowrap; }
        button { margin-bottom: 12px; padding: 8px 14px; cursor: pointer; }
        @media print { button { display: none; } }
        @if($format === 'thermal')
            @page { size: 80mm auto; margin: 3mm; }
            body { font-size: 9px; margin: 0; }
            table { font-size: 8px; }
            th, td { padding: 4px 2px; }
            th:nth-child(2), td:nth-child(2),
            th:nth-child(3), td:nth-child(3),
            th:nth-child(7), td:nth-child(7),
            th:nth-child(9), td:nth-child(9),
            th:nth-child(10), td:nth-child(10) { display: none; }
        @endif
    </style>
</head>
<body>
    <button onclick="window.print()">Imprimir</button>
    <h2>Contas a Pagar</h2>
    <p>Relatório gerado em {{ now()->format('d/m/Y H:i') }}</p>
    <table>
        <thead>
            <tr>
                <th>Conta</th>
                <th>Fornecedor</th>
                <th>Descrição</th>
                <th>Parcela</th>
                <th>Vencimento</th>
                <th class="right">Valor</th>
                <th class="right">Pago</th>
                <th class="right">Saldo</th>
                <th>Status</th>
                <th>Pagamento</th>
            </tr>
        </thead>
        <tbody>
            @forelse($accounts as $account)
                @foreach($account->installments as $installment)
                    @php
                        $amountDue = max(0, (float) $installment->amount - (float) $installment->discount + (float) $installment->interest_fine);
                        $balance = max(0, $amountDue - (float) $installment->paid_amount);
                    @endphp
                    <tr>
                        <td>#{{ $account->id }}</td>
                        <td>{{ $account->supplier?->name ?? 'Despesa sem fornecedor' }}</td>
                        <td>{{ $account->description }}</td>
                        <td>{{ $installment->number }}/{{ $account->installments->count() }}</td>
                        <td>{{ $installment->due_date->format('d/m/Y') }}</td>
                        <td class="right">R$ {{ number_format($amountDue, 2, ',', '.') }}</td>
                        <td class="right">R$ {{ number_format($installment->paid_amount, 2, ',', '.') }}</td>
                        <td class="right">R$ {{ number_format($balance, 2, ',', '.') }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $installment->status)) }}</td>
                        <td>{{ $installment->paid_at?->format('d/m/Y H:i') ?? '—' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="10">Nenhuma conta a pagar encontrada.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
