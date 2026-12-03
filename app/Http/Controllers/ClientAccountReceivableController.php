<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ReceivableInstallment;
use Illuminate\Http\Request;

class ClientAccountReceivableController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $customer = Customer::query()
            ->where('company_id', $user->company_id)
            ->find($user->customer_id);

        abort_unless($customer, 403, 'Usuário cliente não está vinculado a um cadastro válido.');

        $installments = ReceivableInstallment::query()
            ->with([
                'accountReceivable' => fn ($query) => $query->select([
                    'id',
                    'company_id',
                    'customer_id',
                    'service_order_id',
                    'description',
                    'status',
                ]),
                'accountReceivable.serviceOrder:id,number',
            ])
            ->where('status', 'pending')
            ->whereHas('accountReceivable', fn ($query) => $query
                ->where('company_id', $user->company_id)
                ->where('customer_id', $customer->id)
                ->whereIn('status', ['pending', 'partially_paid']))
            ->orderBy('due_date')
            ->orderBy('number')
            ->paginate(10);

        return view('client.accounts-receivable.index', compact('customer', 'installments'));
    }
}
