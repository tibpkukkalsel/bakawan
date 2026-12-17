<?php

namespace App\Http\Requests\TahunAnggaran;

use App\Models\TahunAnggaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTahunAnggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TahunAnggaran::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100', Rule::unique('tahun_anggarans', 'tahun')],
            'nomor_dpa' => ['nullable', 'string', 'max:100'],
            'tanggal_dpa' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['draft', 'menunggu_kpa', 'terkunci', 'edit'])],
            'catatan_lock' => ['nullable', 'string', 'max:255'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }
}
