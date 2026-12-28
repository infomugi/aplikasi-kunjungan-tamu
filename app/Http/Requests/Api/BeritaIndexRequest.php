<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class BeritaIndexRequest extends FormRequest
{
    /**
     * Endpoint API publik, tidak memerlukan otorisasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kategori' => is_string($this->kategori) ? trim($this->kategori) : $this->kategori,
            'wilayah' => is_string($this->wilayah) ? trim($this->wilayah) : $this->wilayah,
            'tag' => is_string($this->tag) ? trim($this->tag) : $this->tag,
            'cari' => is_string($this->cari) ? trim($this->cari) : $this->cari,
        ]);
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'wilayah' => ['nullable', 'string', 'max:50'],
            'tag' => ['nullable', 'string', 'max:50'],
            'cari' => ['nullable', 'string', 'max:100'],
            'urut' => ['nullable', 'string', 'in:terbaru,populer'],
        ];
    }

    public function messages(): array
    {
        return [
            'page.integer' => 'Parameter page harus berupa angka.',
            'page.min' => 'Parameter page minimal 1.',
            'per_page.integer' => 'Parameter per_page harus berupa angka.',
            'per_page.min' => 'Parameter per_page minimal 1.',
            'per_page.max' => 'Parameter per_page maksimal 50.',
            'kategori.max' => 'Parameter kategori maksimal 100 karakter.',
            'wilayah.max' => 'Parameter wilayah maksimal 50 karakter.',
            'tag.max' => 'Parameter tag maksimal 50 karakter.',
            'cari.max' => 'Parameter cari maksimal 100 karakter.',
            'urut.in' => 'Parameter urut hanya boleh terbaru atau populer.',
        ];
    }

    /**
     * Selalu balas 422 JSON dengan envelope konsisten, apa pun header Accept-nya.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'sukses' => false,
            'pesan' => 'Parameter tidak valid',
            'errors' => $validator->errors(),
        ], 422));
    }
}