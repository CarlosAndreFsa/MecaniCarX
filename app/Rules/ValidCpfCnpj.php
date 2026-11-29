<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCpfCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Informe um CPF ou CNPJ válido.');

            return;
        }

        $document = strtoupper($value);

        if (preg_match('/^\d{11}$/', $document) === 1 && $this->isValidCpf($document)) {
            return;
        }

        if (preg_match('/^[A-Z0-9]{12}\d{2}$/', $document) === 1 && $this->isValidCnpj($document)) {
            return;
        }

        $fail('Informe um CPF ou CNPJ válido.');
    }

    private function isValidCpf(string $cpf): bool
    {
        if (preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        $firstDigit = $this->calculateCheckDigit(substr($cpf, 0, 9), range(10, 2));
        $secondDigit = $this->calculateCheckDigit(substr($cpf, 0, 10), range(11, 2));

        return substr($cpf, 9, 2) === $firstDigit.$secondDigit;
    }

    private function isValidCnpj(string $cnpj): bool
    {
        if (preg_match('/^([A-Z0-9])\1{13}$/', $cnpj) === 1) {
            return false;
        }

        $firstDigit = $this->calculateCheckDigit(
            substr($cnpj, 0, 12),
            [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );
        $secondDigit = $this->calculateCheckDigit(
            substr($cnpj, 0, 13),
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );

        return substr($cnpj, 12, 2) === $firstDigit.$secondDigit;
    }

    private function calculateCheckDigit(string $base, array $weights): string
    {
        $sum = 0;

        foreach (str_split($base) as $index => $character) {
            $sum += (ord($character) - 48) * $weights[$index];
        }

        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }
}
