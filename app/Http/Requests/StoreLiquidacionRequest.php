<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLiquidacionRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('liquidaciones.editar') ?? false;
  }

  public function rules(): array
  {
    return [
      'profesor_empresa_id' => ['required', 'integer', 'exists:profesor_empresa,id'],
      'anyo' => ['required', 'integer', 'min:2020', 'max:2100'],
      'mes'  => ['required', 'integer', 'min:1', 'max:12'],
    ];
  }

  public function messages(): array
  {
    return [
      'profesor_empresa_id.required' => 'Elige el profesor/vinculación.',
      'anyo.required' => 'Indica el año.',
      'mes.required'  => 'Indica el mes.',
    ];
  }
}
