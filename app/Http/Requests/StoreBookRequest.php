<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'judul'        => ['required', 'string', 'max:200'],
            'penulis'      => ['required', 'string', 'max:150'],
            'penerbit'     => ['required', 'string', 'max:150'],
            'tahun_terbit' => ['required', 'integer', 'min:1000', 'max:' . (date('Y') + 1)],
            'isbn'         => ['nullable', 'string', 'max:30'],
            'stok'         => ['required', 'integer', 'min:0'],
            'deskripsi'    => ['nullable', 'string'],
            'cover'        => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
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

