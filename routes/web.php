<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BillingController;

Route::view('/', 'app');
Route::get('/api/session', fn(Request $r) => ['authenticated'=>$r->session()->get('billing_auth',false)]);
Route::post('/api/login', function(Request $r) {
    $r->validate(['password'=>'required|string|max:255']);
    $password = (string) config('billing.access_password');
    abort_if($password === '', 503, 'Set BILLING_ACCESS_PASSWORD in your environment first.');
    abort_unless(hash_equals($password, $r->input('password')), 401, 'Incorrect access password.');
    $r->session()->regenerate(); $r->session()->put('billing_auth', true);
    return ['csrf'=>csrf_token()];
})->middleware('throttle:5,1');
Route::post('/api/logout', function(Request $r) {
    $r->session()->invalidate(); $r->session()->regenerateToken(); return ['csrf'=>csrf_token()];
});
Route::middleware(\App\Http\Middleware\BillingAccess::class)->prefix('api')->group(function() {
    Route::get('/overview', [BillingController::class,'overview']);
    Route::post('/products', [BillingController::class,'createProduct']);
    Route::put('/products/{product}', [BillingController::class,'updateProduct']);
    Route::post('/products/{product}/stock', [BillingController::class,'adjustStock']);
    Route::post('/invoices', [BillingController::class,'createInvoice']);
    Route::get('/invoices/{invoice}', [BillingController::class,'invoice']);
    Route::get('/reports', [BillingController::class,'report']);
    Route::get('/reports/export', [BillingController::class,'export']);
});
