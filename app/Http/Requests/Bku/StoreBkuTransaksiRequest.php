<?php

namespace App\Http\Requests\Bku;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBkuTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'bendahara';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'jenis_transaksi' => ['required', 'string', Rule::in(['sp2d_masuk', 'tarik_tunai', 'setor_bank', 'pengembalian_sts'])],
            'sumber_dana_kas' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('jenis_transaksi'), ['sp2d_masuk', 'pengembalian_sts'], true)),
                'nullable',
                'string',
                Rule::in(['UP', 'GU', 'TU']),
            ],
            'kanal_kas' => [
                Rule::requiredIf(fn (): bool => $this->input('jenis_transaksi') === 'pengembalian_sts'),
                'nullable',
                'string',
                Rule::in(['bank', 'tunai']),
            ],
            'nomor_bku' => ['required', 'string', 'max:50'],
            'tanggal' => ['required', 'date'],
            'nomor_bukti' => ['nullable', 'string', 'max:100'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'uraian' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_transaksi.required' => 'Jenis transaksi kas wajib dipilih.',
            'sumber_dana_kas.required' => 'Sumber dana wajib dipilih untuk transaksi ini.',
            'kanal_kas.required' => 'Kanal kas (Bank/Tunai) wajib dipilih.',
            'nomor_bku.required' => 'Nomor BKU wajib diisi.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'nominal.gt' => 'Nominal transaksi harus lebih besar dari 0.',
            'uraian.required' => 'Uraian transaksi wajib diisi.',
        ];
    }
}
