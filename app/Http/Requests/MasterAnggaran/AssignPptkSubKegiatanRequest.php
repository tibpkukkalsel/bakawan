<?php

namespace App\Http\Requests\MasterAnggaran;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignPptkSubKegiatanRequest extends FormRequest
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
            'sub_kegiatan_id' => ['required', 'integer', 'exists:sub_kegiatans,id'],
            'pptk_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(
                    fn ($query) => $query->where('role', 'pptk')->where('is_aktif', true),
                ),
            ],
            'pindahkan_staf' => ['nullable', 'boolean'],
            'alihkan_spj' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pptk_id.required' => 'PPTK wajib dipilih.',
            'pptk_id.exists' => 'PPTK harus merupakan user aktif dengan role PPTK.',
        ];
    }
}
