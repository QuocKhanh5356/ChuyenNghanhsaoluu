<?php

namespace App\Http\Requests\Admin;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryRequest extends AdminFormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->has('is_active')) {
            $this->merge(['is_active' => $this->route('category')?->is_active ?? true]);
        }
        if (is_string($this->slug)) {
            $this->merge(['slug' => Str::lower(trim($this->slug))]);
        }
        if (($this->input('slug') === null || $this->input('slug') === '') && is_string($this->name)) {
            $this->merge(['slug' => Str::slug($this->name)]);
        }
    }

    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100', $this->utf8()],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('loai_tien_ich', 'slug')->ignore($category)],
            'description' => ['nullable', 'string', 'max:1000', $this->utf8()],
            'avatar' => ['nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=6000,max_height=6000'],
            'is_active' => ['required', 'boolean'],
            'revision' => $category ? $this->revisionRules() : ['prohibited'],
        ];
    }
}
