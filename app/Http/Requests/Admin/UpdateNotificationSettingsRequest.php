<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNotificationSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drop blank rows and normalise addresses before validating.
     */
    protected function prepareForValidation(): void
    {
        $emails = $this->input('emails');

        if (is_array($emails)) {
            $this->merge([
                'emails' => array_values(array_filter(
                    array_map(fn (mixed $email): mixed => is_string($email) ? mb_strtolower(trim($email)) : $email, $emails),
                    fn (mixed $email): bool => filled($email),
                )),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'emails' => ['required', 'array', 'min:1', 'max:10'],
            'emails.*' => ['required', 'string', 'email:rfc', 'max:255', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'emails.required' => 'Add at least one email address to receive notifications.',
            'emails.min' => 'Add at least one email address to receive notifications.',
            'emails.*.email' => 'Enter a valid email address.',
            'emails.*.distinct' => 'This address is already in the list.',
        ];
    }
}
