<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul'        => ['sometimes', 'required', 'string', 'max:200'],
            'penulis'      => ['sometimes', 'required', 'string', 'max:150'],
            'penerbit'     => ['sometimes', 'required', 'string', 'max:150'],
            'tahun_terbit' => ['sometimes', 'required', 'integer', 'min:1000', 'max:' . (date('Y') + 1)],
            'isbn'         => ['nullable', 'string', 'max:30'],
            'stok'         => ['sometimes', 'required', 'integer', 'min:0'],
            'deskripsi'    => ['nullable', 'string'],
            'cover'        => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'remove_cover' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'cover.max'      => 'Ukuran sampul maksimal 2 MB.',
            'cover.mimes'    => 'Tipe file sampul harus jpg, jpeg, atau png.',
            'cover.uploaded' => 'Sampul gagal diunggah, periksa ukuran file.',
        ];
    }
}

