<?php

namespace App\Http\Requests\Bku;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetorPajakRequest extends FormRequest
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
            'id_billing' => ['required', 'string', 'max:30'],
            'ntpn' => ['required', 'string', 'max:30'],
            'tanggal_setor' => ['required', 'date'],
            'nomor_bku' => ['required', 'string', 'max:50'],
            'kanal_kas' => ['required', 'string', Rule::in(['bank', 'tunai'])],
            'bukti_setor' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_billing.required' => 'ID Billing pajak wajib diisi.',
            'ntpn.required' => 'NTPN (Nomor Transaksi Penerimaan Negara) wajib diisi.',
            'tanggal_setor.required' => 'Tanggal setor pajak wajib diisi.',
            'nomor_bku.required' => 'Nomor BKU setor pajak wajib diisi.',
            'kanal_kas.required' => 'Kanal kas pengeluaran wajib dipilih.',
            'bukti_setor.mimes' => 'Bukti setor hanya boleh berformat PDF, JPG, JPEG, atau PNG.',
            'bukti_setor.max' => 'Ukuran file bukti setor maksimal 5 MB.',
        ];
    }
}
