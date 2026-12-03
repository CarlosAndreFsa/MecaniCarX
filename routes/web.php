<?php

use App\Http\Controllers\BrandController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ClientAccountReceivableController;
use App\Http\Controllers\ClientPreviewController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ServiceOrderController;
use App\Http\Controllers\AccountReceivableController;
use App\Http\Controllers\AccountPayableController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;

Route::view('/', 'home')->name('home');
Route::post('/contato', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.send');

Route::middleware(['auth', 'company', 'active', 'password.changed'])->get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard');

Route::middleware('auth')
    ->post('/dev/client-preview/stop', [ClientPreviewController::class, 'stop'])
    ->name('client-preview.stop');
Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:admin'])
    ->post('/dev/client-preview/{customer}', [ClientPreviewController::class, 'start'])
    ->name('client-preview.start');

Route::middleware(['auth', 'company', 'active', 'password.changed'])->group(function () {
    Route::get('/alterar-senha-temporaria', function () {
        return view('auth.change-temporary-password');
    })->name('password.change');

    Route::put('/alterar-senha-temporaria', function (\Illuminate\Http\Request $request) {
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->password),
            'password_must_be_changed' => false,
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Senha atualizada com sucesso!');
    })->name('password.change.update');
});

Route::get('/acesso-temporario/{user}', function (Request $request, User $user) {
    abort_unless(
        in_array($user->role, ['admin', 'employee', 'client'], true)
            && $user->active
            && $user->password_must_be_changed
            && $user->company?->active,
        403,
        'Este link de acesso temporário não é mais válido.'
    );

    Auth::login($user);
    $request->session()->regenerate();

    return redirect()->route('password.change');
})->middleware(['signed', 'throttle:6,1'])->name('password.temporary-access');

Route::middleware(['auth', 'company','active','password.changed'])->get('/painel', [DashboardController::class, 'index'])->name('painel');

Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:admin,employee'])
    ->get('company/show', [CompanyController::class, 'show'])
    ->name('company.show');
Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:admin'])
    ->get('company/edit', [CompanyController::class, 'edit'])
    ->name('company.edit');
Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:admin'])
    ->put('company', [CompanyController::class, 'update'])
    ->name('company.update');

Route::middleware(['auth', 'active', 'password.changed', 'role:super-admin'])
    ->prefix('companies')
    ->name('companies.')
    ->controller(CompanyController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{company}/edit', 'editAny')->name('edit');
        Route::get('/{company}/block', 'blockForm')->name('block');
        Route::patch('/{company}/block', 'block')->name('block.submit');
        Route::patch('/{company}/active', 'activate')->name('active');
        Route::put('/{company}', 'updateAny')->name('update');
        Route::get('/{company}', 'showAny')->name('show');
    });

Route::middleware(['auth', 
    'company', 
    'active', 
    'password.changed',
    'role:admin,super-admin,employee,client'])->group(function(){
   
    Route::get('/users', [UserController::class,'index'])->middleware('role:admin,super-admin,employee')->name('users.index');
    Route::get('/users/create', [UserController::class,'create'])->middleware('role:admin,super-admin,employee')->name('users.create');
    Route::post('/users/store', [UserController::class,'store'])->middleware('role:admin,super-admin,employee')->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class,'edit'])->middleware('role:admin,super-admin,employee')->name('users.edit');
    Route::put('/users/{user}', [UserController::class,'update'])->middleware('role:admin,super-admin,employee')->name('users.update');
    Route::patch('/users/{user}/active', [UserController::class, 'active'])->middleware('role:admin,super-admin,employee')->name('users.active');

    //CUSTOMER
    Route::get('customer/', [CustomerController::class, 'index'])->middleware('role:admin,super-admin,employee')->name('customer.index');
    Route::get('customer/create', [CustomerController::class, 'create'])->middleware('role:admin,super-admin,employee')->name('customer.create');
    Route::post('customer/store', [CustomerController::class, 'store'])->middleware('role:admin,super-admin,employee')->name('customer.store');
    Route::get('customer/{customer}/edit', [CustomerController::class, 'edit'])->middleware('role:admin,super-admin,employee')->name('customer.edit');
    Route::patch('customer/{customer}/active', [CustomerController::class, 'active'])->middleware('role:admin,super-admin,employee')->name('customer.active');
    Route::put('customer/{customer}', [CustomerController::class, 'update'])->middleware('role:admin,super-admin,employee')->name('customer.update');
    Route::get('customer/{customer}/show', [CustomerController::class, 'show'])->name('customer.show');
    Route::get('/customers/search', [CustomerController::class, 'search'])->middleware('role:admin,super-admin,employee')->name('customers.search');
    Route::get('/api/customers/{customer}/vehicles', [CustomerController::class, 'getVehicles'])->middleware('role:admin,super-admin,employee')->name('customers.vehicles');
    Route::delete('customer/{customer}', [CustomerController::class, 'destroy'])->middleware('role:admin,super-admin,employee')->name('customer.destroy');

    //VEHICLE
    Route::get('vehicles/', [VehicleController::class, 'index'])->name('vehicles.index');
    Route::get('vehicles/create', [VehicleController::class, 'create'])->middleware('role:admin,super-admin,employee')->name('vehicles.create');
    Route::post('vehicles/store', [VehicleController::class, 'store'])->middleware('role:admin,super-admin,employee')->name('vehicles.store');
    Route::get('vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->middleware('role:admin,super-admin,employee')->name('vehicles.edit');
    Route::put('vehicles/{vehicle}', [VehicleController::class, 'update'])->middleware('role:admin,super-admin,employee')->name('vehicles.update');
    Route::get('vehicles/{vehicle}/show', [VehicleController::class, 'show'])->name('vehicles.show');
    Route::delete('vehicles/{vehicle}', [VehicleController::class, 'destroy'])->middleware('role:admin,super-admin,employee')->name('vehicles.destroy');
    //Route::get('vehicles/{vehicle}/pdf', [VehicleController::class, 'generatePdf'])->name('vehicles.pdf');


    //SERVICE ORDER
    Route::get('service-orders/', [ServiceOrderController::class, 'index'])->name('service-orders.index');
    Route::get('service-orders/create', [ServiceOrderController::class, 'create'])->middleware('role:admin,super-admin,employee')->name('service-orders.create');
    Route::post('service-orders/store', [ServiceOrderController::class, 'store'])->middleware('role:admin,super-admin,employee')->name('service-orders.store');
    Route::get('service-orders/{service_order}/edit', [ServiceOrderController::class, 'edit'])->middleware('role:admin,super-admin,employee')->name('service-orders.edit');
    Route::put('service-orders/{service_order}', [ServiceOrderController::class, 'update'])->middleware('role:admin,super-admin,employee')->name('service-orders.update');
    Route::patch('service-orders/{service_order}/advance-status', [ServiceOrderController::class, 'advanceStatus'])->middleware('role:admin,super-admin,employee')->name('service-orders.advance-status');
    Route::get('service-orders/{service_order}/show', [ServiceOrderController::class, 'show'])->name('service-orders.show');
    Route::delete('service-orders/{service_order}', [ServiceOrderController::class, 'destroy'])->middleware('role:admin,super-admin,employee')->name('service-orders.destroy');
    Route::get('service-orders/{service_order}/pdf', [ServiceOrderController::class, 'generatePdf'])->middleware('role:admin,super-admin,employee')->name('service-orders.pdf');
    Route::get('/service-orders/{service_order}/print', [ServiceOrderController::class, 'print'])
    ->middleware('role:admin,super-admin,employee')
    ->name('service-orders.print');

});

Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:admin,super-admin'])
    ->prefix('accounts-receivable')
    ->name('accounts-receivable.')
    ->group(function () {
        Route::get('/', [AccountReceivableController::class, 'index'])->name('index');
        Route::get('/create', [AccountReceivableController::class, 'create'])->name('create');
        Route::post('/', [AccountReceivableController::class, 'store'])->name('store');
        Route::get('/export/csv', [AccountReceivableController::class, 'exportCsv'])->name('export.csv');
        Route::get('/export/pdf', [AccountReceivableController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/print', [AccountReceivableController::class, 'print'])->name('print');
        Route::post('/send-email', [AccountReceivableController::class, 'sendEmail'])->name('send-email');
        Route::post('/bulk-receive', [AccountReceivableController::class, 'bulkReceive'])->name('bulk-receive');
        Route::get('/{accounts_receivable}', [AccountReceivableController::class, 'show'])->name('show');
        Route::post('/installments/{installment}/receive', [AccountReceivableController::class, 'receive'])->name('installments.receive');
        Route::patch('/{accounts_receivable}/cancel', [AccountReceivableController::class, 'cancel'])->name('cancel');
    });

Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:client'])
    ->get('/cliente/contas-abertas', [ClientAccountReceivableController::class, 'index'])
    ->name('client.accounts-receivable.index');

Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:admin,super-admin'])
    ->prefix('accounts-payable')
    ->name('accounts-payable.')
    ->group(function () {
        Route::get('/', [AccountPayableController::class, 'index'])->name('index');
        Route::get('/create', [AccountPayableController::class, 'create'])->name('create');
        Route::post('/', [AccountPayableController::class, 'store'])->name('store');
        Route::get('/export/csv', [AccountPayableController::class, 'exportCsv'])->name('export.csv');
        Route::get('/export/pdf', [AccountPayableController::class, 'exportPdf'])->name('export.pdf');
        Route::get('/print', [AccountPayableController::class, 'print'])->name('print');
        Route::post('/bulk-pay', [AccountPayableController::class, 'bulkPay'])->name('bulk-pay');
        Route::post('/installments/{installment}/pay', [AccountPayableController::class, 'pay'])->name('installments.pay');
        Route::patch('/installments/{installment}/cancel-payment', [AccountPayableController::class, 'cancelPayment'])->name('installments.cancel-payment');
        Route::patch('/{accountPayable}/cancel', [AccountPayableController::class, 'cancel'])->name('cancel');
        Route::get('/{accountPayable}', [AccountPayableController::class, 'show'])->name('show');
    });

Route::middleware(['auth', 'password.changed', 'role:super-admin'])->group(function() {
    //BRAND (Acesso somente para Super Admin)
    Route::get('brands/', [BrandController::class, 'index'])->name('brands.index');
    Route::get('brands/create', [BrandController::class, 'create'])->name('brands.create');
    Route::post('brands/store', [BrandController::class, 'store'])->name('brands.store');
    Route::get('brands/{brand}/edit', [BrandController::class, 'edit'])->name('brands.edit');
    Route::put('brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
    Route::get('brands/{brand}/show', [BrandController::class, 'show'])->name('brands.show');
    Route::delete('brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
});

Route::middleware(['auth', 'company', 'active', 'password.changed', 'role:admin,super-admin,employee'])
    ->prefix('suppliers')
    ->name('suppliers.')
    ->controller(SupplierController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{supplier}', 'show')->name('show');
        Route::get('/{supplier}/edit', 'edit')->name('edit');
        Route::put('/{supplier}', 'update')->name('update');
        Route::patch('/{supplier}/active', 'toggleActive')->name('active');
    });

Route::view('profile', 'profile')
    ->middleware(['auth', 'company', 'active', 'password.changed'])
    ->name('profile');

require __DIR__.'/auth.php';
