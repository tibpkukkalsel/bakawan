<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isAdmin = $this->user()?->role === 'admin';
        $allowedRoles = $isAdmin
            ? ['admin', 'kpa', 'bendahara', 'pptk', 'staf']
            : ['staf'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nip')],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'pptk_id' => [
                Rule::requiredIf(fn () => $isAdmin && $this->input('role') === 'staf'),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'pptk')),
            ],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }
}
