<?php

declare(strict_types=1);

namespace App\Services\SymptomSearch;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Respuestas amables y límite de búsquedas NUEVAS por IP (las que salen de la caché no cuentan). */
final class SymptomGuard
{
    public const AI_PER_HOUR = 15;

    public static function notSymptom(): JsonResponse
    {
        return response()->json(['success' => false, 'mensaje' => SymptomText::MSG_NOT_SYMPTOM, 'doctors' => []], 200);
    }

    public static function limitAi(Request $request): ?JsonResponse
    {
        try {
            $key = 'symptom-ai:' . $request->ip();
            if (RateLimiter::tooManyAttempts($key, self::AI_PER_HOUR)) {
                return response()->json(['success' => false, 'mensaje' => SymptomText::MSG_TOO_MANY, 'doctors' => []], 429);
            }
            RateLimiter::hit($key, 3600);
        } catch (\Throwable $e) {
            // Si la caché falla, no se bloquea a nadie.
        }

        return null;
    }
}
