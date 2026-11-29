<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Rules\ValidCpfCnpj;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 10);

        $query = Supplier::query()
            ->where('company_id', $request->user()->company_id)
            ->with('address');

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('name_fantasy', 'like', '%'.$search.'%')
                    ->orWhere('cpf_cnpj', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        if (in_array($request->input('status'), ['0', '1'], true)) {
            $query->where('active', $request->input('status'));
        }

        $suppliers = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return view('suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('suppliers.create', ['supplier' => null]);
    }

    public function store(Request $request)
    {
        $companyId = $request->user()->company_id;
        $data = $this->validatedData($request, $companyId);

        $supplier = DB::transaction(function () use ($data, $companyId) {
            $supplier = Supplier::create([
                ...Arr::except($data, 'address'),
                'company_id' => $companyId,
                'active' => true,
            ]);

            if (isset($data['address'])) {
                $this->syncAddress($supplier, $data['address']);
            }

            return $supplier;
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Fornecedor cadastrado com sucesso.');
    }

    public function show(Request $request, Supplier $supplier)
    {
        $this->authorizeCompany($request, $supplier);
        $supplier->load('address');

        return view('suppliers.show', compact('supplier'));
    }

    public function edit(Request $request, Supplier $supplier)
    {
        $this->authorizeCompany($request, $supplier);
        $supplier->load('address');

        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $this->authorizeCompany($request, $supplier);

        $data = $this->validatedData($request, $request->user()->company_id, $supplier);

        DB::transaction(function () use ($data, $supplier) {
            $supplier->update(Arr::except($data, 'address'));

            if (array_key_exists('address', $data)) {
                $this->syncAddress($supplier, $data['address']);
            }
        });

        return redirect()
            ->route('suppliers.index')
            ->with('success', 'Fornecedor atualizado com sucesso.');
    }

    public function toggleActive(Request $request, Supplier $supplier)
    {
        $this->authorizeCompany($request, $supplier);
        $supplier->update(['active' => ! $supplier->active]);

        return back()->with('success', 'Status do fornecedor atualizado.');
    }

    private function validatedData(Request $request, int $companyId, ?Supplier $supplier = null): array
    {
        $document = $request->input('cpf_cnpj');

        if (is_string($document)) {
            $document = $this->normalizeDocument($document);
            $request->merge(['cpf_cnpj' => $document]);
        }

        $documentRules = [
            'nullable',
            'string',
            'max:20',
            Rule::unique('suppliers', 'cpf_cnpj')
                ->where('company_id', $companyId)
                ->ignore($supplier?->id),
        ];

        if (! $supplier || $document !== $this->normalizeDocument($supplier->cpf_cnpj)) {
            $documentRules[] = new ValidCpfCnpj;
        }

        return $request->validate([
            'name' => 'required|string|max:255',
            'name_fantasy' => 'nullable|string|max:255',
            'cpf_cnpj' => $documentRules,
            'email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('suppliers', 'email')
                    ->where('company_id', $companyId)
                    ->ignore($supplier?->id),
            ],
            'phone' => 'nullable|string|max:30',
            'website' => 'nullable|string|max:255',
            'address.street' => 'nullable|string|max:255',
            'address.number' => 'nullable|string|max:20',
            'address.complement' => 'nullable|string|max:255',
            'address.district' => 'nullable|string|max:255',
            'address.city' => 'nullable|string|max:255',
            'address.state' => 'nullable|string|max:50',
            'address.country' => 'nullable|string|max:100',
            'address.zip_code' => 'nullable|string|max:20',
        ]);
    }

    private function normalizeDocument(?string $document): ?string
    {
        if ($document === null) {
            return null;
        }

        return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $document));
    }

    private function syncAddress(Supplier $supplier, array $address): void
    {
        if (collect($address)->every(fn ($value) => blank($value))) {
            $supplier->address()->delete();

            return;
        }

        $supplier->address()->updateOrCreate([], $address);
    }

    private function authorizeCompany(Request $request, Supplier $supplier): void
    {
        abort_unless((int) $supplier->company_id === (int) $request->user()->company_id, 404);
    }
}
