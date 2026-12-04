<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class HorarioCentroRequest extends FormRequest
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
            'dia_semana' => [
                'required',
                'integer',
                'between:1,7',
            ],

            'hora_apertura' => [
                'required',
                'date_format:H:i',
            ],

            'hora_cierre' => [
                'required',
                'date_format:H:i',
                'after:hora_apertura',
            ],
        ];
    }
}
