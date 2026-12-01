<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\Vehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use App\Models\AccountReceivable;

class ServiceOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = ServiceOrder::query()->with(['customer', 'vehicle'])->where('company_id', $request->user()->company_id);       

        if ($request->user()->role === 'client') {
            abort_if(
                ! $request->user()->customer_id,
                403,
                'Usuário cliente não está vinculado a um cliente.'
            );
            $query->where('customer_id', $request->user()->customer_id);
        }

        // Filtro de busca (Número ou Nome do Cliente)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhereRelation('vehicle', 'plate', 'like', "%{$search}%")
                    ->orWhere('customer_id', $search) // Busca exata por ID do cliente
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filtro de Status
        if ($request->filled('status')) {
            
             // Se vier '?status=open' na URL, filtra apenas as abertas e em andamento
            if ($request->status === 'open') {
                $query->whereIn('status', ['open', 'in_progress']);
            }else {
                $query->where('status', $request->status);
            }
        }
      
        $orders = $query->latest()->paginate(10)->withQueryString();

        return view('serviceOrder.index', compact('orders'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode cadastrar ordens de serviço.');
        }

        $customers = Customer::where('company_id', $request->user()->company_id)->get();
        $selectedCustomer = null;
        $selectedVehicle = null;

        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::where('company_id', $request->user()->company_id)
                ->findOrFail($request->input('customer_id'));
        }

        if ($request->filled('vehicle_id')) {
            abort_unless($selectedCustomer, 404);
            $selectedVehicle = Vehicle::where('company_id', $request->user()->company_id)
                ->where('customer_id', $selectedCustomer->id)
                ->findOrFail($request->input('vehicle_id'));
        }

        return view('serviceOrder.create', compact('customers', 'selectedCustomer', 'selectedVehicle'));
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode cadastrar ordens de serviço.');
        }

        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'vehicle_id' => [
                'required',
                Rule::exists('vehicles', 'id')->where('company_id', $companyId),
            ],
            'title' => 'required|string|max:255',
            'technical_description' => 'nullable|string',
            'customer_description' => 'required|string',
            'labor_cost' => 'nullable|numeric',
            'parts_cost' => 'nullable|numeric',
            'entry_date' => 'required|date',
            'delivery_date' => 'nullable|date',
        ], [
            'customer_description.required' => 'O relato do cliente é obrigatório.',
        ]);
        $data['labor_cost'] = floatval($data['labor_cost'] ?? 0);
        $data['parts_cost'] = floatval($data['parts_cost'] ?? 0);
        $data['number'] = 'OS-' . now()->timestamp;
        $data['total'] = ($data['labor_cost'] ?? 0) + ($data['parts_cost'] ?? 0);
        $data['company_id'] = $companyId;

        ServiceOrder::create($data);

        return redirect()
            ->route('service-orders.index')
            ->with('success', 'Ordem de serviço criada com sucesso!');
    }

    /**
     * Display the specified resource.
     */
    public function show(ServiceOrder $service_order)
    {
        if ($service_order->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        if (auth()->user()->role === 'client'
            && $service_order->customer_id !== auth()->user()->customer_id) {
            abort(403, 'Acesso não autorizado.');
        }

        $service_order->load(['customer.address', 'vehicle']);

        return view('serviceOrder.show', compact('service_order'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ServiceOrder $service_order)
    {
        if ($service_order->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode editar ordens de serviço.');
        }

        $customers = Customer::where('company_id', auth()->user()->company_id)->get();
        return view('serviceOrder.edit', compact('service_order', 'customers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ServiceOrder $service_order)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode editar ordens de serviço.');
        }

        if ($service_order->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        $companyId = $request->user()->company_id;

        $data = $request->validate([
            'customer_id' => [
                'required',
                Rule::exists('customers', 'id')->where('company_id', $companyId),
            ],
            'vehicle_id' => [
                'required',
                Rule::exists('vehicles', 'id')->where('company_id', $companyId),
            ],
            'title' => 'required|string|max:255',
            'customer_description'   => 'required|string',
            'technical_description'   => 'nullable|string',
            'labor_cost'    => 'nullable|numeric',
            'parts_cost'    => 'nullable|numeric',
            'entry_date'    => 'required|date',
            'delivery_date' => 'nullable|date',
            'status'        => 'required|string',
            'generate_receivable' => 'nullable|boolean',
            'payment_mode' => 'nullable|required_if:generate_receivable,1|in:immediate,installments',
            'payment_method' => 'nullable|required_if:payment_mode,immediate|in:cash,pix,card',
            'receivable_installments' => 'nullable|required_if:payment_mode,installments|integer|min:1|max:60',
            'first_due_date' => 'nullable|required_if:payment_mode,installments|date',
        ], [
            'customer_description.required' => 'O relato do cliente é obrigatório.',
        ]);
        $data['labor_cost'] = floatval($data['labor_cost'] ?? 0);
        $data['parts_cost'] = floatval($data['parts_cost'] ?? 0);
        $data['total'] = ($data['labor_cost'] ?? 0) + ($data['parts_cost'] ?? 0);

        DB::transaction(function () use ($request, $data, $service_order) {
            $statusBefore = $service_order->status;
            $service_order->update($data);

            if (
                $statusBefore !== 'completed'
                && $service_order->status === 'completed'
                && $request->boolean('generate_receivable')
                && ! $service_order->accountReceivable()->exists()
                && (float) $service_order->total > 0
            ) {
                $account = AccountReceivable::create([
                    'company_id' => $service_order->company_id,
                    'customer_id' => $service_order->customer_id,
                    'service_order_id' => $service_order->id,
                    'description' => 'Ordem de Serviço ' . $service_order->number,
                    'issue_date' => now()->toDateString(),
                    'total' => $service_order->total,
                    'status' => 'pending',
                ]);

                $count = $request->input('payment_mode') === 'installments'
                    ? (int) $request->input('receivable_installments')
                    : 1;
                $immediate = $request->input('payment_mode') === 'immediate';
                $firstDueDate = $request->input('payment_mode') === 'installments'
                    ? $request->input('first_due_date')
                    : now()->toDateString();

                app(AccountReceivableController::class)->createInstallments(
                    $account,
                    $count,
                    $firstDueDate,
                    (float) $service_order->total,
                    $immediate,
                    $request->input('payment_method')
                );
                $account->refreshStatus();
            }
        });

        return redirect()
            ->route('service-orders.index')
            ->with('edit', 'Ordem de serviço atualizada com sucesso!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ServiceOrder $service_order)
    {
        if (auth()->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode excluir ordens de serviço.');
        }

        if ($service_order->company_id !== auth()->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        // 1. Opcional: Verificar se a OS pode ser excluída (ex: não excluir se estiver 'concluída')
        if ($service_order->status === 'completed') {
            return redirect()->back()->with('error', 'Não é possível excluir uma ordem concluída.');
        }

        // 2. Deletar do banco
        $service_order->delete();

        // 3. Redirecionar com mensagem de sucesso
        return redirect()->route('service-orders.index')
            ->with('delete', 'Ordem de serviço removida com sucesso!');
    }
    public function generatePdf(ServiceOrder $service_order)
{
    if ($service_order->company_id !== auth()->user()->company_id) {
        abort(403);
    }

    if (auth()->user()->role === 'client'
        && $service_order->customer_id !== auth()->user()->customer_id) {
        abort(403, 'Acesso não autorizado.');
    }

    // Busca a logo e converte para Base64 (Obrigatório para PDF)
    $logoPath = public_path('/assets/img/logo-mecanicarx.png'); 
    $logoBase64 = null;
    if (file_exists($logoPath)) {
        $logoData = base64_encode(file_get_contents($logoPath));
        $logoBase64 = 'data:image/png;base64,' . $logoData;
    }

    // Para o PDF (Download/Stream)
    $html = view('serviceOrder.pdf', compact('service_order', 'logoBase64'))->render();
    $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');

    return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
        ->setPaper('a4', 'portrait')
        ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])
        ->stream("OS-{$service_order->number}.pdf");
}

public function print(ServiceOrder $service_order)
{
    if ($service_order->company_id !== auth()->user()->company_id) abort(403);

    if (auth()->user()->role === 'client'
        && $service_order->customer_id !== auth()->user()->customer_id) {
        abort(403, 'Acesso não autorizado.');
    }

    // Mesma lógica da logo para a impressão do navegador
    $logoPath = public_path('/assets/img/logo-mecanicarx.png'); 
  
    $logoBase64 = null;
    if (file_exists($logoPath)) {
        $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
    }

    return view('serviceOrder.print', compact('service_order', 'logoBase64'));
}
}
