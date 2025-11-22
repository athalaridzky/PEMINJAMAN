<?php

namespace App\Http\Requests\Administrator;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCommodityRequest extends FormRequest
{
    protected $errorBag = 'update';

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
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|min:3|max:255',
            'stock' => 'required|integer|min:0',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Kolom nama Barang wajib diisi!',
            'name.string' => 'Kolom nama Barang wajib karakter!',
            'name.min' => 'Kolom nama Barang minimal :min karakter!',
            'name.max' => 'Kolom nama Barang maksimal :max karakter!',
            'stock.required' => 'Kolom stok wajib diisi!',
            'stock.integer' => 'Kolom stok harus berupa angka!',
            'stock.min' => 'Kolom stok minimal :min!',
        ];
    }
}
