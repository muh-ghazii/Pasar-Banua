<?php

namespace App\Http\Requests\Shop;

use App\Support\PaymentMethods;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Data pesanan yang sudah tervalidasi, dengan tipe yang jelas untuk OrderService.
     *
     * @return array{recipient_name: string, phone: string, address_line: string, city: string, postal_code: ?string, notes: ?string, payment_method: string, save_address: bool}
     */
    public function orderData(): array
    {
        return [
            'recipient_name' => $this->string('recipient_name')->toString(),
            'phone' => $this->string('phone')->toString(),
            'address_line' => $this->string('address_line')->toString(),
            'city' => $this->string('city')->toString(),
            'postal_code' => $this->filled('postal_code') ? $this->string('postal_code')->toString() : null,
            'notes' => $this->filled('notes') ? $this->string('notes')->toString() : null,
            'payment_method' => $this->string('payment_method')->toString(),
            'save_address' => $this->boolean('save_address'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'address_line' => ['required', 'string', 'min:10', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'regex:/^[0-9]{5}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::in(PaymentMethods::available())],
            'save_address' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'recipient_name' => 'nama penerima',
            'phone' => 'nomor telepon',
            'address_line' => 'alamat lengkap',
            'city' => 'kota/kabupaten',
            'postal_code' => 'kode pos',
            'notes' => 'catatan pesanan',
            'payment_method' => 'metode pembayaran',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung (8–30 karakter).',
            'postal_code.regex' => 'Kode pos harus 5 digit angka.',
            'address_line.min' => 'Alamat lengkap minimal 10 karakter agar kurir mudah menemukan lokasi.',
        ];
    }
}
