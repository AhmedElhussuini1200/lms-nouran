<?php

namespace App\Http\Requests\Dashboard;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = auth('admin')->user();
        return $user && in_array($user->type, ['admin', 'teacher']);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'grade' => ['required', Rule::in(['1_secondary', '2_secondary', '3_secondary'])],
            'subject' => ['nullable', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
            'total_marks' => ['nullable', 'numeric', 'min:0'],
            'file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,png,webp', 'max:10240'],
            'course_id' => ['nullable', 'exists:courses,id'],
        ];
    }
}
