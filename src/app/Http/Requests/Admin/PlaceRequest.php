<?php

namespace App\Http\Requests\Admin;

class PlaceRequest extends PlaceImagesRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('is_public')) {
            $this->merge(['is_public' => false]);
        }
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'name' => ['required', 'string', 'min:2', 'max:200', $this->utf8()],
            'return_to' => ['nullable', 'string', 'max:2048'],
            'category_id' => ['required', 'integer', 'exists:loai_tien_ich,id'],
            'address' => ['required', 'string', 'max:500', $this->utf8()],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9][0-9 ().-]{6,28}[0-9]$/'],
            'description' => ['nullable', 'string', 'max:5000', $this->utf8()],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_public' => ['required', 'boolean'],
            'revision' => $this->route('place') ? $this->revisionRules() : ['prohibited'],
            'status' => ['prohibited'], 'submitted_by' => ['prohibited'],
            'reviewed_by' => ['prohibited'], 'reviewed_at' => ['prohibited'],
            'rejection_reason' => ['prohibited'],
            'image_revision' => $this->boolean('photo_editor') && $this->route('place') ? $this->revisionRules() : ['nullable'],
        ]);
    }
}
