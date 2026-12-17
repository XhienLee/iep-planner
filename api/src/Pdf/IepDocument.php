<?php

declare(strict_types=1);

namespace IepPlanner\Pdf;

use TCPDF;

class IepDocument extends TCPDF
{
    public string $learnerName = '';
    public bool $isSample = false;
    public string $headerTitle = 'IEP';

    public function Header(): void
    {
        if ($this->getPage() === 1) {
            return;
        }
        $this->SetFont('dejavusans', '', 7.5);
        $this->SetTextColor(74, 90, 83);
        $this->Cell(0, 6, $this->headerTitle . '  ·  ' . $this->learnerName, 0, 0, 'L');
    }

    public function Footer(): void
    {
        $this->SetY(-14);
        $this->SetFont('dejavusans', '', 7.5);
        $this->SetTextColor(74, 90, 83);
        $this->SetDrawColor(201, 211, 206);
        $this->Line(18, $this->GetY(), $this->getPageWidth() - 18, $this->GetY());
        $left = $this->isSample
            ? 'Sample learner made up for a demo. Not a real child.'
            : 'Confidential: holds personal information about a learner. Share only with the IEP team.';
        $this->Cell(130, 7, $left, 0, 0, 'L');
        $this->Cell(0, 7, $this->getAliasRightShift() . 'Page ' . $this->getAliasNumPage() . ' of ' . $this->getAliasNbPages(), 0, 0, 'R');
    }
}
