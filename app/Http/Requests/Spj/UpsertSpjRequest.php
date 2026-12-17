<?php

namespace App\Http\Requests\Spj;

use App\Models\Spj;
use App\Models\SpjPajak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertSpjRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['pptk', 'staf'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sub_kegiatan_id' => ['required', 'integer', 'exists:sub_kegiatans,id'],
            'rekanan_id' => ['nullable', 'integer', 'exists:rekanans,id'],
            'nomor_spj' => ['nullable', 'string', 'max:100'],
            'tanggal_spj' => ['required', 'date'],
            'jenis_pembayaran' => ['required', 'string', Rule::in(Spj::JENIS_PEMBAYARAN)],
            'uraian' => ['required', 'string', 'max:2000'],
            'action' => ['nullable', 'string', Rule::in(['draft', 'ajukan'])],
            'details' => ['required_if:action,ajukan', 'array'],
            'details.*.rincian_belanja_id' => ['required', 'integer', 'distinct', 'exists:rincian_belanjas,id'],
            'details.*.volume' => ['required', 'numeric', 'gt:0'],
            'details.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'details.*.ppn_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pajaks' => ['nullable', 'array'],
            'pajaks.*.jenis_pajak' => ['required', 'string', Rule::in(SpjPajak::JENIS_PAJAK)],
            'pajaks.*.id_billing' => ['nullable', 'string', 'max:30'],
            'pajaks.*.kode_akun_pajak' => ['nullable', 'string', 'max:20'],
            'pajaks.*.persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pajaks.*.nominal' => ['required', 'numeric', 'min:0'],
            'lampiran_files' => ['nullable', 'array'],
            'lampiran_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'lampiran_names' => ['nullable', 'array'],
            'lampiran_names.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sub_kegiatan_id.required' => 'Sub Kegiatan wajib dipilih.',
            'tanggal_spj.required' => 'Tanggal SPJ wajib diisi.',
            'jenis_pembayaran.required' => 'Jenis pembayaran wajib dipilih.',
            'uraian.required' => 'Uraian belanja SPJ wajib diisi.',
            'details.required_if' => 'Minimal harus terdapat 1 item rincian belanja sebelum diajukan ke KPA.',
            'details.*.rincian_belanja_id.required' => 'Item rincian belanja wajib dipilih.',
            'details.*.rincian_belanja_id.distinct' => 'Item rincian belanja tidak boleh dipilih lebih dari sekali dalam satu SPJ.',
            'details.*.volume.gt' => 'Volume item rincian belanja harus lebih besar dari 0.',
            'lampiran_files.*.mimes' => 'Lampiran hanya boleh berformat PDF, JPG, JPEG, atau PNG.',
            'lampiran_files.*.max' => 'Ukuran setiap file lampiran maksimal 5 MB.',
        ];
    }
}
