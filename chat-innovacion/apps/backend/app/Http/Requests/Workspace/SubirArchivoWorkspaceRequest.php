<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class SubirArchivoWorkspaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $maxKb = (int) ceil((int) config('chat.workspace_max_archivo_bytes', 5242880) / 1024);

        return [
            'archivo'   => ['required', 'file', "max:{$maxKb}"],
            'agente_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
