<?php

namespace App\Http\Requests\MasterAnggaran;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $programId = $this->route('program')?->id;

        return [
            'kode' => ['required', 'string', 'max:30', Rule::unique('programs', 'kode')->ignore($programId)],
            'nama' => ['required', 'string', 'max:255'],
        ];
    }
}
