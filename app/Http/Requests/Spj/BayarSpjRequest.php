<?php

namespace App\Http\Requests\Spj;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BayarSpjRequest extends FormRequest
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
            'nomor_bku' => ['required', 'string', 'max:50'],
            'metode_pembayaran' => ['required', 'string', Rule::in(['tunai', 'non_tunai'])],
            'tanggal_bayar' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nomor_bku.required' => 'Nomor BKU wajib diisi saat memproses pembayaran.',
            'metode_pembayaran.required' => 'Metode pembayaran (Tunai / Non Tunai) wajib dipilih.',
            'tanggal_bayar.required' => 'Tanggal pembayaran wajib diisi.',
        ];
    }
}
