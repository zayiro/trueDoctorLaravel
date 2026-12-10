<?php

declare(strict_types=1);

namespace App\Sms;

use App\Mail\SmsOutageMail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Avisa por correo a los administradores cuando NINGÚN proveedor de SMS pudo enviar (saldo agotado, cuenta suspendida, llaves malas).
 * Como máximo un aviso cada `sms_outage_alert_hours` horas (tabla settings, por defecto 6): un fallo no llena el correo.
 * Nunca rompe el envío que lo llama.
 */
final class SmsOutageNotifier
{
    public const SETTING_HOURS = 'sms_outage_alert_hours';
    public const CACHE_KEY     = 'sms.outage_alert';

    /** Horas por defecto entre avisos si el ajuste no existe (único lugar donde está escrito; la pantalla de Configuración también lo usa). */
    public const DEFAULT_HOURS = 6;

    /** Horas mínimas entre dos avisos (tabla settings; único lugar donde se lee el ajuste). */
    public static function hours(): int
    {
        return max(1, (int) (Setting::get(self::SETTING_HOURS, self::DEFAULT_HOURS) ?? self::DEFAULT_HOURS));
    }

    /**
     * @param  string[] $providers proveedores que se intentaron
     * @return bool true si se envió el aviso ahora; false si ya se había avisado hace poco o no hay a quién avisar
     */
    public function notify(array $providers): bool
    {
        try {
            $hours = self::hours();

            if (!Cache::add(self::CACHE_KEY, now()->toIso8601String(), now()->addHours($hours))) {
                return false; // ya se avisó dentro de la ventana
            }

            $emails = User::where('role', 'admin')->whereNotNull('email')->pluck('email')->unique()->values()->all();
            if (!$emails) {
                Log::warning('sms.outage_no_admins');

                return false;
            }

            Log::error('sms.outage', ['providers' => $providers, 'notified_admins' => count($emails)]);
            foreach ($emails as $email) {
                Mail::to($email)->send(new SmsOutageMail($providers, $hours));
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning('sms.outage_alert_failed', ['message' => $e->getMessage()]);

            return false;
        }
    }
}
