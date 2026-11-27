<?php

namespace App\Http\Requests\Admin;

class RecordActionRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'revision' => $this->revisionRules(),
            'is_public' => $this->routeIs('admin.places.visibility') ? ['required', 'boolean'] : ['prohibited'],
            'is_active' => $this->routeIs('admin.categories.status') ? ['required', 'boolean'] : ['prohibited'],
            'status' => ['prohibited'],
        ];
    }
}
