<?php

namespace Modules\Radio\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidSocialLinkUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('validation.url', ['attribute' => $attribute]));

            return;
        }

        $trimmed = trim($value);
        $lower = strtolower($trimmed);

        if (str_starts_with($lower, 'mailto:')) {
            $email = substr($trimmed, 7);

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $fail(__('validation.url', ['attribute' => $attribute]));
            }

            return;
        }

        if (str_starts_with($lower, 'tel:')) {
            if (! preg_match('/^tel:\+?[0-9\-\s()]{5,25}$/i', $trimmed)) {
                $fail(__('validation.url', ['attribute' => $attribute]));
            }

            return;
        }

        $scheme = parse_url($trimmed, PHP_URL_SCHEME);

        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            $fail(__('validation.url', ['attribute' => $attribute]));

            return;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            $fail(__('validation.url', ['attribute' => $attribute]));
        }
    }
}
