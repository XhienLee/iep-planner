<?php

declare(strict_types=1);

namespace IepPlanner\Pdf;

use IepPlanner\Catalog;

final class QuarterReportPdf
{
    use PdfHelpers;

    private const CHECKS_PER_GOAL = 3;

    public function render(array $learner, array $teacher, int $quarter, string $from, string $to, string $remarks = ''): string
    {
        $pdf = $this->newDocument();
        $pdf->headerTitle = 'Quarterly report';
        $pdf->learnerName = $this->fullName($learner);
        $pdf->isSample = (bool) ($learner['is_sample'] ?? false);
        $pdf->SetCreator('IEP Planner');
        $pdf->SetAuthor((string) ($teacher['name'] ?? ''));
        $pdf->SetTitle('Quarterly progress report - ' . $pdf->learnerName);
        $pdf->SetFont('dejavusans', '', 9);
        $pdf->AddPage();

        $styles = $this->styles();
        $pdf->writeHTML($styles . $this->title($learner, $teacher, $quarter, $from, $to), true, false, true, false, '');
        foreach ($this->goalBlocks($learner, $from, $to) as $block) {
            $this->writeTogether($pdf, $styles . $block);
        }
        $this->writeTogether($pdf, $styles . $this->closing($remarks));

        return $pdf->Output('', 'S');
    }

    private function title(array $learner, array $teacher, int $quarter, string $from, string $to): string
    {
        $grade = trim($learner['grade_level'] . ($learner['section'] !== '' ? ' - ' . $learner['section'] : ''));
        $line = array_filter([
            $grade,
            $learner['school_year'] !== '' ? 'School year ' . $learner['school_year'] : '',
            'Prepared by ' . (string) ($teacher['name'] ?? ''),
        ]);

        return '<h1>Quarterly progress report</h1>'
            . '<div><b>' . $this->e($this->fullName($learner)) . '</b> <span class="muted">&nbsp;' . $this->e(implode('  ·  ', $line)) . '</span></div>'
            . '<div class="muted">' . $this->e(self::ordinal($quarter) . ' quarter, ' . $this->date($from) . ' to ' . $this->date($to)) . '<br>'
            . '<span class="small">Rating scale: ' . $this->e(implode('  ·  ', array_map(
                static fn ($v, $l) => $v . ' ' . $l,
                array_keys(Catalog::RATINGS),
                array_values(Catalog::RATINGS),
            ))) . '</span></div><br>';
    }

    private function goalBlocks(array $learner, string $from, string $to): array
    {
        if ($learner['goals'] === []) {
            return ['<div class="muted">No goals yet. Add goals to the plan to report on them.</div><br>'];
        }
        $blocks = [];
        foreach ($learner['goals'] as $n => $goal) {
            $checks = array_values(array_filter(
                $goal['progress'],
                static fn ($p) => $p['entry_date'] >= $from && $p['entry_date'] <= $to,
            ));
            $area = Catalog::GOAL_AREAS[$goal['area']] ?? $goal['area'];
            $html = '<table cellpadding="4" cellspacing="0"><tr><td style="background-color:' . self::TINT . ';">'
                . '<b>Goal ' . ($n + 1) . '</b> <span class="muted">&nbsp;' . $this->e($area) . '</span><br>'
                . $this->multiline($goal['statement'])
                . '</td></tr></table>';

            $html .= '<table cellpadding="2" cellspacing="0">'
                . $this->fact('This quarter', $this->movement($checks))
                . $this->fact('Steps met', $this->stepsMet($goal['objectives']))
                . $this->fact('Next step', $this->nextStep($goal['objectives']))
                . '</table>';

            if ($checks !== []) {
                $shown = array_slice($checks, -self::CHECKS_PER_GOAL);
                $html .= '<table cellpadding="2" cellspacing="0">'
                    . '<tr><td width="18%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Date</td>'
                    . '<td width="22%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Rating</td>'
                    . '<td width="60%" class="label" style="border-bottom:0.3pt solid ' . self::RULE . ';">Notes</td></tr>';
                foreach ($shown as $p) {
                    $html .= '<tr nobr="true"><td width="18%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->e($this->date($p['entry_date'])) . '</td>'
                        . '<td width="22%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $p['rating'] . ' ' . $this->e(Catalog::RATINGS[$p['rating']] ?? '') . '</td>'
                        . '<td width="60%" style="border-bottom:0.3pt solid ' . self::RULE . ';">' . $this->multiline($p['note'] !== '' ? $p['note'] : '-') . '</td></tr>';
                }
                $html .= '</table>';
                $hidden = count($checks) - count($shown);
                if ($hidden > 0) {
                    $html .= '<div class="small muted">' . ($hidden === 1 ? '1 earlier check this quarter is' : $hidden . ' earlier checks this quarter are') . ' in the app.</div>';
                }
            }
            $blocks[] = $html . '<br>';
        }

        return $blocks;
    }

    private function closing(string $remarks): string
    {
        $html = '<h3>Teacher\'s remarks</h3>';
        $html .= $remarks !== ''
            ? '<div>' . $this->multiline($remarks) . '</div>'
            : '<table cellpadding="6" cellspacing="0">'
                . str_repeat('<tr><td style="border-bottom:0.3pt solid ' . self::RULE . ';">&nbsp;</td></tr>', 3)
                . '</table>';

        return $html . '<br><br><table cellpadding="4" cellspacing="0"><tr>'
            . '<td width="34%" style="border-top:0.5pt solid ' . self::INK . ';" class="label">Class adviser</td><td width="6%"></td>'
            . '<td width="34%" style="border-top:0.5pt solid ' . self::INK . ';" class="label">Parent or guardian</td><td width="6%"></td>'
            . '<td width="20%" style="border-top:0.5pt solid ' . self::INK . ';" class="label">Date</td>'
            . '</tr></table>';
    }

    private function fact(string $label, string $value): string
    {
        return '<tr><td width="18%" class="label">' . $this->e($label) . '</td><td width="82%">' . $this->e($value) . '</td></tr>';
    }

    private function movement(array $checks): string
    {
        if ($checks === []) {
            return 'No checks were logged this quarter.';
        }
        $first = $checks[0];
        $last = $checks[count($checks) - 1];
        $count = count($checks) === 1 ? '1 check' : count($checks) . ' checks';
        $latest = Catalog::RATINGS[$last['rating']] ?? '';
        if (count($checks) === 1) {
            return $count . '. Rated ' . $latest . ' on ' . $this->date($last['entry_date']) . '.';
        }
        $change = (int) $last['rating'] - (int) $first['rating'];
        $moved = match (true) {
            $change > 0 => 'up ' . $change . ($change === 1 ? ' level' : ' levels'),
            $change < 0 => 'down ' . -$change . ($change === -1 ? ' level' : ' levels'),
            default => 'no change',
        };

        return $count . '. From ' . (Catalog::RATINGS[$first['rating']] ?? '') . ' to ' . $latest . ' (' . $moved . ').';
    }

    private function stepsMet(array $steps): string
    {
        if ($steps === []) {
            return 'No steps written yet.';
        }

        return count(array_filter($steps, static fn ($s) => $s['done'])) . ' of ' . count($steps);
    }

    private function nextStep(array $steps): string
    {
        foreach ($steps as $s) {
            if (!$s['done']) {
                return $s['description'];
            }
        }

        return $steps === [] ? 'Add steps toward this goal.' : 'All steps are met. Plan what comes next at the review.';
    }

    private static function ordinal(int $n): string
    {
        return [1 => 'First', 2 => 'Second', 3 => 'Third', 4 => 'Fourth'][$n] ?? (string) $n;
    }
}
