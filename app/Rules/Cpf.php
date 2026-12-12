<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[0-9]{11}$/D', $value) || count(array_unique(str_split($value))) === 1) {
            $fail('Informe um CPF válido.');

            return;
        }

        foreach ([9, 10] as $posicao) {
            $soma = 0;
            for ($indice = 0; $indice < $posicao; $indice++) {
                $soma += (int) $value[$indice] * ($posicao + 1 - $indice);
            }

            if ((($soma * 10) % 11) % 10 !== (int) $value[$posicao]) {
                $fail('Informe um CPF válido.');

                return;
            }
        }
    }
}
