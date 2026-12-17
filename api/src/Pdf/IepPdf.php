<?php

declare(strict_types=1);

namespace IepPlanner\Pdf;

use IepPlanner\Catalog;
use TCPDF;

final class IepPdf
{
    private const ACCENT = '#1c6b4a';
    private const INK = '#14201b';
    private const MUTED = '#4a5a53';
    private const RULE = '#c9d3ce';
    private const TINT = '#eef3f0';

    public function render(array $learner, array $teacher): string
    {
        $pdf = $this->newDocument();
        $pdf->learnerName = $this->fullName($learner);
        $pdf->isSample = (bool) ($learner['is_sample'] ?? false);
        $pdf->SetCreator('IEP Planner');
        $pdf->SetAuthor((string) ($teacher['name'] ?? ''));
        $pdf->SetTitle('IEP - ' . $pdf->learnerName);
        $pdf->AddPage();

        $styles = $this->styles();
        $pdf->writeHTML($styles . $this->titleBlock($learner, $teacher) . $this->learnerInfo($learner, $teacher) . $this->presentLevels($learner), true, false, true, false, '');
        foreach ($this->goalBlocks($learner) as $block) {
            $this->writeTogether($pdf, $styles . $block);
        }
        $pdf->writeHTML($styles . $this->supports($learner), true, false, true, false, '');
        foreach ($this->progressBlocks($learner) as $block) {
            $this->writeTogether($pdf, $styles . $block);
        }
        $this->writeTogether($pdf, $styles . $this->team($learner));

        return $pdf->Output('', 'S');
    }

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

    private function titleBlock(array $learner, array $teacher): string
    {
        $period = $this->period($learner);
        $sub = array_filter([
            $learner['school_year'] !== '' ? 'School year ' . $learner['school_year'] : null,
            $period !== '' ? 'Plan period ' . $period : null,
        ]);

        return '<h1>Individualized Education Program</h1>'
            . '<div class="muted">' . $this->e($this->fullName($learner))
            . ($sub !== [] ? ' &nbsp;&middot;&nbsp; ' . $this->e(implode('  ·  ', $sub)) : '') . '</div>'
            . '<br>';
    }

    private function learnerInfo(array $learner, array $teacher): string
    {
        $grade = trim($learner['grade_level'] . ($learner['section'] !== '' ? ' - ' . $learner['section'] : ''));
        $rows = [
            ['Learner', $this->fullName($learner), 'Birth date', $this->date($learner['birth_date'])],
            ['Grade and section', $grade, 'School year', $learner['school_year']],
            ['School', $learner['school_name'] !== '' ? $learner['school_name'] : (string) ($teacher['school'] ?? ''), 'Prepared by', (string) ($teacher['name'] ?? '')],
            ['Plan starts', $this->date($learner['iep_start']), 'Plan ends', $this->date($learner['iep_end'])],
            ['Next review', $this->date($learner['review_date']), 'Assessment', Catalog::ASSESSMENT_STATUSES[$learner['assessment_status']] ?? ''],
        ];
        $html = $this->heading('1. Learner information')
            . '<table cellpadding="5" cellspacing="0" border="0" style="border-top:0.3pt solid ' . self::RULE . ';">';
        foreach ($rows as [$l1, $v1, $l2, $v2]) {
            $html .= '<tr>'
                . '<td width="18%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($l1) . '</td>'
                . '<td width="32%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($v1 !== '' ? $v1 : '-') . '</td>'
                . '<td width="18%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($l2) . '</td>'
                . '<td width="32%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($v2 !== '' ? $v2 : '-') . '</td>'
                . '</tr>';
        }
        $html .= '<tr><td width="18%" class="label">Disability or learning needs</td><td width="82%">'
            . $this->multiline($learner['needs']) . '</td></tr>';

        return $html . '</table><br>';
    }

    private function presentLevels(array $learner): string
    {
        $html = $this->heading('2. Present levels of performance');
        foreach ([
            'Strengths and interests' => $learner['strengths'],
            'Academic performance' => $learner['present_academic'],
            'Functional performance (communication, behavior, daily living)' => $learner['present_functional'],
            'Input from the family' => $learner['family_input'],
        ] as $label => $text) {
            $html .= '<h3>' . $this->e($label) . '</h3>'
                . '<div>' . ($text !== '' ? $this->multiline($text) : '<span class="muted">Not written yet.</span>') . '</div>';
        }

        return $html . '<br>';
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

    private function goalBlocks(array $learner): array
    {
        $blocks = [];
        $html = $this->heading('3. Annual goals and short-term objectives');
        if ($learner['goals'] === []) {
            return [$html . '<div class="muted">No goals yet.</div><br>'];
        }
        foreach ($learner['goals'] as $n => $goal) {
            $area = Catalog::GOAL_AREAS[$goal['area']] ?? $goal['area'];
            $html .= '<table cellpadding="6" cellspacing="0"><tr><td style="background-color:' . self::TINT . ';">'
                . '<b>Goal ' . ($n + 1) . '</b> <span class="muted">&nbsp;' . $this->e($area) . '</span><br>'
                . $this->multiline($goal['statement'])
                . '</td></tr></table>';
            $facts = array_filter([
                'Baseline' => $goal['baseline'],
                'Criteria for success' => $goal['criteria'],
                'How progress is measured' => $goal['method'],
            ], static fn ($v) => $v !== '');
            if ($facts !== []) {
                $html .= '<table cellpadding="3" cellspacing="0">';
                foreach ($facts as $label => $value) {
                    $html .= '<tr><td width="26%" class="label">' . $this->e($label) . '</td><td width="74%">' . $this->multiline($value) . '</td></tr>';
                }
                $html .= '</table>';
            }
            if ($goal['objectives'] !== []) {
                $html .= '<table cellpadding="4" cellspacing="0">'
                    . '<tr><td width="6%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">#</td>'
                    . '<td width="66%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Short-term objective</td>'
                    . '<td width="17%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Target date</td>'
                    . '<td width="11%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Met</td></tr>';
                foreach ($goal['objectives'] as $i => $o) {
                    $html .= '<tr nobr="true"><td width="6%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . ($n + 1) . '.' . ($i + 1) . '</td>'
                        . '<td width="66%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->multiline($o['description']) . '</td>'
                        . '<td width="17%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($this->date($o['target_date']) ?: '-') . '</td>'
                        . '<td width="11%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . ($o['done'] ? '☑ Yes' : '☐') . '</td></tr>';
                }
                $html .= '</table>';
            }
            $blocks[] = $html . '<br>';
            $html = '';
        }

        return $blocks;
    }

    private function supports(array $learner): string
    {
        $html = $this->heading('4. Accommodations, modifications and services');
        if ($learner['supports'] === []) {
            return $html . '<div class="muted">No supports chosen yet.</div><br>';
        }
        $grouped = [];
        foreach ($learner['supports'] as $s) {
            $grouped[$s['category']][] = $s;
        }
        $html .= '<table cellpadding="4" cellspacing="0">';
        foreach (Catalog::SUPPORT_CATEGORIES as $key => $label) {
            if (!isset($grouped[$key])) {
                continue;
            }
            $items = '';
            foreach ($grouped[$key] as $s) {
                $items .= '&bull;&nbsp; ' . $this->e($s['label'])
                    . ($s['note'] !== '' ? ' <span class="muted">(' . $this->e($s['note']) . ')</span>' : '') . '<br>';
            }
            $html .= '<tr nobr="true"><td width="30%" class="label" style="border-top:0.3pt solid ' . self::RULE . ';">' . $this->e($label) . '</td>'
                . '<td width="70%" style="border-top:0.3pt solid ' . self::RULE . ';">' . $items . '</td></tr>';
        }

        return $html . '</table><br>';
    }

    private function progressBlocks(array $learner): array
    {
        $blocks = [];
        $key = [];
        foreach (Catalog::RATINGS as $value => $label) {
            $key[] = $value . ' ' . $label;
        }
        $html = $this->heading('5. Progress monitoring')
            . '<div class="small muted">Rating key: ' . $this->e(implode('   ·   ', $key)) . '</div>';
        if ($learner['goals'] === []) {
            return [$html . '<br>'];
        }
        foreach ($learner['goals'] as $n => $goal) {
            $entries = $goal['progress'];
            $latest = $entries === [] ? null : $entries[count($entries) - 1];
            $html .= '<h3>Goal ' . ($n + 1) . ' <span class="muted" style="font-weight:normal;">&nbsp;'
                . $this->e($latest === null ? 'No progress recorded yet' : 'Latest: ' . Catalog::RATINGS[$latest['rating']] . ' on ' . $this->date($latest['entry_date']))
                . '</span></h3>';
            $recent = array_slice($entries, -12);
            $html .= '<table cellpadding="4" cellspacing="0">'
                . '<tr><td width="20%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Date</td>'
                . '<td width="22%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Rating</td>'
                . '<td width="58%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Notes</td></tr>';
            if ($recent === []) {
                for ($i = 0; $i < 3; $i++) {
                    $html .= '<tr><td style="border-bottom:0.3pt solid ' . self::RULE . ';">&nbsp;</td><td style="border-bottom:0.3pt solid ' . self::RULE . ';"></td><td style="border-bottom:0.3pt solid ' . self::RULE . ';"></td></tr>';
                }
            }
            foreach ($recent as $p) {
                $html .= '<tr nobr="true"><td width="20%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($this->date($p['entry_date'])) . '</td>'
                    . '<td width="22%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $p['rating'] . ' ' . $this->e(Catalog::RATINGS[$p['rating']]) . '</td>'
                    . '<td width="58%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->multiline($p['note']) . '</td></tr>';
            }
            $blocks[] = $html . '</table><br>';
            $html = '';
        }

        return $blocks;
    }

    private function team(array $learner): string
    {
        $members = $learner['team'];
        if ($members === []) {
            $members = array_map(static fn ($role) => ['role' => $role, 'name' => ''], ['Class adviser', 'Parent or guardian', 'School head']);
        }
        $html = $this->heading('6. IEP team and signatures')
            . '<div class="small muted">Each member signs to show they took part in writing this plan.</div><br>'
            . '<table cellpadding="6" cellspacing="0">'
            . '<tr><td width="24%" class="label">Role</td><td width="30%" class="label">Name</td>'
            . '<td width="30%" class="label">Signature</td><td width="16%" class="label">Date</td></tr>';
        foreach ($members as $m) {
            $html .= '<tr><td width="24%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($m['role']) . '</td>'
                . '<td width="30%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($m['name']) . '</td>'
                . '<td width="30%" style="border-bottom:0.5pt solid ' . self::INK . ';"><br><br></td>'
                . '<td width="16%" style="border-bottom:0.5pt solid ' . self::INK . ';"></td></tr>';
        }

        return $html . '</table>';
    }

    private function heading(string $text): string
    {
        return '<h2>' . $this->e($text) . '</h2>';
    }

    private function fullName(array $learner): string
    {
        return trim($learner['first_name'] . ' ' . $learner['last_name']);
    }

    private function period(array $learner): string
    {
        if ($learner['iep_start'] === null && $learner['iep_end'] === null) {
            return '';
        }

        return $this->date($learner['iep_start']) . ' to ' . $this->date($learner['iep_end']);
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
