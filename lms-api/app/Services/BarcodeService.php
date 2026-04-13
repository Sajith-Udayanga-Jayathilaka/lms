<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Support\Str;

class BarcodeService
{
    /**
     * Generate a barcode for a book copy
     * Format: ISBN-CopyNumber or RANDOM-UUID if ISBN not available
     */
    public static function generate(Book $book, int $copyNumber): string
    {
        if ($book->isbn) {
            // Use ISBN-based barcode: ISBN + copy number (e.g., 978-0-123456-78-9-01)
            return $book->isbn . '-' . str_pad($copyNumber, 3, '0', STR_PAD_LEFT);
        }

        // Fallback: Use UUID if no ISBN available
        return 'BC-' . Str::upper(Str::random(12));
    }

    /**
     * Generate barcodes for multiple copies
     */
    public static function generateMultiple(Book $book, int $quantity): array
    {
        $barcodes = [];
        // Get the current count of copies for this book
        $currentCopyCount = $book->copies()->count() + 1;

        for ($i = 0; $i < $quantity; $i++) {
            $copyNumber = $currentCopyCount + $i;
            $barcode = self::generate($book, $copyNumber);
            
            // Ensure uniqueness (retry if duplicate exists)
            while (BookCopy::withoutGlobalScopes()->where('barcode', $barcode)->exists()) {
                if ($book->isbn) {
                    $copyNumber++;
                    $barcode = self::generate($book, $copyNumber);
                } else {
                    $barcode = 'BC-' . Str::upper(Str::random(12));
                }
            }

            $barcodes[] = $barcode;
        }

        return $barcodes;
    }
}
