<?php

namespace App\Concerns;

use Illuminate\Validation\Rule;

/** Aturan rekening pencairan UMKM, dipakai saat daftar dan mengubah profil. */
trait BankAccountValidationRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function bankAccountRules(bool $required = true): array
    {
        $presence = $required ? 'required' : 'nullable';

        return [
            'bank_name' => [$presence, 'string', Rule::in(config('pasarbanua.banks'))],
            'bank_account_number' => [$presence, 'string', 'regex:/^[0-9]{8,20}$/'],
            'bank_account_holder' => [$presence, 'string', 'min:3', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function bankAccountMessages(): array
    {
        return [
            'bank_name.required' => 'Bank wajib dipilih.',
            'bank_name.in' => 'Pilih bank dari daftar yang tersedia.',
            'bank_account_number.required' => 'Nomor rekening wajib diisi.',
            'bank_account_number.regex' => 'Nomor rekening harus 8–20 digit angka.',
            'bank_account_holder.required' => 'Nama pemilik rekening wajib diisi.',
            'bank_account_holder.min' => 'Nama pemilik rekening minimal 3 karakter.',
        ];
    }

    /** Buang spasi, titik, dan strip yang sering ikut tersalin. */
    protected function normalizeAccountNumber(mixed $value): mixed
    {
        return is_string($value) ? preg_replace('/[\s.\-]/', '', $value) : $value;
    }
}
