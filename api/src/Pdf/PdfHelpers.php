<?php

declare(strict_types=1);

namespace IepPlanner\Pdf;

use TCPDF;

trait PdfHelpers
{
    private const ACCENT = '#1c6b4a';
    private const INK = '#14201b';
    private const MUTED = '#4a5a53';
    private const RULE = '#c9d3ce';
    private const TINT = '#eef3f0';

    private function styles(): string
    {
        return '<style>
            h1 { font-size: 17pt; color: ' . self::INK . '; font-weight: bold; }
            h2 { font-size: 11.5pt; color: ' . self::ACCENT . '; font-weight: bold; }
            h3 { font-size: 10pt; color: ' . self::INK . '; font-weight: bold; }
            .muted { color: ' . self::MUTED . '; }
            .label { color: ' . self::MUTED . '; font-size: 8.5pt; }
            .small { font-size: 8.5pt; }
            td { color: ' . self::INK . '; }
        </style>';
    }

    private function newDocument(): IepDocument
    {
        $pdf = new IepDocument('P', 'mm', 'A4', true, 'UTF-8');
        $pdf->SetMargins(18, 20, 18);
        $pdf->SetHeaderMargin(9);
        $pdf->SetFooterMargin(12);
        $pdf->SetAutoPageBreak(true, 22);
        $pdf->setFontSubsetting(true);
        $pdf->SetFont('dejavusans', '', 9.5);
        $pdf->setCellHeightRatio(1.35);

        return $pdf;
    }

    private function writeTogether(TCPDF $pdf, string $html): void
    {
        $scratch = $this->newDocument();
        $scratch->AddPage();
        $top = $scratch->GetY();
        $scratch->writeHTML($html, true, false, true, false, '');
        $fitsOnOnePage = $scratch->getPage() === 1;
        $height = $scratch->GetY() - $top;

        $room = $pdf->getPageHeight() - $pdf->getBreakMargin() - $pdf->GetY();
        $atTop = $pdf->GetY() <= $pdf->getMargins()['top'] + 1;
        if ($fitsOnOnePage && $height > $room && !$atTop) {
            $pdf->AddPage();
        }
        $pdf->writeHTML($html, true, false, true, false, '');
    }

    private function heading(string $text): string
    {
        return '<h2>' . $this->e($text) . '</h2>';
    }

    private function fullName(array $learner): string
    {
        return trim($learner['first_name'] . ' ' . $learner['last_name']);
    }

    private function date(?string $iso): string
    {
        if ($iso === null || $iso === '') {
            return '';
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso);

        return $d === false ? $iso : $d->format('M j, Y');
    }

    private function e(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function multiline(string $text): string
    {
        return nl2br($this->e($text), false);
    }
}
