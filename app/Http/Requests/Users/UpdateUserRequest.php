<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target instanceof User && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');
        $isAdmin = $this->user()?->role === 'admin';
        $allowedRoles = $isAdmin
            ? ['admin', 'kpa', 'bendahara', 'pptk', 'staf']
            : ['staf'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($target->id)],
            'jabatan' => ['nullable', 'string', 'max:150'],
            'role' => ['required', 'string', Rule::in($allowedRoles)],
            'pptk_id' => [
                Rule::requiredIf(fn () => $isAdmin && $this->input('role') === 'staf'),
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'pptk')),
            ],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'is_aktif' => ['nullable', 'boolean'],
        ];
    }
}
