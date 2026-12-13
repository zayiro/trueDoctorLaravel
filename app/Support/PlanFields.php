<?php

namespace App\Support;

/**
 * Qué campos de un plan se pueden editar desde el panel del administrador, con su etiqueta, tipo y rango.
 * Es la única fuente: de aquí salen el formulario, la validación y los nombres de los avisos.
 * Quedan fuera a propósito `slug`, `plan` y `applicable_role`: el código y los pagos los usan como llaves.
 */
final class PlanFields
{
    /** Campos por grupo: clave => [etiqueta, tipo (text|money|int|bool), mínimo, máximo, ayuda]. */
    public static function groups(): array
    {
        return [
            'Precio y vigencia' => [
                'name'          => ['Nombre del plan', 'text', null, null, 'Es lo que ven los médicos y las clínicas.'],
                'price'         => ['Precio (COP)', 'money', 0, 99999999, 'Precio total del periodo. Un plan gratuito se queda en 0 y uno de pago no puede bajar a 0.'],
                'duration_days' => ['Duración del acceso (días)', 'int', 1, 3650, '30 = mensual · 365 = anual. Aplica a los pagos nuevos; los ya hechos conservan su vencimiento.'],
                'active'        => ['Plan activo (se ofrece en la página de planes)', 'bool', null, null, 'Si lo desactivas deja de ofrecerse; quienes ya lo tienen lo conservan.'],
            ],
            'Cupos de la cuenta' => [
                'max_addresses'             => ['Sedes físicas', 'int', 0, 1000, 'La sede virtual no cuenta.'],
                'max_services'              => ['Servicios', 'int', 0, 10000, null],
                'max_doctors'               => ['Especialistas (clínicas)', 'int', 1, 1000, 'En planes de médico va 1.'],
                'max_appointments_per_year' => ['Citas al año', 'int', 0, 10000000, null],
                'max_patients_list'         => ['Pacientes en la lista', 'int', 0, 10000000, null],
            ],
            'Galería del perfil' => [
                'max_gallery_files'  => ['Fotos y archivos en la galería', 'int', 0, 500, null],
                'max_gallery_videos' => ['Videos en la galería', 'int', 0, 50, null],
            ],
            'Publicaciones' => [
                'max_publications_per_month'       => ['Publicaciones al mes', 'int', 0, 1000, '0 = el plan no incluye publicaciones.'],
                'max_publication_videos_per_month' => ['Publicaciones con video al mes', 'int', 0, 1000, '0 = sin video.'],
                'max_photos_per_publication'       => ['Fotos por publicación', 'int', 0, 20, null],
                'max_videos_per_publication'       => ['Videos por publicación', 'int', 0, 5, null],
                'max_video_seconds'                => ['Duración máxima del video (segundos)', 'int', 5, 600, '90 = un minuto y medio.'],
            ],
            'Preguntas y respuestas' => [
                'max_profile_answers' => ['Respuestas visibles en la ficha pública', 'int', 0, 20, 'Cuántas respuestas del médico a preguntas de pacientes muestra su ficha (las más recientes). 0 = la ficha no muestra ese bloque.'],
            ],
            'Archivos que se suben' => [
                'max_image_mb' => ['Peso máximo de cada foto (MB)', 'int', 1, MediaSpecs::serverMaxMb(), 'Vale para la galería y las publicaciones.'],
                'max_video_mb' => ['Peso máximo de cada video (MB)', 'int', 1, MediaSpecs::serverMaxMb(), 'Tu servidor acepta hasta ' . MediaSpecs::serverMaxMb() . ' MB por archivo (upload_max_filesize); para ofrecer más hay que subir ese límite primero.'],
            ],
            'Funciones incluidas' => [
                'can_search_patients'             => ['Buscar pacientes', 'bool', null, null, null],
                'can_see_whatsapp_contact_button' => ['Ver el botón de contacto por WhatsApp', 'bool', null, null, null],
                'can_export_history'              => ['Exportar historias', 'bool', null, null, null],
                'has_telemedicine'                => ['Telemedicina', 'bool', null, null, null],
                'ai_scribe_enabled'               => ['Scribe IA (transcribe la consulta)', 'bool', null, null, null],
                'ai_scribe_monthly_minutes'       => ['Minutos de escriba al mes', 'int', 0, 100000, '0 = sin tope. Se cuentan los minutos de audio de las notas generadas en el mes calendario (hora de Bogotá). En un plan de médico es su cupo; en un plan de clínica es el cupo compartido de todos sus especialistas. Al agotarlo no se puede empezar otra grabación hasta el día 1; la que ya está en curso puede terminar. Solo cuenta si el plan incluye el escriba.'],
                'ai_scribe_requires_online_payment' => ['El escriba exige que la cita presencial esté pagada en línea', 'bool', null, null, 'Marcado: en citas presenciales el escriba solo se activa si el paciente pagó en línea (las virtuales ya se pagan en línea). Desmarcado: se activa en cualquier cita atendida con el sistema, y su costo de IA lo asumes tú. Solo cuenta si el plan incluye el escriba.'],
            ],
        ];
    }

    /** @return array<string, array> clave => definición, sin los grupos */
    public static function all(): array
    {
        return array_merge(...array_values(self::groups()));
    }

    /** @return string[] */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /** @return string[] */
    public static function booleanKeys(): array
    {
        return array_keys(array_filter(self::all(), fn ($f) => $f[1] === 'bool'));
    }

    /** Reglas de validación de todo el formulario. */
    public static function rules(): array
    {
        $rules = [];
        foreach (self::all() as $key => [$label, $type, $min, $max]) {
            $rules[$key] = match ($type) {
                'text'  => ['required', 'string', 'max:255'],
                'money' => ['required', 'numeric', 'min:' . $min, 'max:' . $max],
                'int'   => ['required', 'integer', 'min:' . $min, 'max:' . $max],
                default => ['nullable', 'boolean'],
            };
        }

        return $rules;
    }

    /** Nombres en español para los avisos de validación. */
    public static function attributes(): array
    {
        return array_map(fn ($f) => mb_strtolower($f[0]), self::all());
    }
}
