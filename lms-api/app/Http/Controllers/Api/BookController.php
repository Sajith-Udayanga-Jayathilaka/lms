<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Support\DashboardState;
use App\Services\BarcodeService;
use App\Services\BookBarcodePdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private readonly BookBarcodePdfService $barcodePdfService)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Book::query()->with('copies')->latest()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:50'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:9999'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $quantity = $data['quantity'] ?? 1;

        // Create the book
        $book = Book::query()->create($data);

        // Generate and create book copies with barcodes
        $barcodes = BarcodeService::generateMultiple($book, $quantity);
        foreach ($barcodes as $barcode) {
            BookCopy::create([
                'book_id' => $book->id,
                'barcode' => $barcode,
            ]);
        }

        DashboardState::touch();

        return response()->json([
            'data' => $book->load('copies'),
        ], 201);
    }

    public function show(Book $book): JsonResponse
    {
        return response()->json([
            'data' => $book->load('copies'),
        ]);
    }

    public function update(Request $request, Book $book): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'author' => ['sometimes', 'required', 'string', 'max:255'],
            'isbn' => ['nullable', 'string', 'max:50'],
            'published_year' => ['nullable', 'integer', 'min:1000', 'max:9999'],
            'quantity' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        // Handle quantity increase by creating new copies
        if (isset($data['quantity']) && $data['quantity'] > $book->quantity) {
            $quantityIncrease = $data['quantity'] - $book->quantity;
            $barcodes = BarcodeService::generateMultiple($book, $quantityIncrease);
            foreach ($barcodes as $barcode) {
                BookCopy::create([
                    'book_id' => $book->id,
                    'barcode' => $barcode,
                ]);
            }
        }

        $book->update($data);
        DashboardState::touch();

        return response()->json([
            'data' => $book->refresh()->load('copies'),
        ]);
    }

    public function destroy(Book $book): JsonResponse
    {
        $book->update([
            'is_active' => false,
            'is_deleted' => true,
        ]);

        DashboardState::touch();

        return response()->json([
            'data' => [
                'message' => 'Book archived successfully',
            ],
        ]);
    }

    public function exportAllBarcodes(): Response
    {
        $books = Book::query()->with('copies')->latest()->get();
        $pdfBytes = $this->barcodePdfService->generateAllBooks($books);
        $fileName = 'all-book-barcodes-' . now()->format('Y-m-d') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function exportBookBarcodes(Book $book): Response
    {
        $book->load('copies');
        $pdfBytes = $this->barcodePdfService->generateBookAllCopies($book);
        $fileName = 'book-' . $book->id . '-all-barcodes.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }

    public function exportBookCopyBarcode(Book $book, BookCopy $copy): Response
    {
        if ($copy->book_id !== $book->id) {
            abort(404, 'Copy not found for this book.');
        }

        $pdfBytes = $this->barcodePdfService->generateSingleCopy($book, $copy);
        $fileName = 'book-' . $book->id . '-copy-' . $copy->id . '-barcode.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
