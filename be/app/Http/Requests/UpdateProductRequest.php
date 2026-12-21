<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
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
            'product_name'        => 'sometimes|string|max:255',
            'product_description' => 'nullable|string',
            'category'            => 'sometimes|string|in:Makanan,Minuman,Camilan',
            'price'               => 'sometimes|integer|min:0',
            'quantity'            => 'sometimes|integer|min:0',
            'is_active'           => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'product_name.required' => 'Nama menu wajib diisi.',
            'category.in'           => 'Jenis menu yang dipilih belum dikenali.',
            'price.integer'         => 'Harga diisi angka saja, tanpa titik atau koma.',
            'quantity.integer'      => 'Stok diisi angka saja.',
        ];
    }
}
