<?php

namespace App\Http\Controllers;

use App\Models\AccountPayable;
use App\Models\PayableInstallment;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountPayableController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
            'status' => ['nullable', Rule::in(['pending', 'partially_paid', 'paid', 'canceled'])],
            'supplier_id' => [
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('company_id', $request->user()->company_id),
            ],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $query = AccountPayable::query()
            ->where('company_id', $request->user()->company_id)
            ->with(['supplier', 'installments']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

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

        $accounts = $query
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->withQueryString();

        $suppliers = Supplier::query()
            ->where('company_id', $request->user()->company_id)
            ->where('active', true)
            ->orderBy('name')
            ->get();

        return view('financial.accounts-payable.index', compact('accounts', 'suppliers'));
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
