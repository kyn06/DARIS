<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use ZipArchive;

/**
 * Small real files for upload tests (content sniffing needs genuine bytes),
 * wrapped as UploadedFile in test mode so they can be moved like real uploads.
 */
trait EvidenceFixtures
{
    private array $fixtureFiles = [];

    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    private const JPEG_1X1 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAAMCAgICAgMCAgIDAwMDBAYEBAQEBAgGBgUGCQgKCgkICQkKDA8MCgsOCwkJDRENDg8QEBEQCgwSExIQEw8QEBD/yQALCAABAAEBAREA/8wABgAQEAX/2gAIAQEAAD8A0s8g/9k=';

    /** @param string $kind pdf | png | jpeg | docx | exe | html | text */
    protected function fixtureUpload(string $kind, string $clientName, int $padToBytes = 0): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'daris-ev-');
        $this->fixtureFiles[] = $path;
        match ($kind) {
            'pdf' => file_put_contents($path, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n"),
            'png' => file_put_contents($path, base64_decode(self::PNG_1X1)),
            'jpeg' => file_put_contents($path, base64_decode(self::JPEG_1X1)),
            'docx' => $this->writeDocx($path),
            'exe' => file_put_contents($path, "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xFF\xFF\x00\x00" . str_repeat("\x00", 64) . 'This program cannot be run in DOS mode.'),
            'html' => file_put_contents($path, "<!DOCTYPE html><html><body><script>alert(1)</script></body></html>\n"),
            default => file_put_contents($path, "plain text\n"),
        };
        if ($padToBytes > 0 && filesize($path) < $padToBytes) {
            // Padding after %%EOF keeps a PDF a PDF.
            file_put_contents($path, str_repeat(' ', $padToBytes - filesize($path)), FILE_APPEND);
        }
        clearstatcache(true, $path);

        return new UploadedFile($path, $clientName, null, null, true);
    }

    private function writeDocx(string $path): void
    {
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Referral memo</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();
    }

    protected function removeFixtureFiles(): void
    {
        foreach ($this->fixtureFiles as $path) {
            if (is_file($path)) @unlink($path);
        }
        $this->fixtureFiles = [];
    }
}
