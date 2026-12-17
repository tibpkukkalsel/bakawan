<?php

namespace App\Http\Requests\MasterAnggaran;

use App\Models\KodeRekening;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KodeRekeningRequest extends FormRequest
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
        $kodeRekeningId = $this->route('kode_rekening')?->id;

        return [
            'kode' => ['required', 'string', 'max:40', Rule::unique('kode_rekenings', 'kode')->ignore($kodeRekeningId)],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_belanja' => ['required', 'string', Rule::in(KodeRekening::JENIS_BELANJA)],
        ];
    }
}
