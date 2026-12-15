<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ComplaintRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
{
    return [
        'category_Code'        => ['required', 'exists:category,category_Code'],
        'description'          => ['required', 'string', 'max:255'],
        'location'             => ['required', 'string', 'max:128'],
        'landmark'             => ['nullable', 'string', 'max:64'],
        'attachments'          => ['nullable', 'array', 'max:5'],
        'attachments.*'        => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        'remove_attachments'   => ['nullable', 'array'],
        'remove_attachments.*' => ['string', 'exists:attachment,attachment_Code'],
    ];
}

    public function messages()
    {
        return [
            'category_Code.required'  => 'Please choose a category.',
            'description.min'         => 'Please describe the problem in at least 10 characters.',
            'attachments.max'         => 'You can attach up to 5 files.',
            'attachments.*.mimes'     => 'Only JPG, PNG, WEBP or PDF files are allowed.',
            'attachments.*.max'       => 'Each file must be 10 MB or smaller.',
            'attachments.*.uploaded'  => 'A file could not be uploaded. It may be larger than the server limit.',
        ];
    }
}
