<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class BillingAccess {
    public function handle(Request $request, Closure $next) {
        abort_unless($request->session()->get('billing_auth', false), 401, 'Please sign in.');
        return $next($request);
    }
}
