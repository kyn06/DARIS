<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Throwable;

/** Creates viewer-specific copies of image and PDF attachments. */
class AttachmentWatermarkService
{
    public static function stamp(string $contents, string $mimeType, array $user): ?string
    {
        return match ($mimeType) {
            'image/jpeg', 'image/png' => self::stampImage($contents, $mimeType, $user),
            'application/pdf' => self::stampPdf($contents, $user),
            default => null,
        };
    }

    private static function stampImage(string $contents, string $mimeType, array $user): ?string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return null;
        }

        $source = $contents === '' ? false : @imagecreatefromstring($contents);
        if ($source === false) {
            return null;
        }

        $width = (int) imagesx($source);
        $height = (int) imagesy($source);
        if ($width < 80 || $height < 80) {
            imagedestroy($source);
            return null;
        }

        $image = imagecreatetruecolor($width, $height);
        if (!$image) {
            imagedestroy($source);
            return null;
        }
        imagecopy($image, $source, 0, 0, 0, 0, $width, $height);
        imagedestroy($source);

        $stamp = self::stampText($user);
        $maxTextWidth = $width - 16;
        $font = 5;
        while ($font > 2 && imagefontwidth($font) * strlen($stamp) > $maxTextWidth) {
            $font--;
        }
        while (strlen($stamp) > 3 && imagefontwidth($font) * strlen($stamp) > $maxTextWidth) {
            $stamp = substr($stamp, 0, -4) . '...';
        }

        $stripHeight = max(imagefontheight($font) + 8, (int) round($height * 0.05));
        imagefilledrectangle($image, 0, $height - $stripHeight, $width, $height, (int) imagecolorallocate($image, 236, 241, 235));
        $textColor = (int) imagecolorallocate($image, 35, 48, 36);
        $x = max(8, (int) (($width - imagefontwidth($font) * strlen($stamp)) / 2));
        $y = $height - $stripHeight + max(3, (int) (($stripHeight - imagefontheight($font)) / 2));
        imagestring($image, $font, $x, $y, $stamp, $textColor);

        ob_start();
        $encoded = $mimeType === 'image/png' ? @imagepng($image) : @imagejpeg($image, null, 90);
        imagedestroy($image);
        $data = (string) ob_get_clean();

        return $encoded && $data !== '' ? $data : null;
    }

    private static function stampPdf(string $contents, array $user): ?string
    {
        try {
            $pdf = new Fpdi();
            $pdf->SetAutoPageBreak(false);
            $pageCount = $pdf->setSourceFile(StreamReader::createByString($contents));
            if ($pageCount < 1) {
                return null;
            }

            $stamp = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', self::stampText($user)) ?: 'Viewed by authorized user | DARIS';
            for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
                $template = $pdf->importPage($pageNumber);
                $size = $pdf->getTemplateSize($template);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($template);

                // A compact footer keeps the mark readable without obscuring the page body.
                $pdf->SetFillColor(236, 241, 235);
                $pdf->SetTextColor(35, 48, 36);
                $pdf->SetFont('Helvetica', 'B', 8);
                $pdf->SetXY(0, max(0, $size['height'] - 8));
                $pdf->Cell($size['width'], 8, $stamp, 0, 0, 'C', true);
            }

            return $pdf->Output('S');
        } catch (Throwable $exception) {
            Log::warning('DARIS could not watermark an evidence PDF.', ['exception' => $exception->getMessage()]);
            return null;
        }
    }

    private static function stampText(array $user): string
    {
        $name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if ($name === '') {
            $name = (string) ($user['email'] ?? 'User');
        }

        return sprintf('Viewed by %s (%s) | %s | DARIS', $name, (string) ($user['account_id'] ?? '-'), now()->format('M d, Y h:i A'));
    }
}
