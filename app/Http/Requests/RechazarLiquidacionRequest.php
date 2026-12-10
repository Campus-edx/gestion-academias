<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RechazarLiquidacionRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true; // el permiso se comprueba en el controlador
  }

  public function rules(): array
  {
    return [
      'motivo' => ['required', 'string', 'max:1000'],
    ];
  }

  public function messages(): array
  {
    return ['motivo.required' => 'Indica el motivo del rechazo.'];
  }
}
