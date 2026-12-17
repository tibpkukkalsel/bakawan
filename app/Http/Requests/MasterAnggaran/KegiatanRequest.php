<?php

namespace App\Http\Requests\MasterAnggaran;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KegiatanRequest extends FormRequest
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
        $kegiatanId = $this->route('kegiatan')?->id;

        return [
            'program_id' => ['required', 'integer', 'exists:programs,id'],
            'kode' => ['required', 'string', 'max:30', Rule::unique('kegiatans', 'kode')->ignore($kegiatanId)],
            'nama' => ['required', 'string', 'max:255'],
        ];
    }
}
