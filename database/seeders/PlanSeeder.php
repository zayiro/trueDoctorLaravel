<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Catálogo INICIAL de planes de OpenDoctor (precio por 12 meses en los planes de pago).
 *
 * Solo CREA los planes que faltan, por slug. Nunca modifica uno que ya existe: desde que los planes
 * se editan en el panel (/administrator/plans), la base de datos es la fuente de la verdad y un
 * `db:seed` no debe revertir precios ni topes. Para cambiar un valor de un plan existente, usa el panel.
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalog() as $data) {
            Plan::firstOrCreate(['slug' => $data['slug']], $data);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function catalog(): array
    {
        // Lo que se repite entre planes (topes de forma de cada publicación) va una sola vez.
        $shape = ['max_photos_per_publication' => 6, 'max_videos_per_publication' => 1, 'max_video_seconds' => 90, 'max_image_mb' => 5, 'max_video_mb' => 30];

        return [
            $shape + [
                'name' => 'Plan Esencial', 'slug' => 'esencial', 'plan' => 'free', 'applicable_role' => 'doctor',
                'max_addresses' => 0, 'max_services' => 15, 'max_doctors' => 1, 'max_appointments_per_year' => 50,
                'can_search_patients' => false, 'can_see_whatsapp_contact_button' => false, 'max_patients_list' => 20,
                'max_gallery_files' => 5, 'max_gallery_videos' => 2,
                'max_publications_per_month' => 2, 'max_publication_videos_per_month' => 0,
                'can_export_history' => false, 'has_telemedicine' => true, 'ai_scribe_enabled' => false, 'ai_scribe_requires_online_payment' => true,
                'price' => 0, 'duration_days' => 30, 'active' => true, // gratis: no vence
            ],
            $shape + [
                'name' => 'Plan Gold', 'slug' => 'gold', 'plan' => 'gold', 'applicable_role' => 'doctor',
                'max_addresses' => 4, 'max_services' => 80, 'max_doctors' => 1, 'max_appointments_per_year' => 9999,
                'can_search_patients' => true, 'can_see_whatsapp_contact_button' => true, 'max_patients_list' => 10000,
                'max_gallery_files' => 20, 'max_gallery_videos' => 2,
                'max_publications_per_month' => 10, 'max_publication_videos_per_month' => 4,
                'can_export_history' => true, 'has_telemedicine' => true, 'ai_scribe_enabled' => true, 'ai_scribe_requires_online_payment' => true,
                'price' => 950000, 'duration_days' => 365, 'active' => true, // 12 meses
            ],
            $shape + [
                'name' => 'Plan Clínica Esencial', 'slug' => 'clinic_free', 'plan' => 'clinic_free', 'applicable_role' => 'clinic',
                'max_addresses' => 0, // sin sedes físicas; la sede virtual no cuenta
                'max_services' => 10, 'max_doctors' => 3, 'max_appointments_per_year' => 200,
                'can_search_patients' => false, 'can_see_whatsapp_contact_button' => false, 'max_patients_list' => 100,
                'max_gallery_files' => 5, 'max_gallery_videos' => 2,
                'max_publications_per_month' => 2, 'max_publication_videos_per_month' => 0,
                'can_export_history' => false, 'has_telemedicine' => true, 'ai_scribe_enabled' => false, 'ai_scribe_requires_online_payment' => true,
                'price' => 0, 'duration_days' => 30, 'active' => true, // gratis: no vence
            ],
            $shape + [
                'name' => 'Plan Clínica Gold', 'slug' => 'clinic_gold', 'plan' => 'clinic_gold', 'applicable_role' => 'clinic',
                'max_addresses' => 15, 'max_services' => 100, 'max_doctors' => 25, 'max_appointments_per_year' => 99999,
                'can_search_patients' => true, 'can_see_whatsapp_contact_button' => true, 'max_patients_list' => 50000,
                'max_gallery_files' => 20, 'max_gallery_videos' => 2,
                'max_publications_per_month' => 10, 'max_publication_videos_per_month' => 4,
                'can_export_history' => true, 'has_telemedicine' => true, 'ai_scribe_enabled' => true, 'ai_scribe_requires_online_payment' => true,
                'price' => 1500000, 'duration_days' => 365, 'active' => true, // 12 meses
            ],
        ];
    }
}
