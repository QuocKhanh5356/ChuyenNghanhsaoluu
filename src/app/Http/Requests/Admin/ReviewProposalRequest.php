<?php

namespace App\Http\Requests\Admin;

use Illuminate\Validation\Rule;

class ReviewProposalRequest extends AdminFormRequest
{
    public function rules(): array
    {
        return [
            'revision' => $this->revisionRules(),
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'reason' => ['nullable', 'required_if:decision,reject', 'string', 'max:2000'],
            'is_public' => ['sometimes', 'boolean'],
            'workspace' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', Rule::in(['newest', 'oldest'])],
            'review_status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected', 'all'])],
            'q' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:loai_tien_ich,id'],
            'submitted_by' => ['prohibited'], 'status' => ['prohibited'],
            'reviewed_by' => ['prohibited'], 'reviewed_at' => ['prohibited'],
            'rejection_reason' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'reason.required_if' => 'Hãy ghi lý do từ chối để người gửi biết cần bổ sung gì.',
            'reason.max' => 'Lý do từ chối không được vượt quá 2000 ký tự.',
            'decision.in' => 'Quyết định kiểm duyệt không hợp lệ.',
        ]);
    }
}
