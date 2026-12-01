<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use App\Models\Doctor;
use App\Models\Specialty;
use App\Models\City;
use App\Models\Clinic;
use App\Models\Address;
use App\Models\IndexedSymptom;
use App\Jobs\LogSearchJob;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use OpenAI\Laravel\Facades\OpenAI;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Services\Availability\AvailabilityQuery;
use App\Services\Availability\AvailabilityResolver;
use Carbon\Carbon;

class SearchController extends Controller
{
    public function __construct(private readonly AvailabilityResolver $availability)
    {
    }

    /**
     * Próximo turno libre de un conjunto de doctores (motor único de disponibilidad).
     * Si el motor falla se registra el error y la tarjeta muestra "Sin turnos", sin tumbar la búsqueda.
     */
    private function nextTurn(array $doctorIds, ?int $clinicId): ?Carbon
    {
        if (empty($doctorIds)) {
            return null;
        }

        try {
            $slot = $this->availability->nextSlot(new AvailabilityQuery($doctorIds, $clinicId));

            return $slot ? Carbon::instance($slot->start) : null;
        } catch (\Throwable $e) {
            Log::error('Búsqueda: falló el motor de disponibilidad', [
                'doctor_ids' => $doctorIds,
                'clinic_id'  => $clinicId,
                'error'      => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Genera el archivo dinámico sitemap.xml para la indexación de Google y Bing.
     */
    public function generateSitemap()
    {
        $doctors = Doctor::select(['id', 'slug', 'updated_at'])
            ->where('active', true)
            ->where('validation_status', 'approved')
            ->orderBy('updated_at', 'desc')
            ->get();

        $specialties = Specialty::where('status', true)->orderBy('name', 'asc')->get();

        // Solo clínicas visibles (aprobadas, activas y con el mínimo de médicos).
        $clinics = Clinic::listable()
            ->select(['clinics.id', 'clinics.slug', 'clinics.updated_at'])
            ->orderBy('clinics.updated_at', 'desc')
            ->get();

        $indexedSymptoms = IndexedSymptom::select(['id', 'slug', 'updated_at'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $sitemapContent = view('seo.sitemap', compact(
            'doctors',
            'specialties',
            'clinics',
            'indexedSymptoms'
        ))->render();

        return response($sitemapContent, 200, [
            'Content-Type'  => 'application/xml',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff'
        ]);
    }

    // slugsespecialidades: slugs antiguos (mal escritos) que ya no existen; se redirigen con 301 al correcto.
    private const OLD_SPECIALTY_SLUGS = [
        'fonoaudiilogia' => 'fonoaudiologia',
        'protologo'      => 'proctologo',
    ];

    private function redirectOldSpecialtySlug(Request $request)
    {
        $slug = $request->query('specialty');
        if ($request->isMethod('GET') && is_string($slug) && isset(self::OLD_SPECIALTY_SLUGS[$slug])) {
            $query = array_merge($request->query(), ['specialty' => self::OLD_SPECIALTY_SLUGS[$slug]]);

            return redirect()->to($request->url() . '?' . http_build_query($query), 301);
        }

        return null;
    }

    /**
     * Método privado asíncrono para despachar el log de búsqueda.
     * Guarda en la tabla 'search_logs' cada intento de búsqueda con especialidad, ciudad, país e IP.
     */
    private function trackSearchAsync(Request $request): void
    {
        $specialty = $request->input('specialty');
        $city = $request->input('city') ?: $request->input('city_name'); // metricabusquedas
        
        if (!empty($specialty)) {
            LogSearchJob::dispatch($specialty, $city, $request->ip(), (string) $request->userAgent(), $request->input('city_countryName'), (string) $request->header('Accept-Language', ''))->afterResponse();
        }
    }

    /**
     * Método privado para registrar búsqueda analítica de IA.
     */
    private function logAiTrackSearchAsync(Request $request, $specialty): void
    {
        $city = $request->input('city') ?: $request->input('city_name'); // metricabusquedas
        
        if (!empty($specialty)) {
            LogSearchJob::dispatch($specialty, $city, $request->ip(), (string) $request->userAgent(), $request->input('city_countryName'), (string) $request->header('Accept-Language', ''))->afterResponse();
        }
    }

    /**
     * Vista principal del buscador global híbrido.
     * 
     * 🔒 REFACTORIZACIÓN CRÍTICA:
     * 1. Agrupa por doctor/clínica ANTES de calcular disponibilidad
     * 2. Ordena $doctorIds para garantizar claves de caché deterministas
     * 3. Evita cálculos redundantes por cada sede del mismo profesional
     */
    public function index(Request $request)
    {
        if ($redirect = $this->redirectOldSpecialtySlug($request)) { // slugsespecialidades
            return $redirect;
        }

        $this->trackSearchAsync($request);
        
        $specialties = Specialty::where('status', true)->orderBy('name', 'asc')->get();
        $cities = City::where('state', true)->orderBy('name', 'asc')->get();
        $symptoms = IndexedSymptom::inRandomOrder()->limit(10)->pluck('search_query')->toArray();

        // 1. Consulta base unificada con Eager Loading estricto
        $searchQuery = Address::with([
            'city',
            'services',
            'doctor.user',
            'doctor.specialties',
            'doctor.addresses' => function ($query) {
                $query->where('status', true)->whereNull('deleted_at');
            },
            'doctor.addresses.services',
            'clinic.user',
            'clinic.doctors.specialties',
            'clinic.addresses' => function ($query) {
                $query->where('status', true)->whereNull('deleted_at');
            },
            'clinic.addresses.services'
        ])
        ->addSelect([
            'owner_plan_price' => function ($subQuery) {
                $subQuery->select('plans.price')
                    ->from('plans')
                    ->leftJoin('clinic_settings', 'plans.id', '=', 'clinic_settings.plan_id')
                    ->leftJoin('doctor_settings', 'plans.id', '=', 'doctor_settings.plan_id')
                    ->where(function ($query) {
                        $query->whereColumn('clinic_settings.clinic_id', 'addresses.clinic_id')
                              ->orWhereColumn('doctor_settings.doctor_id', 'addresses.doctor_id');
                    })->limit(1);
            },
            'owner_rating' => function ($subQuery) {
                $subQuery->selectRaw('COALESCE(clinics.rating, doctors.rating)')
                    ->from('addresses as addr')
                    ->leftJoin('clinics', 'clinics.id', '=', 'addr.clinic_id')
                    ->leftJoin('doctors', 'doctors.id', '=', 'addr.doctor_id')
                    ->whereColumn('addr.id', 'addresses.id')->limit(1);
            }
        ])
        ->where('addresses.status', true)
        ->whereNull('addresses.deleted_at')
        ->where(function ($query) {
            $query->where(function ($q1) {
                $q1->whereHas('clinic', fn ($q) => $q->listable());
            })->orWhere(function ($q2) {
                $q2->whereHas('doctor', function ($q) {
                    $q->where('active', true)->where('validation_status', 'approved');
                });
            });
        });

        // Filtro por Especialidad
        $searchQuery->when($request->specialty, function ($query) use ($request) {
            $query->where(function ($sub) use ($request) {
                $sub->whereHas('doctor.specialties', function ($q) use ($request) {
                    $q->where('specialties.slug', $request->specialty);
                })->orWhereHas('clinic', function ($clinic) use ($request) {
                    $clinic->whereHas('doctors', function ($doctor) use ($request) {
                        $doctor->where('clinic_doctor.status', 'approved')
                            ->where('doctors.validation_status', 'approved')
                            ->where('doctors.active', true)
                            ->whereHas('specialties', fn ($s) => $s->where('specialties.slug', $request->specialty));
                    });
                });
            });
        });

        $backupSearchQuery = clone $searchQuery;

        // Filtro por Ciudad
        $searchQuery->when($request->city_id, function ($query) use ($request) {
            // busquedavirtual: la sede virtual no tiene ciudad real; se ofrece en toda ciudad (después de las sedes físicas).
            $cityIds = \App\Support\CitySearch::ids((string) $request->city_id, $request->input('city_name'), $request->input('city_countryCode'));
            $countryIso = strtoupper(trim((string) $request->input('city_countryCode')));
            $query->where(function ($q) use ($cityIds, $countryIso) {
                $q->whereIn('addresses.city_id', $cityIds)
                  ->orWhere(function ($v) use ($countryIso) {
                      $v->where('addresses.type', 'virtual');
                      if ($countryIso !== '') {
                          $v->where(fn ($c) => $c->where('addresses.country_code', $countryIso)->orWhereNull('addresses.country_code'));
                      }
                  });
            });
        });

        $addresses = $searchQuery
            ->when($request->city_id, fn ($q) => $q->orderByRaw("CASE WHEN addresses.type = 'virtual' THEN 1 ELSE 0 END"))
            ->orderBy('owner_plan_price', 'desc')
            ->orderBy('owner_rating', 'desc')
            ->get();

        $showingSuggestions = false;
        $targetCity = $request->filled('city_name') ? $request->input('city_name') . ' - ' . $request->input('city_countryName') : 'Bogotá, Colombia';
        $targetSpecialty = $request->specialty ? Specialty::where('slug', $request->specialty)->first() : null;

        // Lógica de Fallback (Ciudad -> País -> Virtual)
        if ($request->city_id && !$addresses->contains(fn ($a) => $a->type !== 'virtual')) {
            $showingSuggestions = true;
            $addresses = $backupSearchQuery
                ->when($request->country_code, function ($query) use ($request) {
                    $query->where('addresses.country_code', $request->country_code);
                })
                ->orderBy('owner_plan_price', 'desc')
                ->orderBy('owner_rating', 'desc')
                ->limit(12)
                ->get();
        }

        // 🔍 ACCIÓN REQUERIDA: Validar si existe al menos una sede física en el pool final de resultados
        $physicalLocationsFound = $addresses->contains(function ($address) {
            return $address->type === 'physical' || $address->type !== 'virtual';
        });

        // 2. PROCESAMIENTO HÍBRIDO OPTIMIZADO
        $groupedResults = collect();

        foreach ($addresses as $address) {
            $isClinic = !is_null($address->clinic_id);

            if ($isClinic) {
                $clinic = $address->clinic;
                $uniqueKey = 'clinic_' . $clinic->id;

                // ✅ CORRECCIÓN: Si ya procesamos esta clínica, saltamos
                if ($groupedResults->has($uniqueKey)) {
                    continue;
                }

                $doctorsQuery = $clinic->doctors()
                    ->where('clinic_doctor.status', 'approved')
                    ->where('doctors.validation_status', 'approved')
                    ->where('doctors.active', true);
                if ($request->filled('specialty')) {
                    $doctorsQuery->whereHas('specialties', function ($q) use ($request) {
                        $q->where('specialties.slug', $request->specialty);
                    });
                }

                // ✅ CORRECCIÓN CRÍTICA: ORDENAR los IDs es OBLIGATORIO para claves de caché deterministas
                $doctorIds = $doctorsQuery->pluck('doctors.id')->toArray();
                sort($doctorIds);

                $specialistsCount = count($doctorIds);

                // ✅ CORRECCIÓN: Calcular disponibilidad UNA SOLA VEZ por clínica
                $backupTurn = $this->nextTurn($doctorIds, (int) $clinic->id);

                $groupedResults->put($uniqueKey, [
                    'type'        => 'clinic',
                    'id'          => $clinic->id,
                    'title'       => $clinic->user->name,
                    'slug'        => $clinic->slug,
                    'rating'      => $clinic->rating,
                    'badge_text'  => $specialistsCount > 0 ? "{$specialistsCount} Especialistas" : "Clínica",
                    'user'        => $clinic->user,
                    'model'       => $clinic,
                    'address_id'  => $request->city_id ? $address->id : null,
                    'subtitle'    => "{$address->name} • {$address->address}",
                    'next_turn'   => $backupTurn 
                        ? ($backupTurn->isToday() ? 'Hoy ' : '') . ucfirst($backupTurn->isoFormat('dddd D [de] MMMM — h:mm A')) 
                        : 'Sin turnos próximos disponibles'
                ]);

            } else {
                $doctor = $address->doctor;
                $uniqueKey = 'doctor_' . $doctor->id;

                // ✅ CORRECCIÓN: Si ya procesamos este doctor, saltamos
                if ($groupedResults->has($uniqueKey)) {
                    continue;
                }

                // ✅ CORRECCIÓN: Ordenar (aunque sea 1 elemento, mantiene consistencia)
                $doctorIds = [$doctor->id];
                sort($doctorIds);

                $rawLang = $doctor->languages;
                $decodedLang = is_array($rawLang) ? $rawLang : (json_decode($rawLang, true) ?? []);
                $langNames = ['co' => 'Colombia', 'es' => 'Español', 'en' => 'Inglés', 'pt' => 'Portugués', 'fr' => 'Francés', 'de' => 'Alemán'];
                $langFlags = ['co' => 'co', 'es' => 'es', 'en' => 'us', 'pt' => 'br', 'fr' => 'fr', 'de' => 'de', 'it' => 'it', 'zh' => 'cn', 'ar' => 'sa'];
                
                $languages = array_map(fn($code) => [
                    'code' => $code,
                    'name' => $langNames[$code] ?? strtoupper($code),
                    'flag' => $langFlags[$code] ?? 'un',
                ], $decodedLang);

                // ✅ CORRECCIÓN: Calcular disponibilidad UNA SOLA VEZ por doctor
                $backupTurn = $this->nextTurn($doctorIds, null);

                $groupedResults->put($uniqueKey, [
                    'type'              => 'doctor',
                    'id'                => $doctor->id,
                    'title'             => ($doctor->gender === 'female' ? 'Dra. ' : 'Dr. ') . ucfirst($doctor->user->name),
                    'slug'              => $doctor->slug,
                    'rating'            => $doctor->rating,
                    'badge_text'        => $targetSpecialty ? $targetSpecialty->name : ($doctor->specialties->first()->name ?? 'Consultorio Privado'),
                    'user'              => $doctor->user,
                    'model'             => $doctor,
                    'specialties_count' => $doctor->specialties->count(),
                    'languages'         => $languages,
                    'countryName'       => $doctor->country_name,
                    'country_code'      => $doctor->country_code,
                    'address_id'        => $request->city_id ? $address->id : null,
                    'subtitle'          => $address->type === 'virtual' ? 'Atención Online' : "{$address->name} • {$address->address}",
                    'next_turn'         => $backupTurn 
                        ? ($backupTurn->isToday() ? 'Hoy ' : '') . ucfirst($backupTurn->isoFormat('dddd D [de] MMMM — h:mm A')) 
                        : 'Sin turnos próximos disponibles'
                ]);
            }
        }

        // Badge "cerca de ti": solo si el visitante dio su ubicación (sesión). Va fuera del caché de turnos.
        $groupedResults = $this->withNearbyBadge($groupedResults, $request);

        // Paginación
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;
        $resultsPage = new LengthAwarePaginator(
            $groupedResults->values()->forPage($page, $perPage)->values(),
            $groupedResults->count(),
            $perPage,
            $page,
            ['path' => LengthAwarePaginator::resolveCurrentPath()]
        );
        $resultsPage->appends($request->all());

        return view('search.index', [
            'results'                => $resultsPage,
            'specialties'            => $specialties,
            'cities'                 => $cities,
            'symptoms'               => $symptoms,
            'showingSuggestions'     => $showingSuggestions,
            'targetCity'             => $targetCity,
            'targetSpecialty'        => $targetSpecialty,
            'expertName'             => 'especialistas',
            'hasPhysical'            => $addresses->contains('type', 'physical'),
            'hasVirtual'             => $addresses->contains('type', 'virtual'),
            'physicalLocationsFound' => $physicalLocationsFound,
        ]);
    }


    /**
     * Agrega 'near_km' y 'near_label' a los resultados cuya sede FÍSICA más cercana está a config('search_near.badge_km')
     * km o menos de la ubicación que el visitante dio (sesión). Sin ubicación válida no cambia nada.
     * Usa las sedes que ya vienen cargadas en $item['model']->addresses: no hace consultas extra.
     */
    private function withNearbyBadge(\Illuminate\Support\Collection $results, Request $request): \Illuminate\Support\Collection
    {
        $here = \App\Support\DeviceLocation::fromRequest($request);

        if ($here === null) {
            return $results;
        }

        $limit = (float) config('search_near.badge_km', 10);

        return $results->map(function ($item) use ($here, $limit) {
            $best = null;

            foreach (($item['model']->addresses ?? collect()) as $address) {
                if ($address->type !== 'physical' || $address->latitude === null || $address->longitude === null) {
                    continue;
                }

                $km = \App\Support\DeviceLocation::distanceKm($here['lat'], $here['lng'], (float) $address->latitude, (float) $address->longitude);

                if ($best === null || $km < $best) {
                    $best = $km;
                }
            }

            if ($best === null || $best > $limit) {
                return $item;
            }

            $item['near_km']    = round($best, 1);
            $item['near_label'] = $best < 1 ? 'menos de 1 km' : number_format($best, 1, ',', '.') . ' km';

            return $item;
        });
    }

    /**
     * Despacha los resultados de coincidencia exacta de criterios.
     */
    public function search(Request $request)
    {
        if ($redirect = $this->redirectOldSpecialtySlug($request)) { // slugsespecialidades
            return $redirect;
        }

        $request->validate([
            'specialty' => 'required',
        ], [
            'specialty.required' => 'Por favor, selecciona una especialidad.',
        ]);

        $specialties = Specialty::orderBy('name', 'asc')->get();
        $cities = City::orderBy('name', 'asc')->get();

        $doctors = Doctor::with([
            'user',
            'specialties',
            'addresses' => function ($query) use ($request) {
                if ($request->filled('city')) {
                    $query->whereHas('city', function ($q) use ($request) {
                        $q->where('slug', $request->city);
                    });
                }
            },
            'addresses.city',
            'addresses.services',
            'clinics' => fn ($query) => $query->listable()->wherePivot('status', 'approved'),
            'clinics.addresses.city',
            'clinics.addresses.services'
        ])
        ->where('active', true)
        ->where('validation_status', 'approved')
        ->when($request->specialty, function ($query) use ($request) {
            $query->whereHas('specialties', function ($q) use ($request) {
                $q->where('slug', $request->specialty);
            });
        })
        ->when($request->city, function ($query) use ($request) {
            $query->where(function($mainQuery) use ($request) {
                $mainQuery->whereHas('addresses.city', function ($q) use ($request) {
                    $q->where('slug', $request->city);
                })->orWhereHas('clinics', function ($clinic) use ($request) {
                    $clinic->listable()
                        ->wherePivot('status', 'approved')
                        ->whereHas('addresses.city', fn ($q) => $q->where('slug', $request->city));
                });
            });
        })
        ->paginate(10);

        $doctors->appends($request->all());

        return view('search.search-results', compact('doctors', 'specialties', 'cities'));
    }

    /**
     * Muestra la vista de búsqueda interactiva por sintomatología.
     */
    public function searchSymptomView(Request $request)
    {
        return view('search.search-symptom');
    }

    /**
     * Búsqueda por síntomas con triage de IA.
     */
    public function searchBySymptom(Request $request): JsonResponse
    {
        $rawSymptom = (string) $request->input('symptom', '');
        $queryStr = \App\Services\SymptomSearch\SymptomText::clean($rawSymptom);

        // Vacío, muy corto o sin letras («???», números, emojis): respuesta amable, sin llamar a la IA ni guardar nada.
        if (mb_strlen($queryStr) < 3 || !\App\Services\SymptomSearch\SymptomText::hasLetters($queryStr)) {
            return \App\Services\SymptomSearch\SymptomGuard::notSymptom();
        }

        $specialtiesMap = Specialty::pluck('id', 'name')->toArray();
        $stringEspecialidades = implode(', ', array_keys($specialtiesMap));
        $sintomaClave = 'triage_' . (Str::slug($queryStr) ?: md5($queryStr));

        try {
            // 1. Caché (solo se guarda si la IA respondió correctamente)
            $triage = Cache::get($sintomaClave);
            if (!$triage) {
                // Límite de búsquedas NUEVAS por IP (las respondidas desde la caché no cuentan).
                if ($limited = \App\Services\SymptomSearch\SymptomGuard::limitAi($request)) {
                    return $limited;
                }

                $triage = $this->callAiTriage($queryStr, $stringEspecialidades);

                // La IA decide si el texto es un síntoma. Si no lo es: mensaje amable, no se guarda ni se publica nada.
                if (is_array($triage) && !\App\Services\SymptomSearch\SymptomText::isSymptom($triage)) {
                    Cache::put($sintomaClave, ['es_sintoma' => false], now()->addHours(24));
                    return \App\Services\SymptomSearch\SymptomGuard::notSymptom();
                }

                $this->validateTriageResponse($triage, $queryStr);
                $triage = \App\Services\SymptomSearch\SymptomText::normalize($triage);

                // La especialidad debe existir en el catálogo; si no, medicina general.
                $slugsValidos = Specialty::pluck('name', 'slug')->all();
                if (!isset($slugsValidos[$triage['especialidad_slug']])) {
                    $fallback = isset($slugsValidos['medicina-general']) ? 'medicina-general' : (string) array_key_first($slugsValidos);
                    $triage['especialidad_slug']     = $fallback;
                    $triage['especialidad_correcta'] = $slugsValidos[$fallback] ?? $triage['especialidad_correcta'];
                }

                Cache::put($sintomaClave, $triage, now()->addHours(24));
            } elseif (($triage['es_sintoma'] ?? true) !== true) {
                return \App\Services\SymptomSearch\SymptomGuard::notSymptom();
            }

            // 2. Indexación SEO
            $slugSintoma = Str::slug($queryStr);
            $specialtyId = $specialtiesMap[$triage['especialidad_correcta']] ?? null;
            
            // Solo se publica una página si la IA confirmó que es un síntoma, no es sensible y el texto es corto y limpio.
            if (\App\Services\SymptomSearch\SymptomText::publishable($rawSymptom, $queryStr, $triage, $slugSintoma)) {
                IndexedSymptom::firstOrCreate(
                    ['slug' => $slugSintoma],
                    [
                        'search_query'    => $queryStr,
                        'specialty_id'    => $specialtyId,
                        'seo_title'       => $triage['seo_title'],
                        'seo_description' => $triage['seo_description'],
                        'urgency_level'   => $triage['urgencia'],
                        'ai_advice'       => $triage['consejo'],
                    ]
                );
            }

            // 3. Médicos y clínicas disponibles
            $medicos = Doctor::with([
                'user',
                'specialties',
                'addresses.city',
                'addresses.services',
            ])
            ->where('active', true)
            ->where('validation_status', 'approved')
            ->whereHas('specialties', fn($q) => $q->where('slug', $triage['especialidad_slug']))
            ->take(4)
            ->get()
            ->map(fn($d) => array_merge($d->toArray(), ['result_type' => 'doctor']));

            $clinicas = Clinic::with([
                'user',
                'doctors.specialties',
                'addresses.city',
                'addresses.services',
            ])
            ->listable()
            ->whereHas('doctors', function ($doctor) use ($triage) {
                $doctor->where('clinic_doctor.status', 'approved')
                    ->where('doctors.validation_status', 'approved')
                    ->where('doctors.active', true)
                    ->whereHas('specialties', fn ($q) => $q->where('slug', $triage['especialidad_slug']));
            })
            ->take(2)
            ->get()
            ->map(fn($c) => array_merge($c->toArray(), ['result_type' => 'clinic']));

            $results = $medicos->concat($clinicas)->values();

            $this->logAiTrackSearchAsync($request, $triage['especialidad_slug']);

            // 4. Respuesta con keys en inglés para el frontend
            return response()->json([
                'success'       => true,
                'triage'        => [
                    'advice'          => $triage['consejo'],
                    'urgency'         => $triage['urgencia'],
                    'specialty_name'  => $triage['especialidad_correcta'],
                    'specialty_slug'  => $triage['especialidad_slug'],
                    'seo_title'       => $triage['seo_title'],
                    'seo_description' => $triage['seo_description'],
                ],
                'medicos_count' => $medicos->count(),
                'results'       => $results,
            ]);
        } catch (\Exception $e) {
            Log::error("Fallo crítico en el motor de triage por IA: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'mensaje' => 'No pudimos procesar tu diagnóstico por síntomas en este momento. Por favor, selecciona una especialidad manualmente.',
                'doctors' => []
            ], 500);
        }
    }

    // =========================================================================
    // MÉTODOS PRIVADOS DE SOPORTE PARA IA
    // =========================================================================

    private function callAiTriage(string $queryStr, string $especialidades): array
    {
        try {
            return $this->callOpenAi($queryStr, $especialidades);
        } catch (\Exception $e) {
            Log::warning("OpenAI falló, activando fallback a DeepSeek: " . $e->getMessage());
            return $this->callDeepSeek($queryStr, $especialidades);
        }
    }

    private function callOpenAi(string $queryStr, string $especialidades): array
    {
        $response = OpenAI::chat()->create([
            'model'       => config('services.openai.vision_model'),
            'temperature' => 0.2,
            'max_tokens'  => 500,
            'messages'    => [
                ['role' => 'system', 'content' => \App\Services\SymptomSearch\SymptomText::systemPrompt($especialidades)],
                ['role' => 'user',   'content' => \App\Services\SymptomSearch\SymptomText::userMessage($queryStr)],
            ],
            'response_format' => [
                'type'        => 'json_schema',
                'json_schema' => [
                    'name'   => 'triage_medico_saas',
                    'strict' => true,
                    'schema' => $this->triageJsonSchema(),
                ],
            ],
        ]);

        return json_decode($response->choices[0]->message->content, true);
    }

    private function callDeepSeek(string $queryStr, string $especialidades): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.deepseek.key'),
            'Content-Type'  => 'application/json',
        ])->post(config('services.deepseek.url'), [
            'model'    => config('services.deepseek.vision_model'),
            'messages' => [
                ['role' => 'system', 'content' => \App\Services\SymptomSearch\SymptomText::systemPrompt($especialidades) . "\nResponde SOLO en JSON válido, sin bloques de código ni explicaciones."],
                ['role' => 'user',   'content' => \App\Services\SymptomSearch\SymptomText::userMessage($queryStr) . "\nCampos del JSON: es_sintoma (boolean), tema_sensible (boolean), especialidad_correcta, especialidad_slug, urgencia (Alta|Media|Baja), consejo, seo_title, seo_description."],
            ],
            'temperature' => 0.3,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException("DeepSeek también falló: " . $response->body());
        }

        $content = $response->json('choices.0.message.content');
        $content = preg_replace('/^```json\s*/i', '', trim($content));
        $content = preg_replace('/```$/', '', trim($content));

        return json_decode($content, true);
    }

    private function validateTriageResponse(?array $triage, string $queryStr): void
    {
        $required = ['especialidad_correcta', 'especialidad_slug', 'urgencia', 'consejo', 'seo_title', 'seo_description'];
        
        if (!is_array($triage)) {
            throw new \RuntimeException("La IA devolvió una respuesta no parseable para el síntoma: '{$queryStr}'");
        }

        foreach ($required as $field) {
            if (empty($triage[$field])) {
                throw new \RuntimeException("Campo requerido '{$field}' ausente en respuesta de IA para: '{$queryStr}'");
            }
        }
    }

    private function triageJsonSchema(): array
    {
        return \App\Services\SymptomSearch\SymptomText::schema();
    }

    /**
     * Guarda la ubicación del dispositivo en la sesión.
     */
    public function saveDeviceLocationToSession(Request $request)
    {
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');

        if (!is_numeric($latitude) || !is_numeric($longitude) || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
            return response()->json(['error' => 'Ubicación inválida'], 400);
        }

        session([
            'device_location' => [
                'latitude' => (float) $latitude,
                'longitude' => (float) $longitude,
                'saved_at' => now(),
            ]
        ]);


        return response()->json(['success' => true, 'message' => 'Ubicación guardada']);
    }
}