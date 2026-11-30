<?php

namespace App\Http\Controllers;

use App\Models\AccountPayable;
use App\Models\PayableInstallment;
use App\Models\Supplier;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountPayableController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $selectedStatuses = $filters['status'] ?? ['pending', 'partially_paid'];

        $accounts = $this->accountQuery($request, $filters)
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->withQueryString();

        $suppliers = Supplier::query()
            ->where('company_id', $request->user()->company_id)
            ->where('active', true)
            ->orderBy('name')
            ->get();

        return view('financial.accounts-payable.index', compact('accounts', 'suppliers', 'selectedStatuses'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $accounts = $this->filteredAccounts($request);

        return response()->streamDownload(function () use ($accounts) {
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($output, [
                'Conta',
                'Fornecedor',
                'Descrição',
                'Documento',
                'Categoria',
                'Emissão',
                'Parcela',
                'Vencimento',
                'Valor',
                'Pago',
                'Saldo',
                'Status',
                'Data do pagamento',
                'Forma de pagamento',
            ]);

            foreach ($accounts as $account) {
                foreach ($account->installments as $installment) {
                    $amountDue = max(0, (float) $installment->amount - (float) $installment->discount + (float) $installment->interest_fine);
                    $balance = max(0, $amountDue - (float) $installment->paid_amount);

                    fputcsv($output, [
                        $account->id,
                        $account->supplier?->name ?? 'Despesa sem fornecedor',
                        $account->description,
                        $account->document_number,
                        $account->categoryLabel(),
                        $account->issue_date->format('d/m/Y'),
                        $installment->number,
                        $installment->due_date->format('d/m/Y'),
                        number_format($amountDue, 2, ',', '.'),
                        number_format($installment->paid_amount, 2, ',', '.'),
                        number_format($balance, 2, ',', '.'),
                        $installment->status,
                        $installment->paid_at?->format('d/m/Y H:i'),
                        $installment->payment_method,
                    ]);
                }
            }

            fclose($output);
        }, 'contas-a-pagar.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request)
    {
        $accounts = $this->filteredAccounts($request);
        $html = view('financial.accounts-payable.report', [
            'accounts' => $accounts,
            'title' => 'Relatório de Contas a Pagar',
        ])->render();

        return Pdf::loadHTML($html)->setPaper('a4', 'landscape')
            ->stream('contas-a-pagar.pdf');
    }

    public function print(Request $request)
    {
        $accounts = $this->filteredAccounts($request);
        $format = $request->input('format') === 'thermal' ? 'thermal' : 'a4';

        return view('financial.accounts-payable.report-print', compact('accounts', 'format'));
    }

    private function filteredAccounts(Request $request)
    {
        $filters = $this->validatedFilters($request);

        return $this->accountQuery($request, $filters)->get();
    }

    private function validatedFilters(Request $request): array
    {
        $statusFilter = $request->input('status');
        if (is_string($statusFilter)) {
            $statusFilter = [$statusFilter];
        }
        if (is_array($statusFilter) && in_array('all', $statusFilter, true)) {
            $statusFilter = ['pending', 'partially_paid', 'paid', 'canceled'];
        }
        if ($statusFilter !== null) {
            $request->merge(['status' => $statusFilter]);
        }

        return $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
            'status' => ['nullable', 'array'],
            'status.*' => ['required', Rule::in(['pending', 'partially_paid', 'paid', 'canceled'])],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('company_id', $request->user()->company_id),
            ],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function accountQuery(Request $request, array $filters): Builder
    {
        $selectedStatuses = $filters['status'] ?? ['pending', 'partially_paid'];
        $query = AccountPayable::query()
            ->where('company_id', $request->user()->company_id)
            ->with(['supplier', 'installments'])
            ->whereIn('status', $selectedStatuses);

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $query) use ($search) {
                $query->where('description', 'like', '%'.$search.'%')
                    ->orWhere('document_number', 'like', '%'.$search.'%')
                    ->orWhereHas('supplier', fn (Builder $supplierQuery) => $supplierQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('name_fantasy', 'like', '%'.$search.'%'));
            });
        }

        if (! empty($filters['from']) || ! empty($filters['to'])) {
            $query->whereHas('installments', function (Builder $installments) use ($filters) {
                if (! empty($filters['from'])) {
                    $installments->whereDate('due_date', '>=', $filters['from']);
                }

                if (! empty($filters['to'])) {
                    $installments->whereDate('due_date', '<=', $filters['to']);
                }
            });
        }

        return $query
            ->orderByRaw(
                "COALESCE(
                    (SELECT MIN(due_date) FROM payable_installments
                     WHERE payable_installments.account_payable_id = accounts_payable.id
                       AND payable_installments.status = 'pending'),
                    (SELECT MIN(due_date) FROM payable_installments
                     WHERE payable_installments.account_payable_id = accounts_payable.id),
                    accounts_payable.issue_date
                ) ASC"
            )
            ->orderBy('accounts_payable.id');
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::query()
            ->where('company_id', $request->user()->company_id)
            ->where('active', true)
            ->orderBy('name')
            ->get();

        return view('financial.accounts-payable.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $companyId = $request->user()->company_id;
        $data = $request->validate([
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('company_id', $companyId),
            ],
            'category' => ['required', 'string', 'max:50'],
            'document_number' => ['nullable', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:255'],
            'issue_date' => ['required', 'date'],
            'total' => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:60'],
            'first_due_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $account = DB::transaction(function () use ($data, $companyId, $request) {
            $account = AccountPayable::create([
                'company_id' => $companyId,
                'supplier_id' => $data['supplier_id'] ?? null,
                'created_by' => $request->user()->id,
                'category' => $data['category'],
                'document_number' => $data['document_number'] ?? null,
                'description' => $data['description'],
                'issue_date' => $data['issue_date'],
                'total' => $data['total'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            $this->createInstallments(
                $account,
                (int) $data['installments_count'],
                $data['first_due_date'],
                (float) $data['total'],
            );

            return $account;
        });

        return redirect()
            ->route('accounts-payable.show', $account)
            ->with('success', 'Conta a pagar criada com sucesso.');
    }

    public function show(Request $request, AccountPayable $accountPayable)
    {
        $this->authorizeCompany($request, $accountPayable);
        $accountPayable->load(['supplier', 'createdBy', 'installments.paidBy']);

        return view('financial.accounts-payable.show', [
            'account' => $accountPayable,
        ]);
    }

    public function pay(Request $request, PayableInstallment $installment)
    {
        $data = $request->validate([
            'paid_amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'interest_fine' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'payment_method' => ['required', Rule::in(['cash', 'pix', 'boleto', 'card', 'transfer'])],
            'barcode' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $installment, $data) {
            $account = AccountPayable::query()
                ->whereKey($installment->account_payable_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeCompany($request, $account);

            $lockedInstallment = $account->installments()
                ->whereKey($installment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($account->status === 'canceled' || $lockedInstallment->status !== 'pending') {
                throw ValidationException::withMessages([
                    'installment' => 'Esta parcela não está disponível para pagamento.',
                ]);
            }

            $discount = (float) ($data['discount'] ?? $lockedInstallment->discount);
            $interestFine = (float) ($data['interest_fine'] ?? $lockedInstallment->interest_fine);
            $amount = (float) $lockedInstallment->amount;

            if ($discount > $amount) {
                throw ValidationException::withMessages([
                    'discount' => 'O desconto não pode ser maior que o valor da parcela.',
                ]);
            }

            $amountDue = $amount - $discount + $interestFine;
            $remaining = $amountDue - (float) $lockedInstallment->paid_amount;

            if ((float) $data['paid_amount'] > $remaining) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'O valor pago não pode exceder o saldo da parcela.',
                ]);
            }

            $paidAmount = round((float) $lockedInstallment->paid_amount + (float) $data['paid_amount'], 2);
            $isPaid = $paidAmount >= $amountDue;

            $lockedInstallment->update([
                'discount' => $discount,
                'interest_fine' => $interestFine,
                'paid_amount' => $paidAmount,
                'status' => $isPaid ? 'paid' : 'pending',
                'payment_method' => $data['payment_method'],
                'barcode' => $data['barcode'] ?? $lockedInstallment->barcode,
                'paid_at' => $isPaid ? ($data['paid_at'] ?? now()) : null,
                'paid_by' => $request->user()->id,
                'notes' => $data['notes'] ?? $lockedInstallment->notes,
            ]);

            $account->refreshStatus();
        });

        return back()->with('success', 'Pagamento registrado com sucesso.');
    }

    public function bulkPay(Request $request)
    {
        $companyId = $request->user()->company_id;
        $data = $request->validate([
            'installment_ids' => ['required', 'array', 'min:1'],
            'installment_ids.*' => [
                'required',
                'integer',
            ],
            'payment_method' => ['required', Rule::in(['cash', 'pix', 'boleto', 'card', 'transfer'])],
            'paid_at' => ['required', 'date'],
        ]);
        $installmentIds = array_values(array_unique(array_map('intval', $data['installment_ids'])));

        DB::transaction(function () use ($request, $companyId, $installmentIds, $data) {
            $selectedInstallments = PayableInstallment::query()
                ->whereIn('id', $installmentIds)
                ->get(['id', 'account_payable_id']);

            if ($selectedInstallments->count() !== count($installmentIds)) {
                throw ValidationException::withMessages([
                    'installment_ids' => 'Uma ou mais parcelas selecionadas não estão disponíveis.',
                ]);
            }

            $accountIds = $selectedInstallments->pluck('account_payable_id')->unique()->all();
            $accounts = AccountPayable::query()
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

            if ($accounts->contains(fn (AccountPayable $account) => ! in_array($account->status, ['pending', 'partially_paid'], true))) {
                throw ValidationException::withMessages([
                    'installment_ids' => 'Selecione apenas parcelas de contas pendentes ou parcialmente pagas.',
                ]);
            }

            $installments = PayableInstallment::query()
                ->whereIn('id', $installmentIds)
                ->whereIn('account_payable_id', $accounts->modelKeys())
                ->where('status', 'pending')
                ->orderBy('account_payable_id')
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
                    (int) round(((float) $installment->amount - (float) $installment->discount + (float) $installment->interest_fine) * 100),
                );
                $alreadyPaidCents = (int) round((float) $installment->paid_amount * 100);

                $installment->update([
                    'paid_amount' => max($amountDueCents, $alreadyPaidCents) / 100,
                    'status' => 'paid',
                    'payment_method' => $data['payment_method'],
                    'paid_at' => $data['paid_at'],
                    'paid_by' => $request->user()->id,
                ]);
            }

            $accounts->each(fn (AccountPayable $account) => $account->refreshStatus());
        });

        $count = count($installmentIds);
        $message = $count === 1
            ? '1 parcela baixada com sucesso.'
            : $count.' parcelas baixadas com sucesso.';

        return redirect()
            ->route('accounts-payable.index')
            ->with('success', $message);
    }

    public function cancelPayment(Request $request, PayableInstallment $installment)
    {
        DB::transaction(function () use ($request, $installment) {
            $account = AccountPayable::query()
                ->whereKey($installment->account_payable_id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeCompany($request, $account);

            $lockedInstallment = $account->installments()
                ->whereKey($installment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($account->status === 'canceled' || $lockedInstallment->status !== 'paid') {
                throw ValidationException::withMessages([
                    'installment' => 'Somente pagamentos de parcelas quitadas podem ser cancelados.',
                ]);
            }

            $lockedInstallment->update([
                'paid_amount' => 0,
                'status' => 'pending',
                'payment_method' => null,
                'paid_at' => null,
                'paid_by' => null,
            ]);

            $account->refreshStatus();
        });

        return back()->with('success', 'Pagamento cancelado. A parcela voltou para contas a pagar.');
    }

    public function cancel(Request $request, AccountPayable $accountPayable)
    {
        DB::transaction(function () use ($request, $accountPayable) {
            $account = AccountPayable::query()
                ->whereKey($accountPayable->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizeCompany($request, $account);

            if ($account->status === 'paid' || $account->installments()->where('paid_amount', '>', 0)->exists()) {
                throw ValidationException::withMessages([
                    'account' => 'Não é possível cancelar uma conta que possui pagamentos registrados.',
                ]);
            }

            $account->update(['status' => 'canceled']);
            $account->installments()->update(['status' => 'canceled']);
        });

        return back()->with('success', 'Conta a pagar cancelada.');
    }

    private function createInstallments(AccountPayable $account, int $count, string $firstDueDate, float $total): void
    {
        $firstDue = Carbon::parse($firstDueDate);
        $totalCents = (int) round($total * 100);
        $baseCents = intdiv($totalCents, $count);
        $remainingCents = $totalCents % $count;

        for ($number = 1; $number <= $count; $number++) {
            $installmentCents = $baseCents + ($number <= $remainingCents ? 1 : 0);

            $account->installments()->create([
                'number' => $number,
                'due_date' => $number === 1
                    ? $firstDue->toDateString()
                    : $firstDue->copy()->addMonthsNoOverflow($number - 1)->toDateString(),
                'amount' => $installmentCents / 100,
                'status' => 'pending',
            ]);
        }
    }

    private function authorizeCompany(Request $request, AccountPayable $account): void
    {
        abort_unless((int) $account->company_id === (int) $request->user()->company_id, 403);
    }
}
