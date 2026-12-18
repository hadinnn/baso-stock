<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Dipakai untuk membuat akun PIC (`users.store`) dan mengubah akun PIC (`users.update`). */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        $target = $this->route('user');

        return $target
            ? Gate::forUser($actor)->allows('manage', $target)
            : Gate::forUser($actor)->allows('create', [User::class, User::ROLE_PIC]);
    }

    public function rules(): array
    {
        $target = $this->route('user');

        $rules = [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($target?->id)],
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('is_active', true)],
        ];

        if (! $target) {
            $rules['username'] = ['required', 'string', 'min:3', 'max:50', 'alpha_dash:ascii', Rule::unique('users', 'username')];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return ['branch_id' => 'cabang', 'name' => 'nama', 'username' => 'username', 'email' => 'email'];
    }
}
