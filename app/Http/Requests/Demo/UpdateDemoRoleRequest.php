<?php

namespace App\Http\Requests\Demo;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDemoRoleRequest extends FormRequest
{
    /**
     * Only the demo account may change its own role, and only while demo mode is on.
     */
    public function authorize(): bool
    {
        return config('demo.enabled')
            && ! app()->isProduction()
            && $this->user()?->email === config('demo.email');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }
}
