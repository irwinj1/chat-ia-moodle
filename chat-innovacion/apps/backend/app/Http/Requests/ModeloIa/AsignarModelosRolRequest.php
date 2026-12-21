<?php

namespace App\Http\Requests\ModeloIa;

use App\Models\CtlRol;
use App\Models\MntUsuario;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reemplaza el conjunto de modelos que recibe todo usuario de un rol.
 */
class AsignarModelosRolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $codigosValidos = array_values(array_unique(array_merge(
            [MntUsuario::ROL_ADMIN, MntUsuario::ROL_USUARIO],
            CtlRol::query()->pluck('codigo')->all(),
        )));

        return [
            'rol'          => ['required', Rule::in($codigosValidos)],
            'modelo_ids'   => ['present', 'array'],
            'modelo_ids.*' => ['integer', 'min:1'],
        ];
    }

    /**
     * El rol viaja en la URL, no en el cuerpo: se inyecta para validarlo igual.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['rol' => $this->route('rol')]);
    }

    public function messages(): array
    {
        return [
            'rol.in'               => 'El rol no es válido',
            'modelo_ids.present'   => 'La lista de modelos es obligatoria',
            'modelo_ids.array'     => 'La lista de modelos no es válida',
            'modelo_ids.*.integer' => 'Uno de los modelos no es válido',
        ];
    }
}
