<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Customer;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Models\AccountReceivable;

class ServiceOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = ServiceOrder::query()->with(['customer', 'vehicle', 'mechanic'])->where('company_id', $request->user()->company_id);

        if ($request->user()->role === 'client') {
            $customer = Customer::query()
                ->where('company_id', $request->user()->company_id)
                ->find($request->user()->customer_id);
            abort_if(
                ! $customer,
                403,
                'Usuário cliente não está vinculado a um cadastro válido.'
            );
            $query->where('customer_id', $customer->id);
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
      
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $orders = $query->latest()->paginate($perPage)->withQueryString();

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

        $mechanics = $this->mechanicsForCompany($request->user()->company_id);
        $brands = Brand::orderBy('name')->get();

        return view('serviceOrder.create', compact('customers', 'selectedCustomer', 'selectedVehicle', 'mechanics', 'brands'));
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
            'parts_request' => 'nullable|string|max:5000',
            'mechanic_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)
                        ->where('role', 'employee')
                        ->where('active', true);
                }),
            ],
            'labor_cost' => 'nullable|numeric',
            'parts_cost' => 'nullable|numeric',
            'entry_at' => 'required|date',
            'delivery_date' => 'nullable|required_with:delivery_time|date',
            'delivery_time' => 'nullable|required_with:delivery_date|date_format:H:i',
        ], [
            'customer_description.required' => 'O relato do cliente é obrigatório.',
            'parts_request.max' => 'A solicitação de peças deve ter no máximo 5.000 caracteres.',
            'mechanic_id.exists' => 'Selecione um mecânico ativo da sua empresa.',
            'entry_at.required' => 'Informe a data e o horário de entrada do veículo.',
            'entry_at.date' => 'Informe uma data e um horário de entrada válidos.',
            'delivery_date.required_with' => 'Informe a data de previsão de saída.',
            'delivery_date.date' => 'Informe uma data prevista de saída válida.',
            'delivery_time.required_with' => 'Informe o horário previsto para saída.',
            'delivery_time.date_format' => 'Informe um horário previsto de saída válido.',
        ]);
        $entryAt = Carbon::parse($data['entry_at']);
        $this->validateDeliveryDateTime($data, $entryAt);
        $data['entry_date'] = $entryAt->toDateString();
        $data['entry_time'] = $entryAt->format('H:i:s');
        unset($data['entry_at']);

        $data['labor_cost'] = floatval($data['labor_cost'] ?? 0);
        $data['parts_cost'] = floatval($data['parts_cost'] ?? 0);
        $data['number'] = 'OS-' . now()->timestamp;
        $data['total'] = ($data['labor_cost'] ?? 0) + ($data['parts_cost'] ?? 0);
        $data['company_id'] = $companyId;

        $data['status'] = 'open';
        $serviceOrder = DB::transaction(function () use ($request, $data) {
            $serviceOrder = ServiceOrder::create($data);
            $serviceOrder->statusHistories()->create([
                'to_status' => 'open',
                'changed_by' => $request->user()->id,
                'changed_at' => now(),
            ]);

            return $serviceOrder;
        });

        return redirect()
            ->route('service-orders.show', $serviceOrder)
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

        if (auth()->user()->role === 'client') {
            $customer = Customer::query()
                ->where('company_id', auth()->user()->company_id)
                ->find(auth()->user()->customer_id);

            abort_unless(
                $customer && (int) $service_order->customer_id === (int) $customer->id,
                404,
                'Acesso não autorizado.'
            );
        }

        $service_order->load([
            'customer.address',
            'vehicle.brand',
            'mechanic',
            'statusHistories.changedBy',
        ]);
        $estimatedDuration = $this->estimatedDurationFor($service_order);
        $statusLabel = $this->statusLabelFor($service_order);
        $phaseTimeline = $this->phaseTimelineFor($service_order);
        $totalShopDuration = $this->totalShopDurationFor($service_order);
        $latestVehicleExit = $service_order->statusHistories
            ->filter(fn ($history) => $history->vehicle_exit_at)
            ->last();

        return view('serviceOrder.show', compact(
            'service_order',
            'estimatedDuration',
            'statusLabel',
            'phaseTimeline',
            'totalShopDuration',
            'latestVehicleExit'
        ));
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

        $service_order->load('statusHistories');
        $latestVehicleExit = $service_order->statusHistories
            ->filter(fn ($history) => $history->vehicle_exit_at)
            ->last();
        $customers = Customer::where('company_id', auth()->user()->company_id)->get();
        $mechanics = $this->mechanicsForCompany(auth()->user()->company_id);
        $brands = Brand::orderBy('name')->get();

        return view('serviceOrder.edit', compact(
            'service_order',
            'latestVehicleExit',
            'customers',
            'mechanics',
            'brands'
        ));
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
            'parts_request' => 'nullable|string|max:5000',
            'mechanic_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(function ($query) use ($companyId) {
                    $query->where('company_id', $companyId)
                        ->where('role', 'employee')
                        ->where('active', true);
                }),
            ],
            'labor_cost'    => 'nullable|numeric',
            'parts_cost'    => 'nullable|numeric',
            'entry_at'      => 'required|date',
            'delivery_date' => 'nullable|required_with:delivery_time|date',
            'delivery_time' => 'nullable|required_with:delivery_date|date_format:H:i',
            'status'        => 'required|in:open,in_progress,completed,canceled',
            'actual_exit_at' => [
                'nullable',
                Rule::requiredIf(fn () => $request->input('status') === 'completed' && $service_order->status !== 'completed'),
                'date',
                'after_or_equal:entry_at',
                'before_or_equal:now',
            ],
            'generate_receivable' => 'nullable|boolean',
            'payment_mode' => 'nullable|required_if:generate_receivable,1|in:immediate,installments',
            'payment_method' => 'nullable|required_if:payment_mode,immediate|in:cash,pix,card',
            'receivable_installments' => 'nullable|required_if:payment_mode,installments|integer|min:1|max:60',
            'first_due_date' => 'nullable|required_if:payment_mode,installments|date',
        ], [
            'customer_description.required' => 'O relato do cliente é obrigatório.',
            'parts_request.max' => 'A solicitação de peças deve ter no máximo 5.000 caracteres.',
            'mechanic_id.exists' => 'Selecione um mecânico ativo da sua empresa.',
            'entry_at.required' => 'Informe a data e o horário de entrada do veículo.',
            'entry_at.date' => 'Informe uma data e um horário de entrada válidos.',
            'delivery_date.required_with' => 'Informe a data de previsão de saída.',
            'delivery_date.date' => 'Informe uma data prevista de saída válida.',
            'delivery_time.required_with' => 'Informe o horário previsto para saída.',
            'delivery_time.date_format' => 'Informe um horário previsto de saída válido.',
            'actual_exit_at.required' => 'Informe a data e o horário em que o veículo saiu da oficina.',
            'actual_exit_at.date' => 'Informe uma data e horário válidos para a saída do veículo.',
            'actual_exit_at.after_or_equal' => 'A saída real não pode ser anterior à entrada do veículo.',
            'actual_exit_at.before_or_equal' => 'A data e o horário da saída não podem estar no futuro.',
        ]);
        $actualExitAt = $data['actual_exit_at'] ?? null;
        if ($data['status'] === 'completed' && $service_order->status !== 'completed') {
            $this->validateActualExitAfterRestart($service_order, $actualExitAt);
        }
        unset($data['actual_exit_at']);
        $entryAt = Carbon::parse($data['entry_at']);
        $this->validateEntryBeforeRecordedExit($service_order, $entryAt);
        $this->validateDeliveryDateTime($data, $entryAt);
        $data['entry_date'] = $entryAt->toDateString();
        $data['entry_time'] = $entryAt->format('H:i:s');
        unset($data['entry_at']);

        $data['labor_cost'] = floatval($data['labor_cost'] ?? 0);
        $data['parts_cost'] = floatval($data['parts_cost'] ?? 0);
        $data['total'] = ($data['labor_cost'] ?? 0) + ($data['parts_cost'] ?? 0);

        if (
            $data['status'] === 'completed'
            && $service_order->status !== 'completed'
            && $request->boolean('generate_receivable')
            && ! $service_order->accountReceivable()->exists()
            && $data['total'] <= 0
        ) {
            throw ValidationException::withMessages([
                'generate_receivable' => 'Não é possível gerar uma conta a receber com valor total zerado ou negativo.',
            ]);
        }

        DB::transaction(function () use ($request, $data, $service_order, $actualExitAt) {
            $statusBefore = $service_order->status;
            $service_order->update($data);
            $this->recordStatusTransition($request, $service_order, $statusBefore, $actualExitAt);
        });

        return redirect()
            ->route('service-orders.index')
            ->with('edit', 'Ordem de serviço atualizada com sucesso!');
    }

    public function advanceStatus(Request $request, ServiceOrder $service_order)
    {
        if ($request->user()->role === 'client') {
            abort(403, 'Usuário cliente não pode alterar o status da ordem de serviço.');
        }

        if ($service_order->company_id !== $request->user()->company_id) {
            abort(403, 'Acesso não autorizado.');
        }

        $nextStatus = match ($service_order->status) {
            'open' => 'in_progress',
            'in_progress' => 'completed',
            default => null,
        };

        if (! $nextStatus) {
            return back()->with('error', 'Esta ordem de serviço não possui uma próxima etapa.');
        }

        $actualExitAt = null;

        if ($nextStatus === 'completed') {
            $entryAt = Carbon::parse($service_order->entry_date.' '.($service_order->entry_time ?: '00:00:00'));
            $canGenerateReceivable = in_array($request->user()->role, ['admin', 'super-admin'], true);

            if (! $canGenerateReceivable && $request->boolean('generate_receivable')) {
                abort(403, 'Você não tem permissão para gerar uma conta a receber.');
            }

            $rules = [
                'actual_exit_at' => [
                    'bail',
                    'required',
                    'date',
                    function ($attribute, $value, $fail) use ($entryAt) {
                        if (Carbon::parse($value)->lt($entryAt)) {
                            $fail('A saída real não pode ser anterior à entrada do veículo.');
                        }
                    },
                    'before_or_equal:now',
                ],
            ];

            if ($canGenerateReceivable) {
                $rules += [
                    'generate_receivable' => 'nullable|boolean',
                    'payment_mode' => 'nullable|required_if:generate_receivable,1|in:immediate,installments',
                    'payment_method' => 'nullable|required_if:payment_mode,immediate|in:cash,pix,card',
                    'receivable_installments' => 'nullable|required_if:payment_mode,installments|integer|min:1|max:60',
                    'first_due_date' => 'nullable|required_if:payment_mode,installments|date',
                ];
            }

            $request->validate($rules, [
                'actual_exit_at.required' => 'Informe a data e o horário em que o veículo saiu da oficina.',
                'actual_exit_at.date' => 'Informe uma data e horário válidos para a saída do veículo.',
                'actual_exit_at.before_or_equal' => 'A data e o horário da saída não podem estar no futuro.',
            ]);
            $actualExitAt = $request->input('actual_exit_at');

            $this->validateActualExitAfterRestart($service_order, $actualExitAt);

            if (
                $request->boolean('generate_receivable')
                && ! $service_order->accountReceivable()->exists()
                && (float) $service_order->total <= 0
            ) {
                throw ValidationException::withMessages([
                    'generate_receivable' => 'Não é possível gerar uma conta a receber com valor total zerado ou negativo.',
                ]);
            }
        }

        DB::transaction(function () use ($request, $service_order, $nextStatus, $actualExitAt) {
            $statusBefore = $service_order->status;
            $service_order->update(['status' => $nextStatus]);
            $this->recordStatusTransition($request, $service_order, $statusBefore, $actualExitAt);
        });

        return back()->with('success', 'Status da OS avançado para '.$this->statusLabelForStatus($nextStatus).'.');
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
        abort_if(auth()->user()->role === 'client', 403, 'O acesso ao PDF da OS não está disponível para clientes.');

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
    $estimatedDuration = $this->estimatedDurationFor($service_order);
    $statusLabel = $this->statusLabelFor($service_order);
    $html = view('serviceOrder.pdf', compact('service_order', 'logoBase64', 'estimatedDuration', 'statusLabel'))->render();
    $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');

    return \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
        ->setPaper('a4', 'portrait')
        ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true])
        ->stream("OS-{$service_order->number}.pdf");
}

public function print(ServiceOrder $service_order)
{
    abort_if(auth()->user()->role === 'client', 403, 'A impressão da OS não está disponível para clientes.');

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

    $estimatedDuration = $this->estimatedDurationFor($service_order);
    $statusLabel = $this->statusLabelFor($service_order);

    return view('serviceOrder.print', compact('service_order', 'logoBase64', 'estimatedDuration', 'statusLabel'));
}

private function estimatedDurationFor(ServiceOrder $serviceOrder): string
{
    if (! $serviceOrder->entry_date || ! $serviceOrder->entry_time
        || ! $serviceOrder->delivery_date || ! $serviceOrder->delivery_time) {
        return 'Não calculada';
    }

    $entryAt = Carbon::parse($serviceOrder->entry_date.' '.$serviceOrder->entry_time);
    $deliveryAt = Carbon::parse($serviceOrder->delivery_date.' '.$serviceOrder->delivery_time);
    $durationInMinutes = (int) $entryAt->diffInMinutes($deliveryAt, false);

    if ($durationInMinutes < 0) {
        return 'Saída prevista antes da entrada';
    }

    $hours = intdiv($durationInMinutes, 60);
    $minutes = $durationInMinutes % 60;
    $durationParts = [];

    if ($hours > 0) {
        $durationParts[] = $hours.' '.($hours === 1 ? 'hora' : 'horas');
    }

    if ($minutes > 0 || $hours === 0) {
        $durationParts[] = $minutes.' '.($minutes === 1 ? 'minuto' : 'minutos');
    }

    return implode(' e ', $durationParts);
}

private function statusLabelFor(ServiceOrder $serviceOrder): string
{
    return $this->statusLabelForStatus($serviceOrder->status);
}

private function statusLabelForStatus(string $status): string
{
    return [
        'open' => 'Aberta',
        'in_progress' => 'Em andamento',
        'completed' => 'Concluída',
        'canceled' => 'Cancelada',
    ][$status] ?? ucfirst(str_replace('_', ' ', $status));
}

private function phaseTimelineFor(ServiceOrder $serviceOrder): array
{
    $history = $serviceOrder->statusHistories;
    $timeline = [];

    foreach ($history as $index => $event) {
        $nextEvent = $history->get($index + 1);
        $phaseEnd = $nextEvent?->changed_at;

        if (! $nextEvent && in_array($event->to_status, ['open', 'in_progress'], true)) {
            $phaseEnd = now();
        }

        $timeline[] = [
            'label' => $this->statusLabelForStatus($event->to_status),
            'changed_at' => $event->changed_at,
            'changed_by' => $event->changedBy?->name ?? ($event->is_baseline ? 'Início do controle' : 'Sistema'),
            'duration' => $phaseEnd
                ? $this->formatElapsedMinutes((int) $event->changed_at->diffInMinutes($phaseEnd))
                : '—',
            'is_baseline' => $event->is_baseline,
            'vehicle_exit_at' => $event->vehicle_exit_at,
        ];
    }

    return $timeline;
}

private function totalShopDurationFor(ServiceOrder $serviceOrder): string
{
    $history = $serviceOrder->statusHistories;
    $firstEvent = $history->first();

    if (! $firstEvent) {
        return 'Histórico indisponível';
    }

    if ($firstEvent->is_baseline) {
        $stayStart = in_array($firstEvent->to_status, ['open', 'in_progress'], true)
            ? $firstEvent->changed_at
            : null;
    } elseif ($serviceOrder->entry_date && $serviceOrder->entry_time) {
        $stayStart = Carbon::parse($serviceOrder->entry_date.' '.$serviceOrder->entry_time);
    } else {
        return 'Não calculado';
    }

    $totalMinutes = 0;
    $hasMeasuredTime = false;

    foreach ($history as $event) {
        if ($event->is_baseline) {
            continue;
        }

        if ($event->to_status === 'completed' && $event->vehicle_exit_at) {
            $vehicleExitAt = Carbon::parse($event->vehicle_exit_at);

            if ($stayStart && $vehicleExitAt->greaterThanOrEqualTo($stayStart)) {
                $totalMinutes += (int) $stayStart->diffInMinutes($vehicleExitAt);
                $hasMeasuredTime = true;
            }

            $stayStart = null;
        }

        if (in_array($event->from_status, ['completed', 'canceled'], true)
            && in_array($event->to_status, ['open', 'in_progress'], true)) {
            $stayStart = $event->changed_at;
        }
    }

    if ($stayStart) {
        $totalMinutes += (int) $stayStart->diffInMinutes(now());
        $hasMeasuredTime = true;
    }

    return $hasMeasuredTime
        ? $this->formatElapsedMinutes($totalMinutes)
        : 'Não disponível';
}

private function formatElapsedMinutes(int $minutes): string
{
    $minutes = max(0, $minutes);
    $days = intdiv($minutes, 1440);
    $hours = intdiv($minutes % 1440, 60);
    $remainingMinutes = $minutes % 60;
    $parts = [];

    if ($days > 0) {
        $parts[] = $days.' '.($days === 1 ? 'dia' : 'dias');
    }

    if ($hours > 0) {
        $parts[] = $hours.' '.($hours === 1 ? 'hora' : 'horas');
    }

    if ($remainingMinutes > 0 || empty($parts)) {
        $parts[] = $remainingMinutes.' '.($remainingMinutes === 1 ? 'minuto' : 'minutos');
    }

    return implode(' e ', $parts);
}

private function mechanicsForCompany(int $companyId)
{
    return User::query()
        ->where('company_id', $companyId)
        ->where('role', 'employee')
        ->where('active', true)
        ->orderBy('name')
        ->get(['id', 'name']);
}

private function validateDeliveryDateTime(array $data, Carbon $entryAt): void
{
    if (empty($data['delivery_date']) || empty($data['delivery_time'])) {
        return;
    }

    $deliveryAt = Carbon::parse($data['delivery_date'].' '.$data['delivery_time']);

    if ($deliveryAt->lt($entryAt)) {
        throw ValidationException::withMessages([
            'delivery_date' => 'A previsão de saída não pode ser anterior à entrada do veículo.',
        ]);
    }
}

private function validateEntryBeforeRecordedExit(ServiceOrder $serviceOrder, Carbon $entryAt): void
{
    $firstRecordedExit = $serviceOrder->statusHistories()
        ->whereNotNull('vehicle_exit_at')
        ->min('vehicle_exit_at');

    if ($firstRecordedExit && $entryAt->greaterThan(Carbon::parse($firstRecordedExit))) {
        throw ValidationException::withMessages([
            'entry_at' => 'A entrada do veículo não pode ser posterior a uma saída real já registrada.',
        ]);
    }
}

private function validateActualExitAfterRestart(ServiceOrder $serviceOrder, ?string $actualExitAt): void
{
    if (! $actualExitAt) {
        return;
    }

    $latestRestart = $serviceOrder->statusHistories()
        ->whereIn('from_status', ['completed', 'canceled'])
        ->whereIn('to_status', ['open', 'in_progress'])
        ->reorder('changed_at', 'desc')
        ->orderByDesc('id')
        ->value('changed_at');

    if ($latestRestart && Carbon::parse($actualExitAt)->lt(Carbon::parse($latestRestart))) {
        throw ValidationException::withMessages([
            'actual_exit_at' => 'A saída real não pode ser anterior à reabertura desta ordem de serviço.',
        ]);
    }
}

private function recordStatusTransition(
    Request $request,
    ServiceOrder $serviceOrder,
    string $statusBefore,
    ?string $actualExitAt
): void {
    if ($statusBefore !== $serviceOrder->status) {
        $serviceOrder->statusHistories()->create([
            'from_status' => $statusBefore,
            'to_status' => $serviceOrder->status,
            'changed_by' => $request->user()->id,
            'changed_at' => now(),
            'vehicle_exit_at' => $serviceOrder->status === 'completed'
                ? Carbon::parse($actualExitAt)
                : null,
        ]);
    }

    if (
        $statusBefore === 'completed'
        || $serviceOrder->status !== 'completed'
        || ! $request->boolean('generate_receivable')
        || $serviceOrder->accountReceivable()->exists()
        || (float) $serviceOrder->total <= 0
    ) {
        return;
    }

    $account = AccountReceivable::create([
        'company_id' => $serviceOrder->company_id,
        'customer_id' => $serviceOrder->customer_id,
        'service_order_id' => $serviceOrder->id,
        'description' => 'Ordem de Serviço '.$serviceOrder->number,
        'issue_date' => now()->toDateString(),
        'total' => $serviceOrder->total,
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
        (float) $serviceOrder->total,
        $immediate,
        $request->input('payment_method')
    );
    $account->refreshStatus();
}
}
