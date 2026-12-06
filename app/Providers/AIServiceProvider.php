<?php

namespace App\Providers;

use App\Services\AI\AiRegistry;
use App\Services\AI\Contracts\AIScribeDriver;
use App\Services\AI\Contracts\AITranscriptionDriver;
use App\Services\AI\Drivers\DeepSeekDriver;
use App\Services\AI\TranscriptionManager;
use Illuminate\Support\ServiceProvider;

class AIServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Qué proveedor y qué modelo se usan lo deciden las tablas ai_providers / ai_scribe_settings (AiRegistry).
        $this->app->bind(AITranscriptionDriver::class, fn ($app) => $app->make(TranscriptionManager::class)->driver());

        $this->app->bind(AIScribeDriver::class, function ($app) {
            $driver = AiRegistry::structuringProvider();

            if (! AiRegistry::isEnabled($driver)) {
                throw new \RuntimeException("Estructuración: el proveedor «{$driver}» no existe o está desactivado.");
            }

            return match ($driver) {
                'deepseek' => new DeepSeekDriver(
                    apiKey: (string) config('ai.scribe.deepseek.api_key'),
                    model: AiRegistry::structuringModel(),
                ),
                // Si más adelante quieres usar OpenAI también para estructurar
                // (no para visión), agregar aquí un OpenAIScribeDriver análogo.
                default => throw new \InvalidArgumentException("Driver de estructuración no soportado: {$driver}"),
            };
        });
    }

    public function boot(): void
    {
        // Detecta "sin crédito" de los proveedores de IA sin tocar los drivers (ver AiCreditMonitor).
        \App\Services\AI\AiCreditMonitor::listen();
    }
}
