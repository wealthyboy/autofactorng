<?php

namespace App\Http\ViewComposer;

use App\Http\Helper;
use App\Models\User;
use Illuminate\View\View;

use Auth;
use App\Models\Information;
use App\Models\Category;
use App\Models\Setting;
use App\Models\Promo;


use Illuminate\Support\Facades\Cache;

class   NavComposer
{


	public function compose(View $view)
	{
        // The standalone holiday notice does not use storefront navigation or promo data.
        if ($view->name() === 'holiday-closure') {
            return;
        }

        $global_categories = Cache::remember('global_categories', now()->addMinutes(30), function () {
            return Category::parents('sort_order', 'desc')->get();
        });

        // Cache footer info for 30 minutes
        $footer_info = Cache::remember('footer_info', now()->addMinutes(30), function () {
            return Information::with('children')->parents()->get();
        });

        // Promo visibility must reflect Admin immediately.
        // Do not cache this tiny query: a disabled offer must disappear on the
        // very next storefront request without relying on cache invalidation.
        $global_promo = Promo::query()
            ->where('is_active', 1)
            ->latest('updated_at')
            ->first();

        // Cache settings for 5 minutes (shorter in case it changes often)
        $system_settings = Cache::remember('system_settings', now()->addMinutes(5), function () {
            return Setting::first();
        });

        $yrs = json_encode(Helper::years());

        $user = auth()->check() ? auth()->user() : 0000;

        $view->with([
            'footer_info' => $footer_info,
            'global_categories' => $global_categories,
            'system_settings' => $system_settings,
            'global_promo' => $global_promo,
            'yrs' => $yrs,
            'user' => $user
        ]);		
	}
}
