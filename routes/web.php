<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SecurityController;
use App\Http\Controllers\SelfServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::pattern('slug', implode('|', array_column(config('documents.types'), 'route')));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/login/2fa', [AuthController::class, 'showTwoFactor'])->name('login.2fa');
    Route::post('/login/2fa', [AuthController::class, 'twoFactor'])->name('login.2fa.verify');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->name('dashboard.summary');

    // ---- Profil & keamanan akun
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/2fa/enable', [ProfileController::class, 'enableTwoFactor'])->name('profile.2fa.enable');
    Route::post('/profile/2fa/disable', [ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');

    // ---- Notifikasi
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readall');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');

    // ---- Produk
    Route::middleware('can:products.view')->group(function () {
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/api/products/search', [ProductController::class, 'search'])->name('api.products.search');
        Route::get('/api/products/lookup', [ProductController::class, 'lookup'])->name('api.products.lookup');
    });
    Route::middleware('can:products.manage')->group(function () {
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });
    Route::middleware('can:products.import')->group(function () {
        Route::get('/products-import', [ProductController::class, 'importForm'])->name('products.import');
        Route::post('/products-import', [ProductController::class, 'import'])->name('products.import.store');
        Route::get('/products-export', [ProductController::class, 'export'])->name('products.export');
        Route::get('/products-template', [ProductController::class, 'template'])->name('products.template');
    });
    Route::get('/products/{product}', [ProductController::class, 'show'])->middleware('can:products.view')->whereNumber('product')->name('products.show');

    // ---- Data master
    Route::middleware('can:masters.view')->group(function () {
        foreach ([
            'categories' => CategoryController::class, 'units' => UnitController::class, 'suppliers' => SupplierController::class,
            'customers' => CustomerController::class, 'warehouses' => WarehouseController::class,
        ] as $uri => $controller) {
            Route::get("/{$uri}", [$controller, 'index'])->name("{$uri}.index");
            Route::middleware('can:masters.manage')->group(function () use ($uri, $controller) {
                Route::post("/{$uri}", [$controller, 'store'])->name("{$uri}.store");
                Route::put("/{$uri}/{id}", [$controller, 'update'])->whereNumber('id')->name("{$uri}.update");
                Route::delete("/{$uri}/{id}", [$controller, 'destroy'])->whereNumber('id')->name("{$uri}.destroy");
            });
        }
        Route::get('/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer')->name('customers.show');
        Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->whereNumber('supplier')->name('suppliers.show');
        Route::get('/customers-export', [CustomerController::class, 'export'])->name('customers.export');
        Route::get('/suppliers-export', [SupplierController::class, 'export'])->name('suppliers.export');
    });

    // ---- Persediaan
    Route::middleware('can:inventory.view')->group(function () {
        Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('/stock-card', [StockController::class, 'card'])->name('stock.card');
        Route::get('/stock-movements', [StockController::class, 'movements'])->name('stock.movements');
    });

    // ---- Dokumen transaksi (PR, PO, GRN, faktur, penawaran, SO, DO, retur, transfer, opname)
    Route::prefix('d/{slug}')->group(function () {
        Route::get('/', [DocumentController::class, 'index'])->name('documents.index');
        Route::get('/create', [DocumentController::class, 'create'])->name('documents.create');
        Route::post('/', [DocumentController::class, 'store'])->name('documents.store');
        Route::get('/from/{parent}', [DocumentController::class, 'fulfillForm'])->whereNumber('parent')->name('documents.fulfill');
        Route::post('/from/{parent}', [DocumentController::class, 'fulfillStore'])->whereNumber('parent')->name('documents.fulfill.store');
        Route::get('/{document}', [DocumentController::class, 'show'])->whereNumber('document')->name('documents.show');
        Route::get('/{document}/print', [DocumentController::class, 'print'])->whereNumber('document')->name('documents.print');
        Route::get('/{document}/pdf', [DocumentController::class, 'pdf'])->whereNumber('document')->name('documents.pdf');
        Route::post('/{document}/approve', [DocumentController::class, 'approve'])->whereNumber('document')->name('documents.approve');
        Route::post('/{document}/reject', [DocumentController::class, 'reject'])->whereNumber('document')->name('documents.reject');
        Route::post('/{document}/cancel', [DocumentController::class, 'cancel'])->whereNumber('document')->name('documents.cancel');
        Route::post('/{document}/status', [DocumentController::class, 'status'])->whereNumber('document')->name('documents.status');
        Route::post('/{document}/void', [DocumentController::class, 'void'])->whereNumber('document')->name('documents.void');
    });
    Route::get('/outstanding', [DocumentController::class, 'outstanding'])->name('documents.outstanding');

    // ---- Pembayaran
    Route::middleware('can:finance.view')->get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::middleware('can:finance.manage')->group(function () {
        Route::post('/payments/{document}', [PaymentController::class, 'store'])->whereNumber('document')->name('payments.store');
        Route::post('/payments/{payment}/void', [PaymentController::class, 'void'])->whereNumber('payment')->name('payments.void');
    });

    // ---- Keuangan
    Route::middleware('can:finance.view')->group(function () {
        Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
        Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
        Route::get('/journals/{journal}', [JournalController::class, 'show'])->whereNumber('journal')->name('journals.show');
        Route::get('/cash', [CashController::class, 'index'])->name('cash.index');
        Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::get('/budgets', [BudgetController::class, 'index'])->name('budgets.index');
    });
    Route::middleware('can:finance.manage')->group(function () {
        Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
        Route::put('/accounts/{id}', [AccountController::class, 'update'])->whereNumber('id')->name('accounts.update');
        Route::delete('/accounts/{id}', [AccountController::class, 'destroy'])->whereNumber('id')->name('accounts.destroy');
        Route::get('/journals/create/new', [JournalController::class, 'create'])->name('journals.create');
        Route::post('/journals', [JournalController::class, 'store'])->name('journals.store');
        Route::post('/journals/{journal}/reverse', [JournalController::class, 'reverse'])->whereNumber('journal')->name('journals.reverse');
        Route::post('/cash/transfer', [CashController::class, 'transfer'])->name('cash.transfer');
        Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/{expense}/void', [ExpenseController::class, 'void'])->name('expenses.void');
        Route::put('/budgets', [BudgetController::class, 'update'])->name('budgets.update');
    });

    // ---- CRM
    Route::middleware('can:crm.view')->group(function () {
        Route::get('/crm/leads', [LeadController::class, 'index'])->name('leads.index');
        Route::get('/crm/leads/{lead}', [LeadController::class, 'show'])->whereNumber('lead')->name('leads.show');
        Route::get('/crm/activities', [ActivityController::class, 'index'])->name('activities.index');
    });
    Route::middleware('can:crm.manage')->group(function () {
        Route::post('/crm/leads', [LeadController::class, 'store'])->name('leads.store');
        Route::put('/crm/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
        Route::delete('/crm/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');
        Route::post('/crm/leads/{lead}/stage', [LeadController::class, 'stage'])->name('leads.stage');
        Route::post('/crm/leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
        Route::post('/crm/activities', [ActivityController::class, 'store'])->name('activities.store');
        Route::post('/crm/activities/{activity}/toggle', [ActivityController::class, 'toggle'])->name('activities.toggle');
        Route::delete('/crm/activities/{activity}', [ActivityController::class, 'destroy'])->name('activities.destroy');
    });

    // ---- SDM
    Route::prefix('hr')->group(function () {
        Route::middleware('can:hr.view')->group(function () {
            Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
            Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee')->name('employees.show');
            Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
            Route::get('/leaves', [LeaveController::class, 'index'])->name('hr.leaves.index');
            Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
            Route::get('/payroll/{run}', [PayrollController::class, 'show'])->whereNumber('run')->name('payroll.show');
            Route::get('/payslips/{payslip}', [PayrollController::class, 'slip'])->whereNumber('payslip')->name('payslips.show');
            Route::get('/payslips/{payslip}/pdf', [PayrollController::class, 'slipPdf'])->whereNumber('payslip')->name('payslips.pdf');
            Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
            Route::get('/positions', [PositionController::class, 'index'])->name('positions.index');
        });
        Route::middleware('can:hr.manage')->group(function () {
            Route::get('/employees/create/new', [EmployeeController::class, 'create'])->name('employees.create');
            Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
            Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->whereNumber('employee')->name('employees.edit');
            Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->whereNumber('employee')->name('employees.update');
            Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->whereNumber('employee')->name('employees.destroy');
            Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
            Route::post('/payroll', [PayrollController::class, 'store'])->name('payroll.store');
            Route::post('/payroll/{run}/approve', [PayrollController::class, 'approve'])->whereNumber('run')->name('payroll.approve');
            Route::delete('/payroll/{run}', [PayrollController::class, 'destroy'])->whereNumber('run')->name('payroll.destroy');
            Route::put('/payslips/{payslip}/bonus', [PayrollController::class, 'bonus'])->whereNumber('payslip')->name('payslips.bonus');
            Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
            Route::put('/departments/{id}', [DepartmentController::class, 'update'])->name('departments.update');
            Route::delete('/departments/{id}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
            Route::post('/positions', [PositionController::class, 'store'])->name('positions.store');
            Route::put('/positions/{id}', [PositionController::class, 'update'])->name('positions.update');
            Route::delete('/positions/{id}', [PositionController::class, 'destroy'])->name('positions.destroy');
        });
        Route::middleware('can:finance.manage')->post('/payroll/{run}/pay', [PayrollController::class, 'pay'])->whereNumber('run')->name('payroll.pay');
        Route::middleware('can:leaves.approve')->post('/leaves/{leave}/review', [LeaveController::class, 'review'])->name('hr.leaves.review');
    });

    // ---- Portal karyawan (self service)
    Route::prefix('me')->group(function () {
        Route::get('/', [SelfServiceController::class, 'index'])->name('self.index');
        Route::post('/clock-in', [SelfServiceController::class, 'clockIn'])->name('self.clockin');
        Route::post('/clock-out', [SelfServiceController::class, 'clockOut'])->name('self.clockout');
        Route::post('/leave', [SelfServiceController::class, 'requestLeave'])->name('self.leave');
        Route::post('/leave/{leave}/cancel', [SelfServiceController::class, 'cancelLeave'])->name('self.leave.cancel');
        Route::get('/payslip/{payslip}', [SelfServiceController::class, 'payslip'])->name('self.payslip');
        Route::get('/payslip/{payslip}/pdf', [SelfServiceController::class, 'payslipPdf'])->name('self.payslip.pdf');
    });

    // ---- Analitik & laporan
    Route::get('/analytics', [AnalyticsController::class, 'index'])->middleware('can:analytics.view')->name('analytics.index');
    Route::middleware('can:reports.view')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    });

    // ---- Administrasi
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->middleware('can:logs.view')->name('logs.index');
    Route::middleware('can:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
    Route::middleware('can:security.manage')->prefix('security')->group(function () {
        Route::get('/', [SecurityController::class, 'index'])->name('security.index');
        Route::post('/backup', [SecurityController::class, 'backup'])->name('security.backup');
        Route::get('/backup/{file}', [SecurityController::class, 'download'])->name('security.backup.download');
        Route::delete('/backup/{file}', [SecurityController::class, 'deleteBackup'])->name('security.backup.delete');
        Route::post('/tokens', [SecurityController::class, 'createToken'])->name('security.tokens.store');
        Route::delete('/tokens/{token}', [SecurityController::class, 'revokeToken'])->name('security.tokens.destroy');
    });
});
