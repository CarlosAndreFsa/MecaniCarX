<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientPreviewController extends Controller
{
    private const ORIGINAL_USER_SESSION_KEY = 'client_preview_original_user_id';

    public function start(Request $request, Customer $customer)
    {
        abort_unless(app()->environment('local'), 404);

        $admin = $request->user();
        abort_unless((int) $customer->company_id === (int) $admin->company_id, 404);
        abort_if($request->session()->has(self::ORIGINAL_USER_SESSION_KEY), 403);

        $client = User::query()
            ->where('company_id', $admin->company_id)
            ->where('customer_id', $customer->id)
            ->where('role', 'client')
            ->where('active', true)
            ->first();

        if (! $client) {
            return redirect()
                ->route('customer.show', $customer)
                ->with('error', 'Este cliente não possui um usuário de acesso ativo para simular.');
        }

        $request->session()->put(self::ORIGINAL_USER_SESSION_KEY, $admin->id);
        Auth::login($client);
        $request->session()->regenerate();

        return redirect()->route('painel');
    }

    public function stop(Request $request)
    {
        abort_unless(app()->environment('local'), 404);

        $client = $request->user();
        $originalUserId = $request->session()->get(self::ORIGINAL_USER_SESSION_KEY);
        $admin = User::query()
            ->whereKey($originalUserId)
            ->where('company_id', $client->company_id)
            ->where('role', 'admin')
            ->where('active', true)
            ->first();

        if ($client->role !== 'client' || ! $admin) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        $request->session()->forget(self::ORIGINAL_USER_SESSION_KEY);
        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('painel');
    }
}
