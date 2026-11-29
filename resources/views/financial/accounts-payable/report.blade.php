<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .muted { color: #6b7280; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th { background: #f3f4f6; text-transform: uppercase; font-size: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 5px; text-align: left; }
        .right { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <p class="muted">Gerado em {{ now()->format('d/m/Y H:i') }}</p>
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
