<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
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
            'product_name'        => 'required|string|max:255',
            'product_description' => 'nullable|string',
            'category'            => 'required|string|in:Makanan,Minuman,Camilan',
            'price'               => 'required|integer|min:0',
            'quantity'            => 'required|integer|min:0',
            'is_active'           => 'sometimes|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'product_name.required' => 'Nama menu wajib diisi.',
            'category.required'     => 'Pilih dulu jenis menunya.',
            'category.in'           => 'Jenis menu yang dipilih belum dikenali.',
            'price.required'        => 'Harga wajib diisi.',
            'price.integer'         => 'Harga diisi angka saja, tanpa titik atau koma.',
            'quantity.required'     => 'Stok wajib diisi.',
        ];
    }
}
