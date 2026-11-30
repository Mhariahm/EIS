<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeRequest extends FormRequest
{
    protected $errorBag = 'newsletter';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['newsletter_email' => ['required', 'string', 'email', 'max:255', 'not_regex:/[\p{Cc}]/u']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['newsletter_email' => __('email address')];
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('newsletter_email');

        if (is_string($email)) {
            $this->merge(['newsletter_email' => mb_strtolower(trim($email))]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return strtok(parent::getRedirectUrl(), '#').'#newsletter';
    }
}
