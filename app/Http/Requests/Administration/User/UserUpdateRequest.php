<?php

namespace App\Http\Requests\Administration\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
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
        // Parameter route bernama {id} (lihat $permissionResource di routes/web.php)
        $userId = $this->route('id');

        return [
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password' => 'nullable|string|min:8',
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

    private function blockedRoles(): array
    {
        $blocked = ['student', 'teacher'];

        if (! $this->user()?->hasRole('superadmin')) {
            $blocked[] = 'superadmin';
        }

        return $blocked;
    }
}
