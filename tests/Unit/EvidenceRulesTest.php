<?php

namespace Tests\Unit;

use App\Helpers\EvidenceLinks;
use App\Services\FileUploadService;
use Tests\Support\EvidenceFixtures;
use Tests\TestCase;

/** Evidence upload rules (FileUploadService) and evidence link rules (EvidenceLinks); no database needed. */
class EvidenceRulesTest extends TestCase
{
    use EvidenceFixtures;

    private array $stored = [];

    protected function tearDown(): void
    {
        FileUploadService::removeSavedFiles($this->stored);
        $this->removeFixtureFiles();
        parent::tearDown();
    }

    public function test_allowed_files_are_stored_under_random_names_with_the_extension_of_their_content(): void
    {
        $cases = [
            ['pdf', 'Complaint Letter (signed).PDF', 'pdf', 'application/pdf'],
            ['png', 'screenshot.png', 'png', 'image/png'],
            ['jpeg', 'photo.JPEG', 'jpg', 'image/jpeg'],
            // A PNG saved as .jpg keeps the extension that matches what it really is.
            ['png', 'camera.jpg', 'png', 'image/png'],
            ['docx', 'Referral Memo.docx', 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        ];
        foreach ($cases as [$kind, $clientName, $extension, $mime]) {
            $upload = $this->fixtureUpload($kind, $clientName);
            $this->assertNull(FileUploadService::fileError($upload), $clientName);
            $saved = FileUploadService::storeLocally($upload, 'supporting');
            $this->stored[] = $saved;

            $this->assertMatchesRegularExpression('/^[0-9a-f]{32}\.' . $extension . '$/', $saved['stored_filename'], $clientName);
            $this->assertSame('storage/evidence/' . $saved['stored_filename'], $saved['file_path']);
            $this->assertSame($clientName, $saved['original_filename'], 'The chosen name is kept as display metadata.');
            $this->assertSame($mime, $saved['mime_type']);
            $this->assertSame('supporting', $saved['doc_type']);
            $this->assertFileExists(FileUploadService::storagePath($saved['file_path']));
        }
        $names = array_column($this->stored, 'stored_filename');
        $this->assertSame($names, array_unique($names));
    }

    public function test_disallowed_disguised_and_oversized_files_are_rejected(): void
    {
        $this->assertStringContainsString('not an allowed file type', (string) FileUploadService::fileError($this->fixtureUpload('png', 'animation.gif')));
        $this->assertStringContainsString('not an allowed file type', (string) FileUploadService::fileError($this->fixtureUpload('exe', 'setup.exe')));
        // Right extension, wrong content.
        $this->assertStringContainsString('does not contain', (string) FileUploadService::fileError($this->fixtureUpload('exe', 'evidence.pdf')));
        $this->assertStringContainsString('does not contain', (string) FileUploadService::fileError($this->fixtureUpload('html', 'statement.pdf')));
        $this->assertStringContainsString('does not contain', (string) FileUploadService::fileError($this->fixtureUpload('text', 'notes.docx')));
        $this->assertStringContainsString('larger than 5 MB', (string) FileUploadService::fileError($this->fixtureUpload('pdf', 'big.pdf', FileUploadService::MAX_BYTES + 1)));
        $this->assertNull(FileUploadService::fileError($this->fixtureUpload('pdf', 'exactly-5mb.pdf', FileUploadService::MAX_BYTES)));

        $this->expectExceptionMessage('does not contain');
        FileUploadService::storeLocally($this->fixtureUpload('html', 'statement.pdf'));
    }

    public function test_per_submission_limits_and_atomic_storage(): void
    {
        $tooMany = [];
        for ($i = 0; $i <= FileUploadService::MAX_FILES; $i++) $tooMany[] = $this->fixtureUpload('png', "photo-$i.png");
        $this->assertContains('You can attach up to ' . FileUploadService::MAX_FILES . ' files at a time.', FileUploadService::filesErrors($tooMany));

        // If one file of a batch fails, the ones already stored are removed again.
        $before = glob(FileUploadService::storagePath('storage/evidence') . DIRECTORY_SEPARATOR . '*');
        try {
            FileUploadService::storeAllLocally([$this->fixtureUpload('pdf', 'ok.pdf'), $this->fixtureUpload('exe', 'bad.pdf')]);
            $this->fail('A disguised file must stop the batch.');
        } catch (\Exception) {
        }
        $this->assertSame($before, glob(FileUploadService::storagePath('storage/evidence') . DIRECTORY_SEPARATOR . '*'));
    }

    public function test_display_names_drop_paths_and_control_characters(): void
    {
        $this->assertSame('passwd.pdf', FileUploadService::displayName('../../etc/passwd.pdf'));
        $this->assertSame('evil.pdf', FileUploadService::displayName("C:\\Users\\x\\ev\x00il.pdf"));
        $this->assertSame(255, mb_strlen(FileUploadService::displayName(str_repeat('a', 400) . '.pdf')));
        $this->assertStringEndsWith('.pdf', FileUploadService::displayName(str_repeat('a', 400) . '.pdf'));
    }

    public function test_limits_shown_beside_upload_fields_match_the_enforced_rules(): void
    {
        $this->assertSame('PDF, DOCX, JPG, JPEG or PNG', FileUploadService::typesLabel());
        $this->assertSame('.pdf,.docx,.jpg,.jpeg,.png', FileUploadService::acceptAttribute());
        $this->assertSame(5 * 1024 * 1024, FileUploadService::MAX_BYTES);
        $this->assertSame(FileUploadService::MAX_BYTES, FileUploadService::MAX_MB * 1024 * 1024);
        $this->assertGreaterThanOrEqual(FileUploadService::MAX_MB, FileUploadService::maxTotalMb());
    }

    public function test_evidence_links_accept_only_web_addresses(): void
    {
        $valid = [
            'https://www.facebook.com/groups/123/posts/456' => 'https://www.facebook.com/groups/123/posts/456',
            'https://drive.google.com/file/d/1AbC/view?usp=sharing' => 'https://drive.google.com/file/d/1AbC/view?usp=sharing',
            'http://example.org/page#part' => 'http://example.org/page#part',
            'facebook.com/share/p/xyz' => 'https://facebook.com/share/p/xyz',
            '  www.clsu.edu.ph  ' => 'https://www.clsu.edu.ph',
        ];
        foreach ($valid as $input => $expected) {
            $this->assertSame($expected, EvidenceLinks::normalize($input), $input);
        }
        foreach (['javascript:alert(1)', 'data:text/html,<script>alert(1)</script>', 'ftp://files.example.org/a', 'file:///C:/secret.txt',
                     'https://user:pass@evil.example.com/', 'http://localhost/admin', 'https://drive google.com/x', 'not a link', 'https://', '"https://x.com"'] as $input) {
            $this->assertNull(EvidenceLinks::normalize($input), $input);
        }
        $this->assertNull(EvidenceLinks::normalize('https://example.com/' . str_repeat('a', 2100)));

        $parsed = EvidenceLinks::fromInput(['https://Example.com/A', '', 'https://example.com/a', 'javascript:alert(1)', ['nested']]);
        $this->assertSame(['https://example.com/a'], $parsed['urls'], 'Blank and duplicate links are dropped.');
        $this->assertCount(1, $parsed['errors']);
        $this->assertStringContainsString('javascript:alert(1)', $parsed['errors'][0]);

        $many = array_map(fn ($i) => "https://example.com/$i", range(1, EvidenceLinks::MAX_LINKS + 1));
        $this->assertContains('You can add up to ' . EvidenceLinks::MAX_LINKS . ' evidence links.', EvidenceLinks::fromInput($many)['errors']);
        $this->assertSame('facebook.com', EvidenceLinks::host('https://www.facebook.com/x'));
    }
}
