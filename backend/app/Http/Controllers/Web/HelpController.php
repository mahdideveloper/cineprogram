<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** In-app guide: texts live in resources/js/lib/guide.js; unit structure comes from the real templates. */
class HelpController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $modules = config('unit_modules.modules');
        $byUnit = config('unit_modules.by_unit');

        return Inertia::render('Help/Index', [
            'topic' => $request->query('topic'),
            'units' => collect(config('film_units'))->map(fn ($u) => [
                'key' => $u['key'], 'title' => $u['title'], 'stages' => $u['stages'], 'color' => $u['color'], 'icon' => $u['icon'],
                'head' => $u['head'], 'groups' => $u['groups'],
                'modules' => collect($byUnit[$u['key']] ?? [])->mapWithKeys(fn ($k) => [$k => $modules[$k]['title'] ?? $k]),
            ])->values(),
        ]);
    }
}
