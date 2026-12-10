<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRegistroHorasRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('liquidaciones.editar') ?? false;
  }

  public function rules(): array
  {
    return [
      'horas' => ['required', 'numeric', 'min:0', 'max:24'],
      'tipo_sesion' => ['required', 'in:presencial,virtual'],
      'incidencia' => ['required', 'in:ninguna,ausencia,cancelada,otra'],
      'observaciones' => ['nullable', 'string', 'max:1000'],
    ];
  }
}
