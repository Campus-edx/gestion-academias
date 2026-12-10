<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PagarLiquidacionRequest extends FormRequest
{
  public function authorize(): bool
  {
    return $this->user()?->can('liquidaciones.aprobar') ?? false;
  }

  public function rules(): array
  {
    return [
      'numero_factura_profesor' => ['required', 'string', 'max:50'],
      'fecha_pago' => ['required', 'date'],
    ];
  }

  public function messages(): array
  {
    return [
      'numero_factura_profesor.required' => 'Indica el número de factura del profesor.',
      'fecha_pago.required' => 'Indica la fecha de pago.',
    ];
  }
}
