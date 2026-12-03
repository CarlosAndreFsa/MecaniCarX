<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Customer;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        
        // Traz os relacionamentos para evitar queries N+1
        $query = Vehicle::with(['customer', 'brand'])->where('company_id', $companyId);

        if (auth()->user()->role === 'client') {
            $customer = Customer::query()
                ->where('company_id', $companyId)
                ->find(auth()->user()->customer_id);
            abort_if(
                ! $customer,
                403,
                'Usuário cliente não está vinculado a um cadastro válido.'
            );
            $query->where('customer_id', $customer->id);
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('plate', 'like', '%' . $request->search . '%')
                  ->orWhere('model', 'like', '%' . $request->search . '%')
                ->orWhereRelation('customer', 'name_fantasy', 'like', "%{$request->search}%")
                ->orWhereRelation('brand', 'name', 'like', "%{$request->search}%")
                  ->orWhere('id', $request->search);
            });
        }

        $vehicles = $query->latest()->paginate(10)->withQueryString();

        return view('vehicle.index', compact('vehicles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode cadastrar veículos.');
        }

        $companyId = auth()->user()->company_id;

        $selectedCustomer = null;
        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::where('company_id', $companyId)
                ->findOrFail($request->input('customer_id'));
        }

        $customers = Customer::where('company_id', $companyId)->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get(); // Marcas são globais

        return view('vehicle.create', compact('customers', 'brands', 'selectedCustomer'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode cadastrar veículos.');
        }

        $companyId = auth()->user()->company_id;
        $modalRequiredRule = $request->expectsJson() ? 'required' : 'nullable';

        $data = $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                }),
            ],
            'brand_id' => 'required|exists:brands,id',
            'model' => 'required|string|max:255',
            'plate' => [
                'required',
                'string',
                'max:20',
                // Placa deve ser única dentro da empresa
                Rule::unique('vehicles')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'year' => $modalRequiredRule . '|integer|min:1900|max:' . (date('Y') + 1),
            'color' => $modalRequiredRule . '|string|max:50',
        ], [
            'customer_id.required' => 'Selecione o cliente proprietário do veículo.',
            'customer_id.exists' => 'O cliente selecionado não foi encontrado na sua empresa.',
            'brand_id.required' => 'Selecione a marca do veículo.',
            'brand_id.exists' => 'A marca selecionada não é válida. Escolha uma marca da lista.',
            'model.required' => 'Informe o modelo do veículo.',
            'model.string' => 'O modelo deve ser informado em texto.',
            'model.max' => 'O modelo deve ter no máximo 255 caracteres.',
            'plate.required' => 'Informe a placa do veículo.',
            'plate.string' => 'A placa deve ser informada em texto.',
            'plate.max' => 'A placa deve ter no máximo 20 caracteres.',
            'plate.unique' => 'Esta placa já está cadastrada. Confira o número e tente novamente.',
            'year.required' => 'Informe o ano de fabricação do veículo.',
            'year.integer' => 'Informe um ano válido, usando apenas números.',
            'year.min' => 'O ano deve ser igual ou superior a 1900.',
            'year.max' => 'O ano não pode ser posterior ao próximo ano.',
            'color.required' => 'Informe a cor do veículo.',
            'color.string' => 'A cor deve ser informada em texto.',
            'color.max' => 'A cor deve ter no máximo 50 caracteres.',
        ]);

        $data['company_id'] = $companyId;

        $vehicle = Vehicle::create($data);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Veículo cadastrado com sucesso!',
                'vehicle_id' => $vehicle->id,
            ], 201);
        }

        if ((string) $request->query('return_to_customer') === (string) $data['customer_id']) {
            return redirect()
                ->route('customer.show', $data['customer_id'])
                ->with('success', 'Veículo cadastrado com sucesso!');
        }

        return redirect()->route('vehicles.index')->with('success', 'Veículo cadastrado com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Vehicle $vehicle)
    {
        if ($vehicle->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        if (auth()->user()->role === 'client') {
            $customer = Customer::query()
                ->where('company_id', auth()->user()->company_id)
                ->find(auth()->user()->customer_id);

            abort_unless(
                $customer && (int) $vehicle->customer_id === (int) $customer->id,
                403,
                'Acesso não autorizado.'
            );
        }

        $vehicle->load(['customer.address', 'brand']);

        return view('vehicle.show', compact('vehicle'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Vehicle $vehicle)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode editar veículos.');
        }

        if ($vehicle->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        $companyId = auth()->user()->company_id;
        $customers = Customer::where('company_id', $companyId)->orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();

        return view('vehicle.edit', compact('vehicle', 'customers', 'brands'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode editar veículos.');
        }

        if ($vehicle->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        $companyId = auth()->user()->company_id;

        $data = $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId);
                }),
            ],
            'brand_id' => 'required|exists:brands,id',
            'model' => 'required|string|max:255',
            'plate' => [
                'required',
                'string',
                'max:20',
                Rule::unique('vehicles')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                })->ignore($vehicle->id),
            ],
            'year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'color' => 'nullable|string|max:50',
        ]);

        $vehicle->update($data);

        return redirect()->route('vehicles.index')->with('edit', 'Veículo atualizado com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Vehicle $vehicle)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode excluir veículos.');
        }

        if ($vehicle->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        // Aqui você pode adicionar verificação se o veículo possui Ordens de Serviço (OS) antes de deletar
        if ($vehicle->serviceOrders()->exists()) {
             return redirect()->route('vehicles.index')->with('error', 'Não é possível excluir este veículo pois ele possui ordens de serviço vinculadas.');
        }

        $vehicle->delete();

        return redirect()->route('vehicle.index')->with('delete', 'Veículo removido com sucesso!');
    }

}
