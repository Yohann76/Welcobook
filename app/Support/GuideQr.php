<?php

namespace App\Support;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PdfWriter;
use Endroid\QrCode\Writer\PngWriter;
use FPDF;
use Illuminate\Support\Str;

class GuideQr
{
    public const FORMATS = ['a4', 'a5'];

    /** Millimetres on paper. Keep a quiet zone on all four sides. */
    private const PRINT_SIZE = 70;

    private const PRINT_MARGIN = 10;

    /** Pixels for the host's on-screen QR code. */
    private const PREVIEW_SIZE = 280;

    private const PREVIEW_MARGIN = 40;

    private const FLYER_HEIGHT = 166;

    public static function png(string $url): string
    {
        return (new PngWriter)->write(self::code($url, self::PREVIEW_SIZE, self::PREVIEW_MARGIN))->getString();
    }

    /** Draw a one-page, vector QR flyer on the selected paper size. */
    public static function pdf(string $url, string $propertyName, string $format): string
    {
        $pdf = new FPDF('P', 'mm', strtoupper($format));
        $pdf->SetTitle('Welcobook - Livret d’accueil', true);
        $pdf->SetMargins(16, 16, 16);
        $pdf->AddPage();

        $outerSize = self::PRINT_SIZE + 2 * self::PRINT_MARGIN;

        $pdf->SetY(($pdf->GetPageHeight() - self::FLYER_HEIGHT) / 2);
        $pdf->SetTextColor(33, 75, 58);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 7, self::text('LIVRET D’ACCUEIL  /  WELCOME GUIDE'), 0, 1, 'C');
        $pdf->Ln(7);
        $pdf->SetTextColor(25, 30, 28);
        $pdf->SetFont('Helvetica', 'B', 23);
        $pdf->MultiCell(0, 10, self::text(Str::limit($propertyName, 55)), 0, 'C');

        $qrY = $pdf->GetY() + 6;
        $result = (new PdfWriter)->write(self::code($url, self::PRINT_SIZE, self::PRINT_MARGIN), options: [
            PdfWriter::WRITER_OPTION_PDF => $pdf,
            PdfWriter::WRITER_OPTION_X => ($pdf->GetPageWidth() - $outerSize) / 2,
            PdfWriter::WRITER_OPTION_Y => $qrY,
        ]);

        $pdf->SetY($qrY + $outerSize + 4);
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->MultiCell(0, 6, self::text('Scannez ce QR code avec votre téléphone.'), 0, 'C');
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->MultiCell(0, 6, 'Scan this QR code with your phone.', 0, 'C');
        $pdf->Ln(4);
        $pdf->SetFont('Helvetica', 'U', 11);
        $pdf->Cell(0, 6, 'Ouvrir le livret / Open the guide', 0, 1, 'C', false, $url);

        return $result->getString();
    }

    private static function code(string $url, int $size, int $margin): QrCode
    {
        return new QrCode(
            data: $url,
            encoding: new Encoding('ISO-8859-1'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: $margin,
            roundBlockSizeMode: RoundBlockSizeMode::None,
        );
    }

    /** The built-in PDF font uses Windows-1252; preserve French accents. */
    private static function text(string $value): string
    {
        return mb_convert_encoding($value, 'Windows-1252', 'UTF-8');
    }
}
