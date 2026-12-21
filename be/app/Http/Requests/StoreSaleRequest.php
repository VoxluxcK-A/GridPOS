<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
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
            'paid'               => 'required|integer|min:0',
            'note'               => 'nullable|string|max:200',
            'items'              => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'paid.required'             => 'Isi dulu uang yang diterima.',
            'items.required'            => 'Keranjang masih kosong.',
            'items.min'                 => 'Keranjang masih kosong.',
            'items.*.product_id.exists' => 'Ada menu yang sudah tidak ada di daftar.',
            'items.*.quantity.min'      => 'Jumlah pesanan minimal 1.',
        ];
    }
}
