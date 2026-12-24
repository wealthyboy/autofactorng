<?php

namespace App\Http\Middleware;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;

class HolidayStorefrontClosure
{
    private const TIMEZONE = 'Africa/Lagos';
    private const REOPENS_AT = '2027-01-05 00:00:00';
    private const NO_CACHE = ['Cache-Control' => 'no-store, private'];

    public function handle(Request $request, Closure $next)
    {
        $reopensAt = CarbonImmutable::parse(self::REOPENS_AT, self::TIMEZONE);

        if (CarbonImmutable::now(self::TIMEZONE)->greaterThanOrEqualTo($reopensAt)) {
            return $next($request);
        }

        if ($request->is('login', 'logout', 'admin', 'admin/*')) {
            return $next($request);
        }

        // Let existing payment confirmations, deploys, and stock feeds finish.
        if ($request->isMethod('POST') && $request->is(
            'webhook/payment', 'webhook/payment/zilla', 'webhook/github', 'api/stock-snapshots'
        )) {
            return $next($request);
        }

        if ($request->is('/') && in_array($request->method(), ['GET', 'HEAD'], true)) {
            return response()->view('holiday-closure', ['reopensAt' => $reopensAt], 200, self::NO_CACHE);
        }

        $status = in_array($request->method(), ['GET', 'HEAD'], true) ? 302 : 303;

        return redirect('/', $status, self::NO_CACHE);
    }
}
