<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// publicaciones-base: publicaciones del médico, categorías (lista curada) y sus relaciones.
// Las fotos y videos de cada publicación viven en gallery_images (galleryable_type = App\Models\Publication).
return new class extends Migration
{
    /** Lista curada inicial (nombres amables, no son síntomas). Se puede editar en la tabla publication_categories. */
    private const CATEGORIES = [
        'Salud del corazón', 'Presión arterial', 'Diabetes y azúcar en sangre', 'Colesterol y grasas en sangre',
        'Peso y obesidad', 'Nutrición y alimentación', 'Actividad física y deporte', 'Sueño y descanso',
        'Salud mental y emocional', 'Estrés y ansiedad', 'Salud de la mujer', 'Embarazo y posparto',
        'Salud del hombre', 'Salud sexual y reproductiva', 'Pediatría y crecimiento', 'Adulto mayor',
        'Salud de la piel', 'Huesos, músculos y articulaciones', 'Dolor', 'Salud digestiva',
        'Salud respiratoria', 'Alergias', 'Salud de los ojos', 'Salud dental y bucal',
        'Oído, nariz y garganta', 'Vacunas y prevención', 'Chequeos y exámenes médicos', 'Enfermedades infecciosas',
        'Primeros auxilios', 'Telemedicina y cuidado en casa', 'Enfermedades crónicas',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('publication_categories')) {
            Schema::create('publication_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('slug', 80)->unique();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('publications')) {
            Schema::create('publications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('doctor_id')->constrained('doctors')->cascadeOnDelete();
                $table->string('title', 150);
                $table->string('slug', 190)->unique();
                $table->text('body');
                // pending (en revisión) | approved (publicada) | rejected | hidden (la ocultó el médico)
                $table->string('status', 20)->default('pending');
                $table->string('rejection_reason', 500)->nullable();
                $table->foreignId('reviewed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('published_at')->nullable();
                // Última vez que el médico cambió el título o el texto de una publicación ya aprobada.
                $table->timestamp('content_updated_at')->nullable();
                // true = el médico editó una publicación aprobada y el admin aún no la ha revisado (etiqueta «Editada»).
                $table->boolean('edited_needs_review')->default(false);
                // El médico confirmó que no muestra pacientes identificables sin su consentimiento.
                $table->timestamp('patient_consent_confirmed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'published_at']);
            });
        }

        if (! Schema::hasTable('publication_category_publication')) {
            Schema::create('publication_category_publication', function (Blueprint $table) {
                $table->foreignId('publication_id')->constrained('publications')->cascadeOnDelete();
                $table->foreignId('publication_category_id')->constrained('publication_categories')->cascadeOnDelete();
                $table->primary(['publication_id', 'publication_category_id'], 'pub_cat_pub_primary');
            });
        }

        if (! Schema::hasTable('publication_cie10_code')) {
            Schema::create('publication_cie10_code', function (Blueprint $table) {
                $table->foreignId('publication_id')->constrained('publications')->cascadeOnDelete();
                // Sin llave foránea hacia cie10_codes (catálogo importado): se valida al guardar en Publication::syncCie10().
                $table->unsignedBigInteger('cie10_code_id')->index();
                $table->primary(['publication_id', 'cie10_code_id'], 'pub_cie10_primary');
            });
        }

        // Categorías iniciales (solo las que no existan, así se puede repetir sin duplicar).
        foreach (self::CATEGORIES as $i => $name) {
            $slug = Str::slug($name);
            if (! DB::table('publication_categories')->where('slug', $slug)->exists()) {
                DB::table('publication_categories')->insert([
                    'name' => $name, 'slug' => $slug, 'sort_order' => ($i + 1) * 10, 'active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_cie10_code');
        Schema::dropIfExists('publication_category_publication');
        Schema::dropIfExists('publications');
        Schema::dropIfExists('publication_categories');
    }
};
