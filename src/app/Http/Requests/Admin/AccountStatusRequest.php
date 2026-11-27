<?php

namespace App\Http\Requests\Admin;

class AccountStatusRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'revision' => $this->revisionRules(), 'is_active' => ['required', 'boolean'],
            'role' => ['prohibited'], 'name' => ['prohibited'], 'email' => ['prohibited'],
            'password' => ['prohibited'], 'remember_token' => ['prohibited'],
            'auth_version' => ['prohibited'], 'id' => ['prohibited'],
        ];
    }
}
