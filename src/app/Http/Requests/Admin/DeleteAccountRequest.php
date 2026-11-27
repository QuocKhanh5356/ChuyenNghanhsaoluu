<?php

namespace App\Http\Requests\Admin;

class DeleteAccountRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'revision' => $this->revisionRules(),
        ];
    }
}
