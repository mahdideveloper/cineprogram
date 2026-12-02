<?php

namespace App\Services\Scheduling;

use App\Models\Project;
use App\Models\Scene;

/**
 * Pulls scene headings out of a plain-text / Fountain script.
 * Recognises Persian headings ("۱. داخلی - خانه - روز", "سکانس ۱۲ ...") and
 * English sluglines ("INT. HOUSE - NIGHT"). Existing scene numbers are left alone.
 */
class ScriptParser
{
    public function parse(string $text): array
    {
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $text = str_replace($fa, range(0, 9), $text);
        $scenes = [];
        $current = null;
        $n = 0;
        foreach (preg_split('/\R/u', $text) as $line) {
            $t = trim($line);
            if ($t === '') {
                continue;
            }
            if (preg_match('/^(?:سکانس\s*)?(\d+[A-Za-z]?)?[\.\-\s]*(داخلی|خارجی|داخلی\/خارجی|INT\.?|EXT\.?|INT\.?\/EXT\.?|I\/E)[\s\.\-–]+(.+)$/iu', $t, $m)) {
                $n++;
                $heading = trim(preg_replace('/[\-–]\s*(روز|شب|سحر|غروب|DAY|NIGHT|DAWN|DUSK)\s*$/iu', '', $m[3]));
                $tod = preg_match('/(شب|NIGHT)\s*$/iu', $m[3]) ? 'night' : (preg_match('/(سحر|DAWN)\s*$/iu', $m[3]) ? 'dawn' : (preg_match('/(غروب|DUSK)\s*$/iu', $m[3]) ? 'dusk' : 'day'));
                $ie = preg_match('/^(داخلی\/خارجی|INT\.?\/EXT|I\/E)/iu', $m[2]) ? 'int_ext' : (preg_match('/^(خارجی|EXT)/iu', $m[2]) ? 'ext' : 'int');
                $scenes[] = $current = ['number' => $m[1] ?: (string) $n, 'heading' => trim($heading, ' .-–'), 'int_ext' => $ie, 'day_night' => $tod, 'lines' => 0];

                continue;
            }
            if ($current !== null) {
                $scenes[count($scenes) - 1]['lines']++;
            }
        }

        // ~55 lines per page
        return array_map(fn ($s) => $s + ['pages' => round(max(0.125, $s['lines'] / 55) * 8) / 8], $scenes);
    }

    public function import(Project $project, string $text): int
    {
        $existing = $project->scenes()->pluck('number')->all();
        $sort = (int) $project->scenes()->max('sort');
        $added = 0;
        foreach ($this->parse($text) as $s) {
            if (in_array($s['number'], $existing, true)) {
                continue;
            }
            Scene::create(['tenant_id' => $project->tenant_id, 'project_id' => $project->id, 'number' => $s['number'], 'heading' => mb_substr($s['heading'], 0, 200), 'int_ext' => $s['int_ext'], 'day_night' => $s['day_night'], 'pages' => $s['pages'], 'sort' => ++$sort]);
            $added++;
        }

        return $added;
    }
}
