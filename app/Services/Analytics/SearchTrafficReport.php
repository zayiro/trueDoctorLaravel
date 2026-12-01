<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Resumen de las búsquedas internas (tabla search_logs) para el panel de Analytics:
 * cuántas son de personas, sospechosas o robots, y desde qué dispositivo buscan las personas.
 */
final class SearchTrafficReport
{
    /** @return array{total:int, traffic:array<string,int>, devices:array<string,int>, top_countries:array<int,array{name:string,n:int}>, top_agents:array<int,array{name:string,n:int}>} */
    public function summary(Carbon $from, Carbon $to): array
    {
        $base = fn () => DB::table('search_logs')->whereBetween('created_at', [$from, $to]);

        $traffic = ['person' => 0, 'suspect' => 0, 'bot' => 0, 'unknown' => 0];
        foreach ($base()->selectRaw('traffic, count(*) as n')->groupBy('traffic')->get() as $r) {
            $traffic[(string) $r->traffic] = ($traffic[(string) $r->traffic] ?? 0) + (int) $r->n;
        }

        $devices = ['desktop' => 0, 'mobile' => 0, 'tablet' => 0];
        foreach ($base()->where('traffic', 'person')->whereIn('device', array_keys($devices))->selectRaw('device, count(*) as n')->groupBy('device')->get() as $r) {
            $devices[(string) $r->device] = (int) $r->n;
        }

        $flagged = fn () => $base()->whereIn('traffic', ['bot', 'suspect']);

        $countries = $flagged()->selectRaw('country as name, count(*) as n')->groupBy('country')->orderByDesc('n')->limit(5)->get()
            ->map(fn ($r) => ['name' => (string) $r->name, 'n' => (int) $r->n])->all();

        $agents = $flagged()->whereNotNull('user_agent')->selectRaw('substr(user_agent, 1, 70) as name, count(*) as n')->groupBy('name')->orderByDesc('n')->limit(5)->get()
            ->map(fn ($r) => ['name' => (string) $r->name, 'n' => (int) $r->n])->all();

        return [
            'total' => (int) array_sum($traffic),
            'traffic' => $traffic,
            'devices' => $devices,
            'top_countries' => $countries,
            'top_agents' => $agents,
        ];
    }
}
