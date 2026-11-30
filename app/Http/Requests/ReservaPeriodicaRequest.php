<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class ReservaPeriodicaRequest extends FormRequest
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

            'fecha_inicio' => [
                'required',
                'date',
            ],

            'fecha_fin' => [
                'required',
                'date',
                'after_or_equal:fecha_inicio',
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

            'dias' => [
                'required',
                'array',
                'min:1',
            ],

            'dias.*' => [
                'required',
                'integer',
                'distinct',
                'between:1,7',
            ],

            'observaciones' => [
                'nullable',
                'string',
            ],
        ];
    }
}