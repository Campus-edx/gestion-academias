<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AprobarLiquidacionRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true; // el permiso se comprueba en el controlador según el caso
  }

  public function rules(): array
  {
    return [
      'observaciones' => ['nullable', 'string', 'max:1000'],
    ];
  }
}
