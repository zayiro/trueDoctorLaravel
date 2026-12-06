<?php

// publicaciones-web: el administrador debe explicar por qué rechaza una publicación (el médico lo recibe por correo).
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class PublicationRejectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:10', 'max:500']];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Escribe el motivo: el médico lo recibirá por correo para poder corregir su publicación.',
            'reason.min'      => 'Explica el motivo con un poco más de detalle (mínimo :min caracteres).',
            'reason.max'      => 'El motivo puede tener hasta :max caracteres.',
        ];
    }
}
