<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class PreventDuplicateOfflineOrder
{
    public function handle(Request $request, Closure $next)
    {
        $request->validate(['_submission_id' => ['nullable', 'uuid']]);
        // A form token identifies one submission, without blocking a fresh order for the same customer.
        $token = $request->input('_submission_id');
        $identity = $token ?: json_encode($request->except('_token', 'submit'));
        $key = 'offline-order-submission:' . hash('sha256', $request->user()->id . ':' . $identity);
        if (! Cache::add($key, true, $token ? 86400 : 60)) {
            return redirect()->route('admin.orders.index')
                ->with('success', 'This order has already been submitted or is being processed. Please check the order list.');
        }

        try {
            return $next($request);
        } catch (ValidationException $exception) {
            Cache::forget($key);
            throw $exception;
        }
        // Keep the reservation on unexpected failures: the order or email may already exist.
    }
}
