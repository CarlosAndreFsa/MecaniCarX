<?php

namespace App\Http\Controllers;

use App\Models\AccountReceivable;
use App\Models\Customer;
use App\Models\ReceivableInstallment;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountReceivableController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
        ]);
        $installments = $this->installmentQuery($request)
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->withQueryString();
        $customers = Customer::where('company_id', $request->user()->company_id)
            ->where('active', true)
            ->orderBy('name')
            ->get();
        $groupBy = $request->string('group_by')->toString();

        $groups = null;
        if (in_array($groupBy, ['customer', 'service_order', 'due_date'], true)) {
            $groups = match ($groupBy) {
                'customer' => $installments->getCollection()->groupBy(fn ($installment) => $installment->accountReceivable->customer->name),
                'service_order' => $installments->getCollection()->groupBy(fn ($installment) => $installment->accountReceivable->serviceOrder
                    ? 'OS #' . $installment->accountReceivable->serviceOrder->number
                    : 'Cadastro direto'),
                'due_date' => $installments->getCollection()->groupBy(fn ($installment) => $installment->due_date->format('Y-m-d')),
            };
        }

        return view('financial.accounts-receivable.index', compact('installments', 'customers', 'groups', 'groupBy'));
    }

    private function filteredAccounts(Request $request)
    {
        return $this->accountQuery($request)->get();
    }

    private function installmentQuery(Request $request): Builder
    {
        $query = ReceivableInstallment::query()
            ->with([
                'accountReceivable.customer',
                'accountReceivable.serviceOrder',
                'accountReceivable.installments',
            ])
            ->whereHas('accountReceivable', fn ($q) => $q->where('company_id', $request->user()->company_id));

        if ($request->input('status') === 'open') {
            $query->where('status', 'pending');
        } elseif ($request->input('status') === 'received') {
            $query->where('received_amount', '>', 0);
        } elseif ($request->input('status') === 'paid') {
            $query->where('status', 'paid');
        } elseif ($request->input('status') === 'canceled') {
            $query->where('status', 'canceled');
        }

        if ($request->filled('from')) {
            $query->whereDate('due_date', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('due_date', '<=', $request->input('to'));
        }
        if ($request->filled('customer_id')) {
            $query->whereHas('accountReceivable', fn ($q) => $q->where('customer_id', $request->integer('customer_id')));
        }

        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $query->whereHas('accountReceivable', function ($accountQuery) use ($search) {
                $accountQuery
                    ->where('description', 'like', $search)
                    ->orWhereHas('customer', fn ($customerQuery) => $customerQuery->where('name', 'like', $search))
                    ->orWhereHas('serviceOrder', fn ($orderQuery) => $orderQuery->where('number', 'like', $search));
            });
        }
        if ($request->filled('service_order')) {
            $query->whereHas('accountReceivable.serviceOrder', fn ($q) => $q->where('number', 'like', '%' . $request->service_order . '%'));
        }

        return $query
            ->orderBy('due_date')
            ->orderBy('account_receivable_id')
            ->orderBy('number');
    }

    private function accountQuery(Request $request): Builder
    {
        $query = AccountReceivable::query()
            ->with(['customer', 'serviceOrder', 'installments'])
            ->where('company_id', $request->user()->company_id);

        $status = $request->input('status');
        if ($status === 'open') {
            $query->whereIn('status', ['pending', 'partially_paid']);
        } elseif ($status === 'received') {
            $query->whereIn('status', ['partially_paid', 'paid']);
        } elseif (in_array($status, ['pending', 'partially_paid', 'paid', 'canceled'], true)) {
            $query->where('status', $status);
        }

        if ($request->filled('search')) {
            $search = '%' . $request->input('search') . '%';
            $query->where(function ($accountQuery) use ($search) {
                $accountQuery
                    ->where('description', 'like', $search)
                    ->orWhereHas('customer', fn ($customerQuery) => $customerQuery->where('name', 'like', $search))
                    ->orWhereHas('serviceOrder', fn ($orderQuery) => $orderQuery->where('number', 'like', $search));
            });
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }

        if ($request->filled('from') || $request->filled('to')) {
            $query->whereHas('installments', function ($q) use ($request) {
                if ($request->filled('from')) {
                    $q->whereDate('due_date', '>=', $request->input('from'));
                }
                if ($request->filled('to')) {
                    $q->whereDate('due_date', '<=', $request->input('to'));
                }
            });
        }

        if ($request->filled('service_order')) {
            $query->whereHas('serviceOrder', fn ($q) => $q->where('number', 'like', '%' . $request->service_order . '%'));
        }

        return $query
            ->orderByRaw("
                COALESCE(
                    (SELECT MIN(due_date) FROM receivable_installments
                     WHERE receivable_installments.account_receivable_id = accounts_receivable.id
                       AND receivable_installments.status = 'pending'),
                    (SELECT MIN(due_date) FROM receivable_installments
                     WHERE receivable_installments.account_receivable_id = accounts_receivable.id
                       AND receivable_installments.status = 'paid'),
                    accounts_receivable.issue_date
                ) ASC
            ")
            ->orderBy('accounts_receivable.id');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $accounts = $this->filteredAccounts($request);

        return response()->streamDownload(function () use ($accounts) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['Conta', 'Cliente', 'OS', 'Descricao', 'Emissao', 'Vencimento', 'Valor base', 'Juros', 'Multa', 'Desconto', 'Valor devido', 'Recebido', 'Saldo', 'Status']);

            foreach ($accounts as $account) {
                foreach ($account->installments as $installment) {
                    $amountDue = max(
                        0,
                        (float) $installment->amount
                            + (float) $installment->interest
                            + (float) $installment->fine
                            - (float) $installment->discount,
                    );
                    $balance = max(0, $amountDue - (float) $installment->received_amount);

                    fputcsv($output, [
                        $account->id,
                        $account->customer->name,
                        $account->serviceOrder?->number ?? '',
                        $account->description,
                        $account->issue_date->format('d/m/Y'),
                        $installment->due_date->format('d/m/Y'),
                        number_format($installment->amount, 2, ',', '.'),
                        number_format($installment->interest, 2, ',', '.'),
                        number_format($installment->fine, 2, ',', '.'),
                        number_format($installment->discount, 2, ',', '.'),
                        number_format($amountDue, 2, ',', '.'),
                        number_format($installment->received_amount, 2, ',', '.'),
                        number_format($balance, 2, ',', '.'),
                        $installment->status,
                    ]);
                }
            }
            fclose($output);
        }, 'contas-a-receber.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $accounts = $this->filteredAccounts($request);
        $html = view('financial.accounts-receivable.report', [
            'accounts' => $accounts,
            'title' => 'Relatório de Contas a Receber',
        ])->render();

        return Pdf::loadHTML($html)->setPaper('a4', 'landscape')
            ->stream('contas-a-receber.pdf');
    }

    public function print(Request $request)
    {
        $accounts = $this->filteredAccounts($request);
        $format = $request->string('format')->toString() === 'thermal' ? 'thermal' : 'a4';

        return view('financial.accounts-receivable.report-print', compact('accounts', 'format'));
    }

    public function sendEmail(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'subject' => 'nullable|string|max:150',
            'message' => 'nullable|string|max:2000',
            'filters' => 'nullable|array',
        ]);

        $accounts = $this->filteredAccounts($request->merge($data['filters'] ?? []));
        $pdf = Pdf::loadHTML(view('financial.accounts-receivable.report', [
            'accounts' => $accounts,
            'title' => 'Relatório de Contas a Receber',
        ])->render())->output();

        Mail::raw($data['message'] ?: 'Segue anexo o relatório de contas a receber.', function ($mail) use ($data, $pdf) {
            $mail->to($data['email'])
                ->subject($data['subject'] ?: 'Relatório de Contas a Receber')
                ->attachData($pdf, 'contas-a-receber.pdf', ['mime' => 'application/pdf']);
        });

        return back()->with('success', 'Relatório enviado por e-mail.');
    }

    public function create(Request $request)
    {
        $customers = Customer::where('company_id', $request->user()->company_id)
            ->where('active', true)
            ->orderBy('name')
            ->get();

        return view('financial.accounts-receivable.create', compact('customers'));
    }

    public function store(Request $request)
    {
        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'description' => 'required|string|max:255',
            'issue_date' => 'required|date',
            'total' => 'required|numeric|min:0.01',
            'installments_count' => 'required|integer|min:1|max:60',
            'first_due_date' => 'required|date',
            'immediate_payment' => 'nullable|boolean',
            'payment_method' => 'nullable|required_if:immediate_payment,1|in:cash,pix,card',
            'notes' => 'nullable|string',
        ]);

        $account = DB::transaction(function () use ($data, $companyId) {
            $account = AccountReceivable::create([
                'company_id' => $companyId,
                'customer_id' => $data['customer_id'],
                'description' => $data['description'],
                'issue_date' => $data['issue_date'],
                'total' => $data['total'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            $count = (bool) ($data['immediate_payment'] ?? false)
                ? 1
                : (int) $data['installments_count'];

            $this->createInstallments(
                $account,
                $count,
                $data['first_due_date'],
                (float) $data['total'],
                (bool) ($data['immediate_payment'] ?? false),
                $data['payment_method'] ?? null
            );

            $account->refreshStatus();
            return $account;
        });

        return redirect()
            ->route('accounts-receivable.show', $account)
            ->with('success', 'Conta a receber criada com sucesso.');
    }

    public function show(Request $request, AccountReceivable $accounts_receivable)
    {
        if ($accounts_receivable->company_id !== $request->user()->company_id) {
            abort(403);
        }

        $accounts_receivable->load(['customer', 'serviceOrder', 'installments']);

        return view('financial.accounts-receivable.show', [
            'account' => $accounts_receivable,
        ]);
    }

    public function receive(Request $request, ReceivableInstallment $installment)
    {
        $data = $request->validate([
            'received_amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'interest' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'fine' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['required', Rule::in(['cash', 'pix', 'card'])],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $installment, $data) {
            $account = AccountReceivable::query()
                ->whereKey($installment->account_receivable_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($account->company_id !== $request->user()->company_id) {
                abort(403);
            }

            $lockedInstallment = $account->installments()
                ->whereKey($installment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($account->status === 'canceled' || $lockedInstallment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'installment' => 'Esta parcela não está disponível para recebimento.',
                ]);
            }

            $amountCents = (int) round((float) $lockedInstallment->amount * 100);
            $interestCents = (int) round((float) ($data['interest'] ?? $lockedInstallment->interest) * 100);
            $fineCents = (int) round((float) ($data['fine'] ?? $lockedInstallment->fine) * 100);
            $discountCents = (int) round((float) ($data['discount'] ?? $lockedInstallment->discount) * 100);
            $receivedCents = (int) round((float) $lockedInstallment->received_amount * 100);
            $paymentCents = (int) round((float) $data['received_amount'] * 100);

            if ($discountCents > $amountCents) {
                throw ValidationException::withMessages([
                    'discount' => 'O desconto não pode ser maior que o valor da parcela.',
                ]);
            }

            $amountDueCents = max(0, $amountCents + $interestCents + $fineCents - $discountCents);
            $remainingCents = max(0, $amountDueCents - $receivedCents);

            if ($paymentCents === 0 && $remainingCents > 0) {
                throw ValidationException::withMessages([
                    'received_amount' => 'Informe um valor recebido maior que zero.',
                ]);
            }

            if ($paymentCents > $remainingCents) {
                throw ValidationException::withMessages([
                    'received_amount' => 'O valor recebido não pode exceder o saldo da parcela.',
                ]);
            }

            $totalReceivedCents = $receivedCents + $paymentCents;
            $lockedInstallment->update([
                'interest' => $interestCents / 100,
                'fine' => $fineCents / 100,
                'discount' => $discountCents / 100,
                'received_amount' => $totalReceivedCents / 100,
                'status' => $totalReceivedCents >= $amountDueCents ? 'paid' : 'pending',
                'payment_method' => $data['payment_method'],
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? $lockedInstallment->notes,
            ]);

            $account->refreshStatus();
        });

        return back()->with('success', 'Recebimento registrado com sucesso.');
    }

    public function bulkReceive(Request $request)
    {
        $companyId = $request->user()->company_id;
        $data = $request->validate([
            'installment_ids' => ['required', 'array', 'min:1'],
            'installment_ids.*' => ['required', 'integer'],
            'payment_method' => ['required', Rule::in(['cash', 'pix', 'card'])],
            'paid_at' => ['required', 'date'],
        ]);
        $installmentIds = array_values(array_unique(array_map('intval', $data['installment_ids'])));

        DB::transaction(function () use ($request, $companyId, $installmentIds, $data) {
            $selectedInstallments = ReceivableInstallment::query()
                ->whereIn('id', $installmentIds)
                ->get(['id', 'account_receivable_id']);

            if ($selectedInstallments->count() !== count($installmentIds)) {
                throw ValidationException::withMessages([
                    'installment_ids' => 'Uma ou mais parcelas selecionadas não estão disponíveis.',
                ]);
            }

            $accountIds = $selectedInstallments->pluck('account_receivable_id')->unique()->all();
            $accounts = AccountReceivable::query()
                ->where('company_id', $companyId)
                ->whereIn('id', $accountIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($accounts->count() !== count($accountIds)) {
                throw ValidationException::withMessages([
                    'installment_ids' => 'Uma ou mais parcelas selecionadas não estão disponíveis.',
                ]);
            }

            if ($accounts->contains(fn (AccountReceivable $account) => ! in_array($account->status, ['pending', 'partially_paid'], true))) {
                throw ValidationException::withMessages([
                    'installment_ids' => 'Selecione apenas parcelas de contas pendentes ou parcialmente recebidas.',
                ]);
            }

            $installments = ReceivableInstallment::query()
                ->whereIn('id', $installmentIds)
                ->whereIn('account_receivable_id', $accounts->modelKeys())
                ->where('status', 'pending')
                ->orderBy('account_receivable_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($installments->count() !== count($installmentIds)) {
                throw ValidationException::withMessages([
                    'installment_ids' => 'Selecione apenas parcelas que ainda estejam em aberto.',
                ]);
            }

            foreach ($installments as $installment) {
                $amountDueCents = max(
                    0,
                    (int) round((float) $installment->amount * 100)
                        + (int) round((float) $installment->interest * 100)
                        + (int) round((float) $installment->fine * 100)
                        - (int) round((float) $installment->discount * 100),
                );
                $receivedCents = (int) round((float) $installment->received_amount * 100);

                $installment->update([
                    'received_amount' => max($amountDueCents, $receivedCents) / 100,
                    'status' => 'paid',
                    'payment_method' => $data['payment_method'],
                    'paid_at' => $data['paid_at'],
                ]);
            }

            $accounts->each(fn (AccountReceivable $account) => $account->refreshStatus());
        });

        $count = count($installmentIds);
        $message = $count === 1
            ? '1 parcela recebida com sucesso.'
            : $count . ' parcelas recebidas com sucesso.';

        return redirect()
            ->route('accounts-receivable.index')
            ->with('success', $message);
    }

    public function cancel(Request $request, AccountReceivable $accounts_receivable)
    {
        if ($accounts_receivable->company_id !== $request->user()->company_id) {
            abort(403);
        }

        if ($accounts_receivable->status === 'paid') {
            return back()->withErrors(['account' => 'Não é possível cancelar uma conta já recebida.']);
        }

        DB::transaction(function () use ($accounts_receivable) {
            $accounts_receivable->update(['status' => 'canceled']);
            $accounts_receivable->installments()->update([
                'status' => 'canceled',
                'received_amount' => 0,
                'paid_at' => null,
            ]);
        });

        return back()->with('success', 'Conta a receber cancelada.');
    }

    public function createInstallments(
        AccountReceivable $account,
        int $count,
        string $firstDueDate,
        float $total,
        bool $immediate = false,
        ?string $paymentMethod = null
    ): void {
        $firstDue = \Carbon\Carbon::parse($firstDueDate);
        $centavos = (int) round($total * 100);
        $base = intdiv($centavos, $count);
        $resto = $centavos % $count;

        for ($number = 1; $number <= $count; $number++) {
            $amountCentavos = $base + ($number <= $resto ? 1 : 0);
            $dueDate = $number === 1
                ? $firstDue->copy()
                : $firstDue->copy()->addMonthsNoOverflow($number - 1);

            $account->installments()->create([
                'number' => $number,
                'due_date' => $dueDate->toDateString(),
                'amount' => $amountCentavos / 100,
                'received_amount' => $immediate ? $amountCentavos / 100 : 0,
                'status' => $immediate ? 'paid' : 'pending',
                'payment_method' => $immediate ? $paymentMethod : null,
                'paid_at' => $immediate ? now() : null,
            ]);
        }
    }
}
