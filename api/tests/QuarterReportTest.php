<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

use DateTimeImmutable;
use IepPlanner\Http\Request;
use IepPlanner\Http\Response;
use IepPlanner\Pdf\QuarterReportPdf;
use IepPlanner\Quarters;

final class QuarterReportTest extends ApiTestCase
{
    public function testPlanDatesSplitIntoFourQuartersThatMeet(): void
    {
        $quarters = Quarters::forLearner(['iep_start' => '2026-07-01', 'iep_end' => '2027-03-31']);

        self::assertSame([1, 2, 3, 4], array_column($quarters, 'quarter'));
        self::assertSame('2026-07-01', $quarters[0]['from']);
        self::assertSame('2027-03-31', $quarters[3]['to']);
        for ($i = 1; $i < 4; $i++) {
            $dayAfter = (new DateTimeImmutable($quarters[$i - 1]['to']))->modify('+1 day')->format('Y-m-d');
            self::assertSame($dayAfter, $quarters[$i]['from'], 'no gap or overlap');
        }
    }

    public function testWithoutPlanDatesTheSchoolYearIsUsed(): void
    {
        $fromYear = Quarters::forLearner(['iep_start' => null, 'iep_end' => null, 'school_year' => '2026-2027']);
        self::assertSame('2026-06-01', $fromYear[0]['from']);
        self::assertSame('2027-03-31', $fromYear[3]['to']);

        $nothing = Quarters::forLearner(['school_year' => 'next year'], new DateTimeImmutable('2027-02-10'));
        self::assertSame('2026-06-01', $nothing[0]['from'], 'February belongs to the year that started the June before');
    }

    public function testTheReportPrintsForTheTeacherOnly(): void
    {
        $this->registerTeacher('default', 'ana@school.ph');
        $learner = $this->createLearner(overrides: ['iep_start' => '2026-07-01', 'iep_end' => '2027-03-31']);
        $id = $learner['id'];

        $quarters = $this->call('GET', "/api/learners/$id/quarters")->data()['quarters'];
        self::assertCount(4, $quarters);

        $res = $this->get("/api/learners/$id/report", ['quarter' => '2', 'remarks' => 'Reads at home with his aunt.']);
        self::assertSame(200, $res->status, $res->body);
        self::assertSame('application/pdf', $res->headers['Content-Type']);
        self::assertStringStartsWith('%PDF-', $res->body);
        self::assertStringContainsString('Quarter-2-report-Cruz-Ana', $res->headers['Content-Disposition']);

        self::assertSame(422, $this->get("/api/learners/$id/report", ['quarter' => '5'])->status);
        $backwards = $this->get("/api/learners/$id/report", ['quarter' => '1', 'from' => '2026-09-01', 'to' => '2026-08-01']);
        self::assertSame(422, $backwards->status);
        self::assertArrayHasKey('to', $backwards->data()['fields']);

        $this->registerTeacher('other', 'ben@school.ph');
        self::assertSame(404, $this->get("/api/learners/$id/report", ['quarter' => '1'], 'other')->status);
        self::assertSame(404, $this->call('GET', "/api/learners/$id/quarters", [], 'other')->status);
    }

    public function testEachGoalShowsOnlyThisQuartersChecksAndTheNextStep(): void
    {
        $pdf = new QuarterReportPdf();
        $goal = [
            'area' => 'reading', 'statement' => 'Reads 16 of 20 words.',
            'objectives' => [
                ['description' => 'Blends sounds.', 'done' => true],
                ['description' => 'Reads <short a> words.', 'done' => false],
            ],
            'progress' => [
                ['entry_date' => '2026-07-20', 'rating' => 0, 'note' => 'Last quarter'],
                ['entry_date' => '2026-10-05', 'rating' => 1, 'note' => 'Needs help'],
                ['entry_date' => '2026-11-30', 'rating' => 3, 'note' => 'Read 14 words'],
            ],
        ];
        $blocks = (new \ReflectionMethod($pdf, 'goalBlocks'))->invoke($pdf, ['goals' => [$goal]], '2026-09-30', '2026-12-29');

        self::assertCount(1, $blocks);
        self::assertStringContainsString('2 checks. From Beginning to Nearly there (up 2 levels).', $blocks[0]);
        self::assertStringNotContainsString('Last quarter', $blocks[0]);
        self::assertStringContainsString('1 of 2', $blocks[0]);
        self::assertStringContainsString('Reads &lt;short a&gt; words.', $blocks[0]);
    }

    private function get(string $path, array $query, string $as = 'default'): Response
    {
        return $this->browser($as)->handle(new Request('GET', $path, $query));
    }
}
