<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Book::latest()->get());
    }

    public function store(StoreBookRequest $request): JsonResponse
    {
        $this->ensureAdmin($request);
        $data = $request->safe()->only([
            'judul',
            'penulis',
            'penerbit',
            'tahun_terbit',
            'isbn',
            'stok',
            'deskripsi',
        ]);

        if ($request->hasFile('cover')) {
            $data['cover'] = $this->storeCover($request->file('cover'));
        }

        $book = Book::create($data);

        return response()->json($book, 201);
    }

    public function show(int|string $id): JsonResponse
    {
        return response()->json($this->findBook($id));
    }

    public function update(UpdateBookRequest $request, int|string $id): JsonResponse
    {
        $this->ensureAdmin($request);
        $book = $this->findBook($id);
        $data = $request->safe()->only([
            'judul',
            'penulis',
            'penerbit',
            'tahun_terbit',
            'isbn',
            'stok',
            'deskripsi',
        ]);

        if ($request->hasFile('cover')) {
            $this->deleteCover($book);
            $data['cover'] = $this->storeCover($request->file('cover'));
        } elseif ($request->boolean('remove_cover')) {
            $this->deleteCover($book);
            $data['cover'] = null;
        }

        $book->update($data);

        return response()->json($book);
    }

    public function destroy(\Illuminate\Http\Request $request, int|string $id): JsonResponse
    {
        $this->ensureAdmin($request);
        $book = $this->findBook($id);
        $this->deleteCover($book);
        $book->delete();

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    public function cover(int|string $id): StreamedResponse
    {
        $book = $this->findBook($id);

        if (! $book->cover || ! Storage::disk('local')->exists($book->cover)) {
            abort(404, 'Sampul buku tidak ditemukan');
        }

        return Storage::disk('local')->response($book->cover, basename($book->cover), [], 'inline');
    }

    private function ensureAdmin(\Illuminate\Http\Request $request): void
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, 'Hanya admin yang dapat mengelola data buku.');
        }
    }

    private function findBook(int|string $id): Book
    {
        $book = Book::find($id);
        if (! $book) {
            abort(404, 'Buku tidak ditemukan');
        }

        return $book;
    }

    private function storeCover(UploadedFile $file): string
    {
        return $file->store('covers', 'local');
    }

    private function deleteCover(Book $book): void
    {
        if ($book->cover) {
            Storage::disk('local')->delete($book->cover);
        }
    }
}

