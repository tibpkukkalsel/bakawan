<?php

namespace App\Http\Requests\PengaturanInstansi;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePengaturanInstansiRequest extends FormRequest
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
        return [
            'nama_pemda' => ['required', 'string', 'max:255'],
            'nama_dinas' => ['required', 'string', 'max:255'],
            'nama_unit' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'kota' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
