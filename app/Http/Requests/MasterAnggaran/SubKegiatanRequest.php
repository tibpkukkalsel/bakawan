<?php

namespace App\Http\Requests\MasterAnggaran;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubKegiatanRequest extends FormRequest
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
        $subKegiatanId = $this->route('sub_kegiatan')?->id;

        return [
            'kegiatan_id' => ['required', 'integer', 'exists:kegiatans,id'],
            'kode' => ['required', 'string', 'max:35', Rule::unique('sub_kegiatans', 'kode')->ignore($subKegiatanId)],
            'nama' => ['required', 'string'],
        ];
    }
}
