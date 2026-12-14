<?php

namespace App\Http\Requests\Administration\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => ['required', Rule::exists('roles', 'name')->where(fn ($q) => $q->whereNotIn('name', $this->blockedRoles()))],
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ];
    }

    public function messages(): array
    {
        return [
            'role.exists' => 'Role yang dipilih tidak valid.',
        ];
    }

    /**
     * Role siswa/guru hanya dibuat lewat menu Siswa/Guru.
     * Role superadmin hanya boleh diberikan oleh superadmin sendiri.
     */
    private function blockedRoles(): array
    {
        $blocked = ['student', 'teacher'];

        if (! $this->user()?->hasRole('superadmin')) {
            $blocked[] = 'superadmin';
        }

        return $blocked;
    }
}
