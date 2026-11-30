<?php

namespace App\Http\Requests;

use App\Enums\ContactCategory;
use App\Enums\ContactChannel;
use App\Models\Campus;
use App\Support\Site;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContactMessageRequest extends FormRequest
{
    protected $errorBag = 'contact';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        // Une seule ligne, sans caractère de contrôle (en-têtes d'e-mail).
        $line = 'not_regex:/[\p{Cc}]/u';

        return [
            'campus' => ['nullable', 'string', Rule::in(app(Site::class)->contactCampuses()->pluck('slug'))],
            'channel' => ['required', 'string', Rule::enum(ContactChannel::class), function (string $attribute, mixed $value, Closure $fail): void {
                if ($value === ContactChannel::WhatsApp->value && blank($this->campus()?->whatsapp)) {
                    $fail('WhatsApp is not available for this campus. Please choose email.');
                }
            }],
            'name' => ['required', 'string', 'max:100', $line],
            'email' => ['required', 'string', 'email', 'max:255', $line],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/\A[0-9 ()+.\-]{6,30}\z/'],
            'category' => ['required', 'string', Rule::enum(ContactCategory::class)],
            'subject' => ['required', 'string', 'max:150', $line],
            'message' => ['required', 'string', 'max:3000'],
        ];
    }

    /** Campus choisi, sinon premier campus qui peut être contacté. */
    public function campus(): ?Campus
    {
        $campuses = app(Site::class)->contactCampuses();
        $slug = $this->input('campus');

        return is_string($slug) ? $campuses->firstWhere('slug', $slug) : $campuses->first();
    }

    protected function getRedirectUrl(): string
    {
        return route('home').'#contact';
    }
}
