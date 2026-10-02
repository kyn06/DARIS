<?php

namespace App\Services;

use FPDF;

/**
 * A4 acknowledgment slip for a staff-assisted complaint, with the same header
 * as the other DARIS reports. It carries only what the complainant needs to
 * follow up: no complaint narrative, people's statements, or evidence.
 */
class ComplaintAcknowledgmentPdf extends FPDF
{
    public const OFFICE_LINES = [
        'Office of Student Affairs - Student Discipline and Reformation Unit (SDRU)',
        'Central Luzon State University, Science City of Muñoz, Nueva Ecija',
    ];

    private string $logoPath;
    private string $printedAt;

    public function __construct(string $logoPath)
    {
        parent::__construct('P', 'mm', 'A4');
        $this->logoPath = $logoPath;
        $this->printedAt = date('F j, Y g:i A');
        $this->SetMargins(20, 18, 20);
        $this->SetAutoPageBreak(true, 22);
        $this->SetTitle('DARIS Complaint Acknowledgment');
        $this->SetAuthor('DARIS - Discipline and Reformation Information System');
    }

    public function Header(): void
    {
        if (is_file($this->logoPath)) $this->Image($this->logoPath, 20, 14, 22, 22);
        $this->SetTextColor(18, 60, 27);
        $this->SetY(15);
        $this->SetFont('Helvetica', 'B', 12);
        $this->Cell(0, 6, 'CENTRAL LUZON STATE UNIVERSITY', 0, 1, 'C');
        $this->SetFont('Helvetica', '', 9.5);
        $this->Cell(0, 5, 'Student Discipline and Reformation Unit (SDRU)', 0, 1, 'C');
        $this->SetFont('Helvetica', 'B', 10);
        $this->Cell(0, 5, 'Discipline and Reformation Information System (DARIS)', 0, 1, 'C');
        $this->SetDrawColor(26, 157, 0);
        $this->SetLineWidth(0.6);
        $this->Line(20, 40, 190, 40);
        $this->SetY(48);
    }

    public function Footer(): void
    {
        $this->SetY(-16);
        $this->SetDrawColor(190, 205, 187);
        $this->SetLineWidth(0.2);
        $this->Line(20, $this->GetY(), 190, $this->GetY());
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(83, 96, 82);
        $this->Cell(0, 6, $this->clean('System-generated acknowledgment | Printed ' . $this->printedAt), 0, 0, 'C');
    }

    /** @param array<array{0: string, 1: string}> $details label/value rows */
    public function render(string $caseNumber, array $details, string $message, ?array $claim, string $closing): string
    {
        $this->AddPage();
        $this->SetTextColor(18, 60, 27);
        $this->SetFont('Helvetica', 'B', 16);
        $this->Cell(0, 8, 'COMPLAINT ACKNOWLEDGMENT', 0, 1, 'C');
        $this->Ln(3);

        // Reference number, prominent.
        $this->SetFillColor(238, 246, 238);
        $this->SetDrawColor(26, 157, 0);
        $this->SetLineWidth(0.4);
        $this->SetFont('Helvetica', '', 9);
        $this->SetTextColor(47, 74, 44);
        $this->Cell(0, 7, 'Complaint Reference Number', 'LTR', 1, 'C', true);
        $this->SetFont('Helvetica', 'B', 18);
        $this->SetTextColor(18, 60, 27);
        $this->Cell(0, 11, $this->clean($caseNumber), 'LBR', 1, 'C', true);
        $this->Ln(6);

        $this->SetFont('Helvetica', '', 10.5);
        $this->SetTextColor(23, 32, 23);
        $this->MultiCell(0, 5.6, $this->clean($message));
        $this->Ln(4);

        $this->SetDrawColor(220, 229, 218);
        $this->SetLineWidth(0.2);
        foreach ($details as [$label, $value]) {
            $this->SetFont('Helvetica', '', 9.5);
            $this->SetTextColor(83, 96, 82);
            $this->Cell(50, 8, $this->clean($label), 'B', 0, 'L');
            $this->SetFont('Helvetica', 'B', 10);
            $this->SetTextColor(23, 32, 23);
            $this->Cell(0, 8, $this->clean($value), 'B', 1, 'L');
        }

        if ($claim) {
            $this->Ln(6);
            $this->SetDrawColor(26, 157, 0);
            $this->SetLineWidth(0.4);
            $this->SetFont('Helvetica', '', 9.5);
            $this->SetTextColor(47, 74, 44);
            $this->Cell(0, 7, 'DARIS claim code (keep it private; it can be used once)', 'LTR', 1, 'C');
            $this->SetFont('Courier', 'B', 20);
            $this->SetTextColor(18, 60, 27);
            $this->Cell(0, 10, $this->clean($claim['code']), 'LR', 1, 'C');
            $this->SetFont('Helvetica', '', 9);
            $this->SetTextColor(47, 74, 44);
            $this->Cell(0, 7, $this->clean('Valid until ' . $claim['valid_until']), 'LBR', 1, 'C');
            $this->Ln(3);
            $this->SetFont('Helvetica', 'B', 9.5);
            $this->SetTextColor(23, 32, 23);
            $this->Cell(0, 6, 'To track this complaint online (optional):', 0, 1);
            $this->SetFont('Helvetica', '', 9.5);
            foreach ($claim['steps'] as $number => $step) {
                $this->Cell(6, 5.4, ($number + 1) . '.', 0, 0);
                $this->MultiCell(0, 5.4, $this->clean($step));
            }
        }

        $this->Ln(6);
        $this->SetFont('Helvetica', '', 9.5);
        $this->SetTextColor(83, 96, 82);
        $this->MultiCell(0, 5.2, $this->clean($closing));
        $this->Ln(6);
        $this->SetFont('Helvetica', 'B', 9.5);
        $this->SetTextColor(18, 60, 27);
        foreach (self::OFFICE_LINES as $index => $line) {
            if ($index === 1) $this->SetFont('Helvetica', '', 9);
            $this->Cell(0, 5, $this->clean($line), 0, 1, 'L');
        }

        return $this->Output('S');
    }

    private function clean($value): string
    {
        return (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string) $value);
    }
}
