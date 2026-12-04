<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

abstract class EspacioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $espacioId = $this->route('id');

        $centroId = $this->input('centro_id');

        if ($espacioId !== null) {
            $centroId = DB::table('espacios')
                ->where('id', $espacioId)
                ->value('centro_id');
        }

        return [
            'centro_id' => $espacioId === null
                ? ['required', 'integer', 'exists:centros,id']
                : ['prohibited'],

            'tipo_espacio_id' => [
                'required',
                'integer',
                Rule::exists('tipos_espacio', 'id')
                    ->where('activo', true),
            ],

            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('espacios', 'nombre')
                    ->where(fn ($query) => $query->where('centro_id', $centroId))
                    ->ignore($espacioId),
            ],

            'ubicacion' => [
                'nullable',
                'string',
                'max:120',
            ],

            'capacidad' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
            ],

            'superficie_m2' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999.99',
                'decimal:0,2',
            ],

            'reservable' => [
                'sometimes',
                'boolean',
            ],

            'requiere_aprobacion' => [
                'sometimes',
                'boolean',
            ],

            'observaciones' => [
                'nullable',
                'string',
            ],

            'activo' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
