<?php

namespace App\Http\Requests;

use App\Models\OpinionCriterio;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOpinionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sucursal_id' => [
                'required',
                Rule::exists('sucursales', 'id')->where(function ($query) {
                    $query->where('activo', 1)->whereNull('deleted_at');
                }),
            ],
            'satisfaccion' => ['required', 'in:1,2,3'],
            'calificaciones' => ['required', 'array'],
            'calificaciones.*' => ['required', 'integer', 'between:1,5'],
            'nombre' => ['nullable', 'string', 'max:100'],
            'apellido' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:50', 'regex:/^[0-9+\-\s()]+$/'],
            'correo' => ['nullable', 'email', 'max:150'],
            'resena' => ['nullable', 'string', 'max:2000'],
            'website' => ['nullable', 'prohibited'],
            'ts' => ['required', 'integer'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $calificaciones = $this->input('calificaciones');

            if (is_array($calificaciones)) {
                $activos = OpinionCriterio::activos()
                    ->pluck('id')
                    ->map(fn ($id) => (string) $id)
                    ->sort()
                    ->values();

                $enviados = collect(array_keys($calificaciones))
                    ->map(fn ($id) => (string) $id)
                    ->sort()
                    ->values();

                if ($activos->all() !== $enviados->all()) {
                    $validator->errors()->add(
                        'calificaciones',
                        'Por favor calificá todos los ítems.'
                    );
                }
            }

            $ts = $this->input('ts');

            if (is_numeric($ts) && (now()->getTimestamp() - (int) $ts) < 3) {
                $validator->errors()->add(
                    'ts',
                    'Esperá unos segundos antes de enviar el formulario.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'sucursal_id.required' => 'Elegí una sucursal.',
            'sucursal_id.exists' => 'La sucursal seleccionada no está disponible.',
            'satisfaccion.required' => 'Indicá cómo fue tu experiencia.',
            'satisfaccion.in' => 'La satisfacción elegida no es válida.',
            'calificaciones.required' => 'Por favor calificá todos los ítems.',
            'calificaciones.array' => 'Por favor calificá todos los ítems.',
            'calificaciones.*.required' => 'Por favor calificá todos los ítems.',
            'calificaciones.*.integer' => 'La calificación de cada ítem tiene que ser un número entero.',
            'calificaciones.*.between' => 'La calificación de cada ítem tiene que estar entre 1 y 5.',
            'nombre.string' => 'El nombre tiene que ser un texto.',
            'nombre.max' => 'El nombre no puede superar los 100 caracteres.',
            'apellido.string' => 'El apellido tiene que ser un texto.',
            'apellido.max' => 'El apellido no puede superar los 100 caracteres.',
            'telefono.string' => 'El teléfono tiene que ser un texto.',
            'telefono.max' => 'El teléfono no puede superar los 50 caracteres.',
            'telefono.regex' => 'El teléfono solo puede tener números, espacios y los signos + - ( ).',
            'correo.email' => 'El correo no es válido.',
            'correo.max' => 'El correo no puede superar los 150 caracteres.',
            'resena.string' => 'La reseña tiene que ser un texto.',
            'resena.max' => 'La reseña no puede superar los 2000 caracteres.',
            'website.prohibited' => 'No se pudo enviar el formulario.',
            'ts.required' => 'No se pudo enviar el formulario.',
            'ts.integer' => 'No se pudo enviar el formulario.',
        ];
    }
}
