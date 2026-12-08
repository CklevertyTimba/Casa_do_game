<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Palavra-passe forte, como nos sites profissionais:
 * comprimento mínimo, maiúscula, minúscula, número e símbolo.
 */
class StrongPassword implements ValidationRule
{
    /** Palavras-passe muito usadas, recusadas mesmo cumprindo as regras acima. */
    private const COMMON = [
        '12345678', '123456789', '1234567890', 'password', 'password1', 'password123', 'qwerty123',
        'qwertyuiop', 'abc12345', 'iloveyou', 'senha123', 'senha1234', 'admin123', 'letmein123',
        'welcome123', 'football1', 'futebol123',
    ];

    public function __construct(private int $min = 8)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value   = (string) $value;
        $missing = [];

        if (mb_strlen($value) < $this->min) {
            $missing[] = "pelo menos {$this->min} caracteres";
        }
        if (! preg_match('/\p{Lu}/u', $value)) {
            $missing[] = 'uma letra maiúscula';
        }
        if (! preg_match('/\p{Ll}/u', $value)) {
            $missing[] = 'uma letra minúscula';
        }
        if (! preg_match('/\p{N}/u', $value)) {
            $missing[] = 'um número';
        }
        if (! preg_match('/[^\p{L}\p{N}\s]/u', $value)) {
            $missing[] = 'um símbolo (por exemplo ! @ # $ %)';
        }

        if ($missing) {
            $fail('A palavra-passe precisa de ter ' . $this->join($missing) . '.');

            return;
        }

        if (in_array(mb_strtolower($value), self::COMMON, true)) {
            $fail('Esta palavra-passe é demasiado comum. Escolhe outra.');
        }
    }

    private function join(array $items): string
    {
        if (count($items) === 1) {
            return $items[0];
        }

        $last = array_pop($items);

        return implode(', ', $items) . ' e ' . $last;
    }
}
