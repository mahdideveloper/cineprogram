<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Inertia\Inertia;
use Inertia\Response;

/** Public sales site. Plans and prices come from the database (edited in the super admin panel). */
class SiteController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('Site/Home', [
            'plans' => Plan::where('is_public', true)->orderBy('sort')->get(['id', 'key', 'title', 'tagline', 'price_monthly', 'price_yearly', 'trial_days', 'features', 'is_highlighted', 'limits']),
        ]);
    }
}
