<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreReservaPuntualRequest extends FormRequest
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
        return [
            'espacio_id' => [
                'required',
                'integer',
                'exists:espacios,id',
            ],

            'tipo' => [
                'required',
                'in:clase,reunion,examen,evento,mantenimiento,externa,otro',
            ],

            'motivo' => [
                'required',
                'string',
                'max:150',
            ],

            'fecha' => [
                'required',
                'date_format:Y-m-d',
            ],

            'hora_inicio' => [
                'required',
                'date_format:H:i',
            ],

            'hora_fin' => [
                'required',
                'date_format:H:i',
                'after:hora_inicio',
            ],

            'asistentes_previstos' => [
                'nullable',
                'integer',
                'min:0',
            ],

            'observaciones' => [
                'nullable',
                'string',
            ],
        ];
    }
}
