<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Support\Collection;
use TCPDF;

class BookBarcodePdfService
{
    public function generateAllBooks(Collection $books): string
    {
        $pdf = $this->makePdf('All Book Barcodes');

        foreach ($books as $book) {
            $copies = $book->copies;
            if ($copies->isEmpty()) {
                continue;
            }

            $this->addSectionHeading($pdf, $book);
            foreach ($copies as $copy) {
                $this->addCopyCard($pdf, $book, $copy);
            }
        }

        if ($pdf->getNumPages() === 0) {
            $pdf->AddPage();
            $pdf->SetFont('helvetica', '', 12);
            $pdf->Write(0, 'No book copies available for barcode export.');
        }

        return $pdf->Output('', 'S');
    }

    public function generateBookAllCopies(Book $book): string
    {
        $pdf = $this->makePdf('Book Barcodes - ' . $book->title);
        $pdf->AddPage();
        $this->addSectionHeading($pdf, $book, false);

        foreach ($book->copies as $copy) {
            $this->addCopyCard($pdf, $book, $copy);
        }

        if ($book->copies->isEmpty()) {
            $pdf->SetFont('helvetica', '', 12);
            $pdf->Write(0, 'No copies found for this book.');
        }

        return $pdf->Output('', 'S');
    }

    public function generateSingleCopy(Book $book, BookCopy $copy): string
    {
        $pdf = $this->makePdf('Book Barcode - ' . $book->title);
        $pdf->AddPage();
        $this->addSectionHeading($pdf, $book, false);
        $this->addCopyCard($pdf, $book, $copy);

        return $pdf->Output('', 'S');
    }

    private function makePdf(string $title): TCPDF
    {
        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator(config('app.name'));
        $pdf->SetAuthor(config('app.name'));
        $pdf->SetTitle($title);
        $pdf->SetSubject('Book barcode export');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 10);

        return $pdf;
    }

    private function addSectionHeading(TCPDF $pdf, Book $book, bool $newPage = true): void
    {
        if ($newPage || $pdf->getPage() === 0) {
            $pdf->AddPage();
        }

        $pdf->SetFont('helvetica', 'B', 13);
        $pdf->SetTextColor(30, 30, 30);
        $pdf->Cell(0, 8, $this->safeText($book->title), 0, 1, 'L');

        $pdf->SetFont('helvetica', '', 10);
        $meta = 'Author: ' . $this->safeText($book->author) . '  |  ISBN: ' . ($book->isbn ?: 'N/A');
        $pdf->Cell(0, 6, $this->safeText($meta), 0, 1, 'L');
        $pdf->Ln(1.5);
    }

    private function addCopyCard(TCPDF $pdf, Book $book, BookCopy $copy): void
    {
        $x = 12;
        $width = 186;
        $height = 36;
        $y = $pdf->GetY();

        if (($y + $height + 5) > 287) {
            $pdf->AddPage();
            $y = $pdf->GetY();
        }

        $pdf->SetDrawColor(190, 190, 190);
        $pdf->RoundedRect($x, $y, $width, $height, 1.5, '1111');

        $pdf->SetXY($x + 3, $y + 3);
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(0, 5, 'Copy #' . $copy->id . ' - ' . $this->safeText($book->title), 0, 1, 'L');

        $pdf->SetXY($x + 3, $y + 8);
        $pdf->SetFont('helvetica', '', 9);
        $pdf->Cell(0, 5, 'Barcode: ' . $copy->barcode, 0, 1, 'L');

        $style = [
            'position' => '',
            'align' => 'L',
            'stretch' => false,
            'fitwidth' => true,
            'cellfitalign' => '',
            'border' => false,
            'hpadding' => 0,
            'vpadding' => 0,
            'fgcolor' => [0, 0, 0],
            'bgcolor' => false,
            'text' => false,
            'font' => 'helvetica',
            'fontsize' => 10,
            'stretchtext' => 4,
        ];

        $pdf->write1DBarcode($copy->barcode, 'C128', $x + 3, $y + 14, 115, 14, 0.35, $style, 'N');

        $pdf->SetXY($x + 3, $y + 30);
        $pdf->SetFont('helvetica', '', 8);
        $pdf->Cell(0, 4, $copy->barcode, 0, 1, 'L');

        $pdf->SetY($y + $height + 3);
    }

    private function safeText(string $value): string
    {
        return mb_strimwidth($value, 0, 120, '...');
    }
}
