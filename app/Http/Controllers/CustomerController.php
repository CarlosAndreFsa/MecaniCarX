<?php

namespace App\Http\Controllers;

use App\Mail\ClientAccessCredentials;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\User;
use App\Rules\ValidCpfCnpj;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode acessar cadastros de clientes.');
        }

        $filters = $request->validate([
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50, 100])],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 10);

        $query = Customer::query()
            ->where('company_id', $request->user()->company_id)
            ->with('address');

        // Filtro de Busca (Nome, Email, Telefone ou Documento)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('name_fantasy', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('cpf_cnpj', 'like', "%{$search}%");
            });
        }

        // Filtro de Status (Ativo / Inativo)
        if ($request->status === '0' || $request->status === '1') {
            $query->where('active', $request->status);
        }

        $customers = $query->latest()->paginate($perPage)->withQueryString();

        return view('customer.index', compact('customers'));
    }

    public function show(Request $request, Customer $customer)
    {
        abort_unless(
            (int) $customer->company_id === (int) $request->user()->company_id,
            404
        );

        if ($request->user()->role === 'client') {
            abort_unless(
                (int) $customer->id === (int) $request->user()->customer_id,
                404
            );
        }

        $customer->load('address');
        $companyId = $request->user()->company_id;
        $brands = Brand::orderBy('name')->get();
        $clientPreviewAvailable = app()->environment('local')
            && $request->user()->role === 'admin'
            && User::query()
                ->where('company_id', $companyId)
                ->where('customer_id', $customer->id)
                ->where('role', 'client')
                ->where('active', true)
                ->exists();
        $vehicles = $customer->vehicles()
            ->where('company_id', $companyId)
            ->with('brand')
            ->latest()
            ->paginate(10, ['*'], 'vehicles_page')
            ->appends(array_merge($request->except('vehicles_page'), ['tab' => 'vehicles']));
        $serviceOrders = $customer->serviceOrders()
            ->where('company_id', $companyId)
            ->with('vehicle.brand')
            ->latest()
            ->paginate(10, ['*'], 'orders_page')
            ->appends(array_merge($request->except('orders_page'), ['tab' => 'service-orders']));
        $activeTab = $request->query('tab') === 'service-orders' ? 'service-orders' : 'vehicles';
        $serviceOrderVehicleId = $this->singleVehicleIdForCustomer($customer, $companyId);

        return view('customer.show', compact(
            'customer',
            'brands',
            'vehicles',
            'serviceOrders',
            'activeTab',
            'serviceOrderVehicleId',
            'clientPreviewAvailable',
        ));
    }

    public function create()
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode cadastrar clientes.');
        }

        $brands = Brand::orderBy('name')->get();

        return view('customer.create', ['customer' => null, 'brands' => $brands]);
    }

    public function store(Request $request)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode cadastrar clientes.');
        }

        $vehiclesInput = $request->input('vehicles');
        if (is_array($vehiclesInput)) {
            foreach ($vehiclesInput as &$vehicleInput) {
                if (isset($vehicleInput['plate']) && is_string($vehicleInput['plate'])) {
                    $vehicleInput['plate'] = strtoupper(trim($vehicleInput['plate']));
                }
            }
            unset($vehicleInput);
            $request->merge(['vehicles' => $vehiclesInput]);
        }

        $document = $request->input('cpf_cnpj');
        if (is_string($document)) {
            $document = $this->normalizeDocument($document);
            $request->merge(['cpf_cnpj' => $document]);
        }

        $documentRules = [
            'nullable',
            'string',
            'max:20',
            Rule::unique('customers', 'cpf_cnpj'),
        ];
        if ($document !== null) {
            $documentRules[] = new ValidCpfCnpj;
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_fantasy' => 'nullable|string|max:255',
            'cpf_cnpj' => $documentRules,
            'email' => ['nullable', 'email', Rule::unique('customers', 'email')],
            'phone' => 'nullable|string|max:30',
            'website' => 'nullable|string|max:255',

            'address.street' => 'nullable|string|max:255',
            'address.number' => 'nullable|string|max:20',
            'address.district' => 'nullable|string|max:255',
            'address.city' => 'nullable|string|max:255',
            'address.state' => 'nullable|string|max:50',
            'address.country' => 'nullable|string|max:100',
            'address.zip_code' => 'nullable|string|max:20',
            'address.complement' => 'nullable|string|max:255',
            'create_user' => 'nullable|boolean',
            'return_to_service_order' => 'nullable|boolean',
            'vehicles' => 'nullable|array',
            'vehicles.*' => 'array:brand_id,model,plate,year,color',
            'vehicles.*.brand_id' => ['required', Rule::exists('brands', 'id')],
            'vehicles.*.model' => 'required|string|max:255',
            'vehicles.*.plate' => [
                'required',
                'string',
                'max:20',
                'distinct',
                Rule::unique('vehicles', 'plate')->where('company_id', $request->user()->company_id),
            ],
            'vehicles.*.year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'vehicles.*.color' => 'required|string|max:50',
        ], $this->customerValidationMessages() + $this->customerVehicleValidationMessages());
        $data['name_fantasy'] ??= '';
        $vehicles = $data['vehicles'] ?? [];
        $address = $data['address'] ?? null;
        unset($data['vehicles'], $data['address'], $data['create_user'], $data['return_to_service_order']);

        if ($request->boolean('create_user')) {
            $request->validate([
                'email' => 'required|email|unique:users,email',
            ], $this->customerValidationMessages());
        }

        $company_id = $request->user()->company_id;

        $customer = DB::transaction(function () use ($data, $address, $vehicles, $company_id) {
            $customer = Customer::create([
                ...$data,
                'company_id' => $company_id,
                'active' => true,
            ]);

            if ($address !== null) {
                $this->syncAddress($customer, $address);
            }

            foreach ($vehicles as $vehicleData) {
                $customer->vehicles()->create([
                    'brand_id' => $vehicleData['brand_id'],
                    'model' => $vehicleData['model'],
                    'plate' => $vehicleData['plate'],
                    'year' => $vehicleData['year'] ?? null,
                    'color' => $vehicleData['color'] ?? null,
                    'company_id' => $company_id,
                ]);
            }

            return $customer;
        });

        $successMessage = match (count($vehicles)) {
            1 => 'Cliente e veículo cadastrados com sucesso!',
            default => $vehicles ? 'Cliente e veículos cadastrados com sucesso!' : 'Cliente cadastrado com sucesso!',
        };
        $redirect = redirect()
            ->route(
                $request->boolean('return_to_service_order') ? 'service-orders.create' : 'customer.show',
                $request->boolean('return_to_service_order') ? ['customer_id' => $customer->id] : $customer
            )
            ->with('success', $successMessage);

        if ($request->boolean('create_user')) {
            $temporaryPassword = Str::random(12);

            $clientUser = User::create([
                'name' => $customer->name,
                'email' => $customer->email,
                'password' => Hash::make($temporaryPassword),
                'company_id' => $company_id,
                'customer_id' => $customer->id,
                'role' => 'client',
                'active' => true,
                'password_must_be_changed' => true,
            ]);

            $accessUrl = URL::temporarySignedRoute(
                'password.temporary-access',
                now()->addDay(),
                ['user' => $clientUser->id]
            );

            Mail::to($customer->email)->send(
                new ClientAccessCredentials(
                    $customer,
                    $temporaryPassword,
                    $accessUrl
                )
            );

            return $redirect
                ->with('success', $vehicles
                    ? (count($vehicles) === 1
                        ? 'Cliente, veículo e usuário de acesso cadastrados com sucesso!'
                        : 'Cliente, veículos e usuário de acesso cadastrados com sucesso!')
                    : 'Cliente cadastrado e usuário de acesso criado!')
                ->with('temporary_email', $customer->email)
                ->with('temporary_password', $temporaryPassword);
        }

        return $redirect;
    }

    public function edit(Request $request, Customer $customer)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode editar clientes.');
        }

        abort_unless(
            (int) $customer->company_id === (int) $request->user()->company_id,
            404
        );

        $companyId = $request->user()->company_id;
        $brands = Brand::orderBy('name')->get();
        $vehicles = $customer->vehicles()
            ->where('company_id', $companyId)
            ->with('brand')
            ->latest()
            ->paginate(10, ['*'], 'vehicles_page')
            ->appends(array_merge($request->except('vehicles_page'), ['tab' => 'vehicles']));
        $serviceOrders = $customer->serviceOrders()
            ->where('company_id', $companyId)
            ->with('vehicle.brand')
            ->latest()
            ->paginate(10, ['*'], 'orders_page')
            ->appends(array_merge($request->except('orders_page'), ['tab' => 'service-orders']));
        $activeTab = $request->query('tab') === 'service-orders' ? 'service-orders' : 'vehicles';
        $serviceOrderVehicleId = $this->singleVehicleIdForCustomer($customer, $companyId);

        return view('customer.edit', compact('customer', 'brands', 'vehicles', 'serviceOrders', 'activeTab', 'serviceOrderVehicleId'));
    }

    public function update(Request $request, Customer $customer)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode editar clientes.');
        }

        abort_unless(
            (int) $customer->company_id === (int) $request->user()->company_id,
            404
        );

        $document = $request->input('cpf_cnpj');
        if (is_string($document)) {
            $document = $this->normalizeDocument($document);
            $request->merge(['cpf_cnpj' => $document]);
        }

        $documentRules = [
            'nullable',
            'string',
            'max:20',
            Rule::unique('customers', 'cpf_cnpj')->ignore($customer->id),
        ];
        if ($document !== $this->normalizeDocument($customer->cpf_cnpj)) {
            $documentRules[] = new ValidCpfCnpj;
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'name_fantasy' => 'nullable|string|max:255',
            'cpf_cnpj' => $documentRules,
            'email' => [
                'nullable',
                'email',
                Rule::unique('customers', 'email')->ignore($customer->id),
            ],
            'phone' => 'nullable|string|max:30',
            'website' => 'nullable|string|max:255',

            'address.street' => 'nullable|string|max:255',
            'address.number' => 'nullable|string|max:20',
            'address.district' => 'nullable|string|max:255',
            'address.city' => 'nullable|string|max:255',
            'address.state' => 'nullable|string|max:50',
            'address.zip_code' => 'nullable|string|max:20',
            'address.country' => 'nullable|string|max:100',
            'address.complement' => 'nullable|string|max:255',
        ], $this->customerValidationMessages());
        if (array_key_exists('name_fantasy', $data)) {
            $data['name_fantasy'] ??= '';
        }

        $customer->update($data);
        // Atualiza ou cria endereço (se algum campo foi enviado)
        if (isset($data['address'])) {
            $this->syncAddress($customer, $data['address']);
        }

        return redirect()
            ->route('customer.index')
            ->with('success', 'Cliente atualizado com sucesso!');

    }

    public function delete() {}

    private function customerValidationMessages(): array
    {
        return [
            'name.required' => 'Informe o nome ou a razão social do cliente.',
            'name.string' => 'O nome do cliente deve ser informado em texto.',
            'name.max' => 'O nome do cliente deve ter no máximo 255 caracteres.',
            'name_fantasy.string' => 'O nome fantasia deve ser informado em texto.',
            'name_fantasy.max' => 'O nome fantasia deve ter no máximo 255 caracteres.',
            'cpf_cnpj.string' => 'Informe o CPF ou CNPJ em um formato válido.',
            'cpf_cnpj.max' => 'O CPF ou CNPJ deve ter no máximo 20 caracteres.',
            'cpf_cnpj.unique' => 'Este CPF ou CNPJ já está cadastrado. Confira o documento informado.',
            'email.required' => 'Informe um e-mail para criar o acesso do cliente.',
            'email.email' => 'Informe um endereço de e-mail válido.',
            'email.unique' => 'Este e-mail já está em uso. Confira se já existe um cliente ou usuário com esse endereço.',
            'phone.string' => 'O telefone deve ser informado em texto.',
            'phone.max' => 'O telefone deve ter no máximo 30 caracteres.',
            'website.string' => 'O site deve ser informado em texto.',
            'website.max' => 'O endereço do site deve ter no máximo 255 caracteres.',
            'address.street.string' => 'A rua ou logradouro deve ser informado em texto.',
            'address.street.max' => 'A rua ou logradouro deve ter no máximo 255 caracteres.',
            'address.number.string' => 'O número do endereço deve ser informado em texto.',
            'address.number.max' => 'O número do endereço deve ter no máximo 20 caracteres.',
            'address.district.string' => 'O bairro deve ser informado em texto.',
            'address.district.max' => 'O bairro deve ter no máximo 255 caracteres.',
            'address.city.string' => 'A cidade deve ser informada em texto.',
            'address.city.max' => 'A cidade deve ter no máximo 255 caracteres.',
            'address.state.string' => 'O estado deve ser informado em texto.',
            'address.state.max' => 'O estado deve ter no máximo 50 caracteres.',
            'address.country.string' => 'O país deve ser informado em texto.',
            'address.country.max' => 'O país deve ter no máximo 100 caracteres.',
            'address.zip_code.string' => 'Informe o CEP em um formato válido.',
            'address.zip_code.max' => 'O CEP deve ter no máximo 20 caracteres.',
            'address.complement.string' => 'O complemento deve ser informado em texto.',
            'address.complement.max' => 'O complemento deve ter no máximo 255 caracteres.',
            'create_user.boolean' => 'A opção de criar acesso para o cliente é inválida.',
        ];
    }

    private function customerVehicleValidationMessages(): array
    {
        return [
            'vehicles.array' => 'A lista de veículos não está em um formato válido.',
            'vehicles.*.array' => 'Os dados de um dos veículos não estão em um formato válido.',
            'vehicles.*.brand_id.required' => 'Selecione a marca de cada veículo.',
            'vehicles.*.brand_id.exists' => 'Uma das marcas selecionadas não é válida.',
            'vehicles.*.model.required' => 'Informe o modelo de cada veículo.',
            'vehicles.*.model.string' => 'O modelo do veículo deve ser informado em texto.',
            'vehicles.*.model.max' => 'O modelo do veículo deve ter no máximo 255 caracteres.',
            'vehicles.*.plate.required' => 'Informe a placa de cada veículo.',
            'vehicles.*.plate.string' => 'A placa deve ser informada em texto.',
            'vehicles.*.plate.max' => 'A placa deve ter no máximo 20 caracteres.',
            'vehicles.*.plate.distinct' => 'Não repita a mesma placa na lista de veículos.',
            'vehicles.*.plate.unique' => 'Uma das placas informadas já está cadastrada nesta empresa.',
            'vehicles.*.year.required' => 'Informe o ano de fabricação do veículo.',
            'vehicles.*.year.integer' => 'Informe um ano válido para cada veículo.',
            'vehicles.*.year.min' => 'O ano do veículo deve ser igual ou superior a 1900.',
            'vehicles.*.year.max' => 'O ano do veículo não pode ser posterior ao próximo ano.',
            'vehicles.*.color.required' => 'Informe a cor do veículo.',
            'vehicles.*.color.string' => 'A cor do veículo deve ser informada em texto.',
            'vehicles.*.color.max' => 'A cor deve ter no máximo 50 caracteres.',
        ];
    }

    private function singleVehicleIdForCustomer(Customer $customer, int $companyId): ?int
    {
        $vehicleIds = $customer->vehicles()
            ->where('company_id', $companyId)
            ->limit(2)
            ->pluck('id');

        return $vehicleIds->count() === 1 ? (int) $vehicleIds->first() : null;
    }

    public function active(Customer $customer)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode alterar clientes.');
        }

        abort_unless(
            (int) $customer->company_id === (int) auth()->user()->company_id,
            404
        );

        $customer->update(['active' => ! $customer->active]);

        return back()->with('success', 'Status do cliente atualizado.');

    }

    private function normalizeDocument(?string $document): ?string
    {
        if ($document === null) {
            return null;
        }

        return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $document));
    }

    private function syncAddress(Customer $customer, array $address): void
    {
        if (collect($address)->every(fn ($value) => blank($value))) {
            $customer->address()->delete();

            return;
        }

        $customer->address()->updateOrCreate([], $address);
    }

    protected $casts = [
        'active' => 'boolean',
    ];

    public function search(Request $request)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode pesquisar clientes.');
        }

        $term = $request->get('qsearch');

        // Busca rápida apenas na empresa do usuário logado
        $customers = Customer::where('company_id', auth()->user()->company_id)
            ->where('name', 'LIKE', "%{$term}%")
            ->select('id', 'name')
            ->orderBy('name')
            ->limit(15) // Velocidade: nunca carregue mais que o necessário
            ->get();

        return response()->json($customers);
    }

    public function getVehicles(Customer $customer)
    {
        // Medida de segurança: Garante que o cliente pertence à empresa do usuário logado
        if ($customer->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        if (auth()->user()->role === 'client'
            && $customer->id !== auth()->user()->customer_id) {
            abort(403, 'Acesso não autorizado.');
        }

        // Retorna apenas os veículos pertencentes a esse cliente
        return response()->json($customer->vehicles()->select(['id', 'plate', 'model'])->get());
    }
}
