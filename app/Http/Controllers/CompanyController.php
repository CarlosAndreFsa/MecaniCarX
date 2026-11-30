<?php

namespace App\Http\Controllers;

use App\Mail\CompanyAdminCredentials;
use App\Mail\CompanyBlockedNotification;
use App\Models\Company;
use App\Rules\ValidCpfCnpj;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller
{
    public function show(Request $request)
    {
        $company = $request->user()->company()->with('address')->firstOrFail();

        return view('company.show', compact('company'));
    }

    public function edit(Request $request)
    {
        $this->authorizeCompanyAdmin($request);
        $company = $request->user()->company()->with('address')->firstOrFail();

        return view('company.edit', [
            'company' => $company,
            'isSuperAdmin' => false,
        ]);
    }

    public function update(Request $request)
    {
        $this->authorizeCompanyAdmin($request);
        $company = $request->user()->company()->firstOrFail();
        $data = $this->validatedCompanyData($request, $company);

        DB::transaction(function () use ($company, $data) {
            $company->update(Arr::except($data, 'address'));
            $this->syncAddress($company, $data['address'] ?? null);
        });

        return redirect()
            ->route('company.show')
            ->with('success', 'Dados da empresa atualizados com sucesso.');
    }

    public function index(Request $request)
    {
        $this->authorizeSuperAdmin($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['0', '1', 'active', 'blocked'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 10);

        $query = Company::query()
            ->with(['address'])
            ->withCount('users')
            ->orderBy('name');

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

        if (in_array($filters['status'] ?? null, ['1', 'active'], true)) {
            $query->where('active', true);
        } elseif (in_array($filters['status'] ?? null, ['0', 'blocked'], true)) {
            $query->where('active', false);
        }

        $companies = $query->paginate($perPage)->withQueryString();

        return view('companies.index', compact('companies'));
    }

    public function create(Request $request)
    {
        $this->authorizeSuperAdmin($request);

        return view('companies.create', ['company' => new Company]);
    }

    public function store(Request $request)
    {
        $this->authorizeSuperAdmin($request);
        $data = $this->validatedCompanyData($request, null, true);
        $adminData = $request->validate([
            'admin.name' => ['required', 'string', 'max:255'],
            'admin.email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);
        $temporaryPassword = Str::random(16);

        [$company, $admin] = DB::transaction(function () use ($data, $adminData, $temporaryPassword) {
            $company = Company::create([
                ...Arr::except($data, 'address'),
                'active' => true,
            ]);
            $this->syncAddress($company, $data['address'] ?? null);

            $admin = $company->users()->create([
                'name' => $adminData['admin']['name'],
                'email' => $adminData['admin']['email'],
                'role' => 'admin',
                'password' => Hash::make($temporaryPassword),
                'active' => true,
                'password_must_be_changed' => true,
            ]);

            return [$company, $admin];
        });

        $accessUrl = URL::temporarySignedRoute(
            'password.temporary-access',
            now()->addDay(),
            ['user' => $admin->id],
        );
        Mail::to($admin->email)->send(new CompanyAdminCredentials(
            $admin->name,
            $admin->email,
            $temporaryPassword,
            $accessUrl,
        ));

        return redirect()
            ->route('companies.index')
            ->with('success', 'Empresa e primeiro administrador cadastrados.')
            ->with('temporary_email', $admin->email)
            ->with('temporary_password', $temporaryPassword);
    }

    public function showAny(Request $request, Company $company)
    {
        $this->authorizeSuperAdmin($request);
        $company->load('address')->loadCount('users');

        return view('companies.show', compact('company'));
    }

    public function editAny(Request $request, Company $company)
    {
        $this->authorizeSuperAdmin($request);
        $company->load('address');

        return view('company.edit', [
            'company' => $company,
            'isSuperAdmin' => true,
        ]);
    }

    public function updateAny(Request $request, Company $company)
    {
        $this->authorizeSuperAdmin($request);
        $data = $this->validatedCompanyData($request, $company, true);

        DB::transaction(function () use ($company, $data) {
            $company->update(Arr::except($data, 'address'));
            $this->syncAddress($company, $data['address'] ?? null);
        });

        return redirect()
            ->route('companies.show', $company)
            ->with('success', 'Empresa atualizada com sucesso.');
    }

    public function blockForm(Request $request, Company $company)
    {
        $this->authorizeSuperAdmin($request);

        abort_unless($company->active, 409, 'Esta empresa já está bloqueada.');

        return view('companies.block', compact('company'));
    }

    public function block(Request $request, Company $company)
    {
        $this->authorizeSuperAdmin($request);

        abort_unless($company->active, 409, 'Esta empresa já está bloqueada.');

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);
        $admins = $company->users()
            ->where('role', 'admin')
            ->orderBy('id')
            ->get();

        if ($admins->isEmpty()) {
            throw ValidationException::withMessages([
                'reason' => 'Não foi possível bloquear: esta empresa não possui administrador cadastrado para notificação.',
            ]);
        }

        foreach ($admins as $admin) {
            Mail::to($admin->email)->send(new CompanyBlockedNotification(
                $admin->name,
                $company->name,
                $data['reason'],
            ));
        }

        DB::transaction(function () use ($company, $data) {
            $company->update([
                'active' => false,
                'blocked_reason' => $data['reason'],
            ]);
        });

        return redirect()
            ->route('companies.show', $company)
            ->with('success', 'Empresa bloqueada e administradores notificados por e-mail.');
    }

    public function activate(Request $request, Company $company)
    {
        $this->authorizeSuperAdmin($request);

        if ($company->active) {
            return back()->with('success', 'Esta empresa já está ativa.');
        }

        $company->update(['active' => true]);

        return back()->with('success', 'Acesso da empresa reativado.');
    }

    private function validatedCompanyData(
        Request $request,
        ?Company $company,
        bool $canEditCnpj = false,
    ): array {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'name_fantasy' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('companies', 'email')->ignore($company?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'string', 'max:255'],
            'address.street' => ['nullable', 'string', 'max:255'],
            'address.number' => ['nullable', 'string', 'max:20'],
            'address.district' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:255'],
            'address.state' => ['nullable', 'string', 'max:50'],
            'address.zip_code' => ['nullable', 'string', 'max:20'],
            'address.complement' => ['nullable', 'string', 'max:255'],
            'address.country' => ['nullable', 'string', 'max:100'],
        ];

        if ($canEditCnpj) {
            $document = $request->input('cpf_cnpj');
            if (is_string($document)) {
                $document = $this->normalizeDocument($document);
                $request->merge(['cpf_cnpj' => $document === '' ? null : $document]);
            }

            $documentRules = [
                'nullable',
                'string',
                'max:20',
                Rule::unique('companies', 'cpf_cnpj')->ignore($company?->id),
            ];
            if ($document && (! $company || $document !== $this->normalizeDocument($company->cpf_cnpj))) {
                $documentRules[] = new ValidCpfCnpj;
            }
            $rules['cpf_cnpj'] = $documentRules;
        }

        return $request->validate($rules);
    }

    private function syncAddress(Company $company, ?array $address): void
    {
        if ($address !== null) {
            $company->address()->updateOrCreate([], $address);
        }
    }

    private function normalizeDocument(?string $document): string
    {
        return strtoupper(preg_replace('/[^a-z\d]/i', '', $document ?? '') ?? '');
    }

    private function authorizeCompanyAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403, 'Somente o administrador da empresa pode alterar seus dados.');
    }

    private function authorizeSuperAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'super-admin', 403, 'Acesso restrito ao super-administrador.');
    }
}
