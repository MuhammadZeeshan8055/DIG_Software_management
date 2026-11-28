<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SsoConsumeController;
use App\Livewire\Admin\Attendance\AttendanceGate;
use App\Models\HotelVoucher;
use App\Models\Invoice;
use App\Models\SalarySlip;
use App\Models\TicketImport;
use App\Support\SendDueVisitorReminders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'head', 'post'], '/', function () {
    return redirect()->route('login');
});

/**
 * One-click jump from Portal A (signed, short-lived, one-time).
 * Built by Portal A — do not bookmark this URL.
 */
Route::get('/sso/consume', SsoConsumeController::class)
    ->middleware('throttle:20,1')
    ->name('sso.consume');

/**
 * Cron / scheduled URL — hit once a day (e.g. 9:00 AM).
 * Example: https://yoursite.com/cron/visitor-reminders?key=YOUR_SECRET
 */
Route::get('/cron/visitor-reminders', function (Request $request) {
    $secret = (string) config('app.cron_secret', '');

    if ($secret === '' || ! hash_equals($secret, (string) $request->query('key', ''))) {
        abort(403, 'Invalid cron key.');
    }

    $sent = SendDueVisitorReminders::run();

    return response('OK — sent '.$sent.' reminder(s).', 200);
})->middleware('throttle:10,1')->name('cron.visitor-reminders');

Route::get('/verify/invoice/{token}', function (string $token) {
    $invoice = Invoice::query()
        ->where('verification_token', $token)
        ->with(['items', 'payments.receivingAccount'])
        ->firstOrFail();

    abort_unless($invoice->isApproved(), 404);

    return view('invoices.verify', [
        'invoice' => $invoice,
    ]);
})->middleware('throttle:60,1')->name('invoices.verify');

Route::get('/verify/ticket/{token}', function (string $token) {
    $import = TicketImport::query()
        ->where('verification_token', $token)
        ->with(['user', 'paymentEntry'])
        ->firstOrFail();

    abort_unless($import->status === 'confirmed' || $import->confirmed_at !== null, 404);

    return view('ticket-imports.verify', [
        'import' => $import,
    ]);
})->middleware('throttle:60,1')->name('tickets.verify');

Route::get('/verify/hotel-voucher/{token}', function (string $token) {
    $voucher = HotelVoucher::query()
        ->where('verification_token', $token)
        ->with('user')
        ->firstOrFail();

    abort_unless($voucher->status === 'issued', 404);

    return view('hotel-vouchers.verify', [
        'voucher' => $voucher,
    ]);
})->middleware('throttle:60,1')->name('hotel-vouchers.verify');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'attendance.started'])
    ->name('dashboard');

Route::get('/attendance/start', AttendanceGate::class)
    ->middleware(['auth', 'verified'])
    ->name('attendance.gate');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/ticket-imports/{ticketImport}/document', function (Request $request, TicketImport $ticketImport) {
        $ticketImport->load(['user', 'paymentEntry']);

        return view('ticket-imports.document', [
            'import' => $ticketImport,
            'autoPrint' => $request->boolean('print'),
        ]);
    })->name('ticket-imports.document');

    Route::get('/invoices/{invoice}/document', function (Request $request, Invoice $invoice) {
        abort_unless($request->user()->canView('accounts', 'invoices'), 403);

        $invoice->load(['items', 'payments.receivingAccount', 'user']);

        return view('invoices.document', [
            'invoice' => $invoice,
            'autoPrint' => $request->boolean('print'),
        ]);
    })->middleware('invoice.approved')->name('invoices.document');

    Route::get('/salary-slips/{salarySlip}/document', function (Request $request, SalarySlip $salarySlip) {
        abort_unless($request->user()->isAdmin(), 403);

        $salarySlip->load('user');

        return view('salary-slips.document', [
            'slip' => $salarySlip,
            'autoPrint' => $request->boolean('print'),
        ]);
    })->name('salary-slips.document');

    Route::get('/hotel-vouchers/{hotelVoucher}/document', function (Request $request, HotelVoucher $hotelVoucher) {
        abort_unless($request->user()->canView('hotel-vouchers', 'hotel-vouchers'), 403);

        $hotelVoucher->load('user');

        return view('hotel-vouchers.document', [
            'voucher' => $hotelVoucher,
            'autoPrint' => $request->boolean('print'),
        ]);
    })->name('hotel-vouchers.document');
});

require __DIR__.'/auth.php';
