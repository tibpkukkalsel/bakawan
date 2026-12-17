<?php

namespace App\Http\Requests\TahunAnggaran;

use App\Models\TahunAnggaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTahunAnggaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tahunAnggaran = $this->route('tahun_anggaran');

        return $tahunAnggaran instanceof TahunAnggaran
            && ($this->user()?->can('update', $tahunAnggaran) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var TahunAnggaran $tahunAnggaran */
        $tahunAnggaran = $this->route('tahun_anggaran');

        return [
            'tahun' => [
                'required',
                'integer',
                'min:2020',
                'max:2100',
                Rule::unique('tahun_anggarans', 'tahun')->ignore($tahunAnggaran->id),
            ],
            'nomor_dpa' => ['nullable', 'string', 'max:100'],
            'tanggal_dpa' => ['nullable', 'date'],
            'status' => ['required', 'string', Rule::in(['draft', 'menunggu_kpa', 'terkunci', 'edit'])],
            'catatan_lock' => ['nullable', 'string', 'max:255'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }
}
