<?php

// publicaciones-panel: validación del formulario de una publicación (crear y editar). Los archivos los revisa MediaUploadService.
namespace App\Http\Requests;

use App\Support\PublicationRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class PublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'doctor' && $this->user()->doctor !== null;
    }

    public function rules(): array
    {
        return [
            'title'            => ['required', 'string', 'min:' . PublicationRules::TITLE_MIN, 'max:' . PublicationRules::TITLE_MAX],
            'body'             => ['required', 'string', 'min:' . PublicationRules::BODY_MIN, 'max:' . PublicationRules::BODY_MAX],
            'category_ids'     => ['required', 'array', 'min:' . PublicationRules::CATEGORIES_MIN, 'max:' . PublicationRules::CATEGORIES_MAX],
            'category_ids.*'   => ['integer', 'distinct', Rule::exists('publication_categories', 'id')->where('active', true)],
            'cie10_ids'        => ['nullable', 'array', 'max:' . PublicationRules::CIE10_MAX],
            'cie10_ids.*'      => ['integer', 'distinct', 'exists:cie10_codes,id'],
            'patient_consent'  => ['nullable', 'boolean'],
            'remove_media'     => ['nullable', 'array'],
            'remove_media.*'   => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'        => 'Escribe el título de la publicación.',
            'title.min'             => 'El título debe tener al menos :min caracteres.',
            'title.max'             => 'El título puede tener hasta :max caracteres.',
            'body.required'         => 'Escribe el contenido de la publicación.',
            'body.min'              => 'El contenido debe tener al menos :min caracteres para que sea útil al paciente.',
            'body.max'              => 'El contenido puede tener hasta :max caracteres.',
            'category_ids.required' => 'Elige al menos una categoría.',
            'category_ids.min'      => 'Elige al menos una categoría.',
            'category_ids.max'      => 'Puedes elegir hasta :max categorías.',
            'category_ids.*.exists' => 'Una de las categorías elegidas ya no está disponible.',
            'cie10_ids.max'         => 'Puedes relacionar hasta :max códigos CIE-10.',
            'cie10_ids.*.exists'    => 'Uno de los códigos CIE-10 no existe en el catálogo.',
        ];
    }

    /** Datos ya limpios para PublicationService. */
    public function contentData(): array
    {
        return [
            'title'        => trim((string) $this->input('title')),
            'body'         => trim((string) $this->input('body')),
            'category_ids' => array_map('intval', (array) $this->input('category_ids', [])),
            'cie10_ids'    => array_map('intval', (array) $this->input('cie10_ids', [])),
            'consent'      => $this->boolean('patient_consent'),
            'remove_media' => array_map('intval', (array) $this->input('remove_media', [])),
        ];
    }
}
