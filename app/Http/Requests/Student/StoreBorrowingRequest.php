<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class StoreBorrowingRequest extends FormRequest
{
    protected $errorBag = 'store';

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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'items' => 'required|array|min:1',
            'items.*.commodity_id' => 'required|integer|exists:commodities,id',
            'items.*.quantity' => 'required|integer|min:1',
            'time_start' => 'required|date_format:H:i',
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
            'items.required' => 'Daftar barang wajib diisi!',
            'items.array' => 'Format daftar barang tidak valid!',
            'items.min' => 'Minimal 1 barang harus dipilih!',
            'items.*.commodity_id.required' => 'Kolom Barang wajib diisi!',
            'items.*.commodity_id.exists' => 'Kolom Barang tidak valid!',
            'items.*.quantity.required' => 'Kolom jumlah wajib diisi!',
            'items.*.quantity.integer' => 'Kolom jumlah harus berupa angka!',
            'items.*.quantity.min' => 'Kolom jumlah minimal 1!',

            'time_start.required' => 'Kolom jam pinjam wajib diisi!',
            'time_start.date_format' => 'Kolom jam pinjam tidak valid!',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Backwards compatibility: allow single commodity_id + quantity input
        $items = $this->input('items');
        if (!$items) {
            if ($this->filled('commodity_id')) {
                $items = [[
                    'commodity_id' => (int) $this->input('commodity_id'),
                    'quantity' => (int) $this->input('quantity', 1),
                ]];
            }
        }

        $this->merge([
            'student_id' => auth('student')->id(),
            'items' => $items,
        ]);
    }
}
