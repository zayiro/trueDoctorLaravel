<?php

namespace App\Support\Tour;

/**
 * ÚNICA fuente del recorrido guiado (/tour): qué pantallas se muestran, en qué orden y con qué texto.
 * La página solo pinta lo que entrega esta clase; para agregar o quitar una pantalla se edita aquí.
 * Las imágenes viven en public/images/tour y usan datos ficticios (ningún paciente real).
 */
final class TourSteps
{
    public const IMAGE_DIR = 'images/tour';

    /** @return array<string, array{label:string, title:string, intro:string, steps:array<int, array{key:string, title:string, text:string, image:?string, alt:string}>, extras:array<int, string>}> */
    public static function audiences(): array
    {
        return [
            'doctor' => [
                'label' => 'Soy médico',
                'title' => 'Tu consultorio completo, en un solo lugar',
                'intro' => 'Recorre OpenDoctor como lo vería un médico: desde que el paciente reserva hasta la nota clínica y el certificado.',
                'steps' => [
                    self::step('reserva', 'Tus pacientes reservan solos, a cualquier hora', 'Tu perfil público muestra tus sedes, servicios, precios y horarios disponibles en tiempo real. El paciente elige sede, servicio y hora, sin llamadas ni mensajes de ida y vuelta.', 'tour-reserva.jpg', 'Página pública de reserva con servicio, precio y horarios disponibles'),
                    self::step('agenda', 'Tu agenda, siempre al día', 'Ves tus próximas citas por sede, con el paciente, el servicio y el estado. Desde «Acciones» gestionas cada cita y contactas al paciente en un clic.', 'tour-agenda.jpg', 'Agenda médica con las próximas citas confirmadas'),
                    self::step('messages', 'Mensajes con tus pacientes', 'Responde dudas entre consultas desde un chat dentro de la plataforma, con aviso de mensajes nuevos.', 'tour-mensajes.jpg', 'Conversación entre una médica y una paciente'),
                    self::step('patients', 'Tus pacientes, ordenados', 'Un directorio con todos los pacientes que has atendido, su última cita y la próxima. Búscalos por nombre, correo o documento.', 'tour-pacientes.jpg', 'Directorio de pacientes con última y próxima cita'),
                    self::step('record', 'Historia clínica del paciente', 'Datos de identificación, alergias, condiciones permanentes, medicamentos y antecedentes, a la vista antes de entrar a la consulta.', 'tour-historia.jpg', 'Encabezado de la historia clínica de un paciente de ejemplo'),
                    self::step('soap', 'Notas clínicas SOAP con diagnóstico CIE-10', 'Redacta la nota de cada consulta en formato SOAP, con búsqueda de diagnósticos CIE-10. Quedan guardadas en la historia del paciente.', 'tour-nota-soap.jpg', 'Nota clínica en formato SOAP con diagnóstico CIE-10'),
                    self::step('scribe', 'Escriba con IA: menos tiempo escribiendo', 'Graba la consulta o dicta, y la IA te propone la nota. Tú la revisas, la ajustas y la firmas: la IA nunca firma por ti.', 'tour-escriba-ia.jpg', 'Asistente de IA para grabar la consulta o dictar la nota'),
                    self::step('certificates', 'Certificados con firma electrónica y QR', 'Emite constancias de asistencia, certificados médicos e incapacidades con tu firma electrónica. Cada documento lleva un código y un QR para que quien lo reciba pueda verificarlo.', 'tour-certificados.jpg', 'Panel para emitir constancia, certificado médico e incapacidad'),
                    self::step('publications', 'Publica y gana visibilidad', 'Tus publicaciones se revisan antes de salir, tienen su propia página y ayudan a que más pacientes te encuentren. Disponible con tu registro verificado en ReTHUS.', 'tour-publicaciones.jpg', 'Listado de publicaciones de una médica'),
                ],
                'extras' => ['Telemedicina con sala de video integrada', 'Pagos en línea con liquidación semanal', 'Galería y perfil público con tus datos'],
            ],
            'clinic' => [
                'label' => 'Soy clínica',
                'title' => 'Toda tu clínica y tu equipo médico, organizados',
                'intro' => 'OpenDoctor también está pensado para clínicas y centros médicos: un panel para el equipo, las sedes y las citas.',
                'steps' => [
                    self::step('team', 'Tu equipo médico', 'Vincula a tus médicos y administra quién atiende en tu clínica.', null, ''),
                    self::step('sites', 'Sedes y horarios', 'Configura tus sedes y los horarios de atención de cada una.', null, ''),
                    self::step('appointments', 'Citas de todo el equipo', 'Consulta y organiza las citas de tus médicos desde una sola agenda.', null, ''),
                    self::step('clinic_patients', 'Pacientes de la clínica', 'Un directorio con los pacientes atendidos en tu clínica.', null, ''),
                    self::step('clinic_payouts', 'Liquidaciones claras', 'Revisa lo que te corresponde por las citas pagadas en línea.', null, ''),
                ],
                'extras' => [],
            ],
        ];
    }

    public static function imageUrl(?string $file): ?string
    {
        if (!$file || !is_file(public_path(self::IMAGE_DIR . '/' . $file))) {
            return null;
        }

        return asset(self::IMAGE_DIR . '/' . $file);
    }

    /** @return array{key:string, title:string, text:string, image:?string, alt:string} */
    private static function step(string $key, string $title, string $text, ?string $image, string $alt): array
    {
        return compact('key', 'title', 'text', 'image', 'alt');
    }
}
