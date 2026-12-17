<?php

namespace App\Http\Requests\Rekanan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRekananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_rekanan' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'string', Rule::in(['toko_cv', 'perorangan'])],
            'nama_pimpinan' => ['nullable', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'no_rekening' => ['nullable', 'string', 'max:50'],
            'atas_nama_rekening' => ['nullable', 'string', 'max:150'],
        ];
    }
}
