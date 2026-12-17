<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

use IepPlanner\Pdf\IepPdf;
use IepPlanner\SampleData;

final class PdfTest extends ApiTestCase
{
    public function testSampleLearnerPrintsAsAPdf(): void
    {
        SampleData::seed($this->pdo, $this->config->demoEmail, '2026-12-01');
        $this->call('POST', '/api/auth/demo');
        $first = $this->call('GET', '/api/learners')->data()['learners'][0];

        $res = $this->call('GET', '/api/learners/' . $first['id'] . '/pdf');

        self::assertSame(200, $res->status);
        self::assertSame('application/pdf', $res->headers['Content-Type']);
        self::assertStringStartsWith('%PDF-', $res->body);
        self::assertStringContainsString('IEP-', $res->headers['Content-Disposition']);
        self::assertStringNotContainsString('"', substr($res->headers['Content-Disposition'], 22, -1), 'file name has no quotes inside');
    }

    public function testEmptyPlanStillPrints(): void
    {
        $this->registerTeacher('default', 'ana@school.ph');
        $learner = $this->createLearner(overrides: ['first_name' => '<b>Tag</b>', 'needs' => 'Needs & "quotes"']);

        $res = $this->call('GET', '/api/learners/' . $learner['id'] . '/pdf');

        self::assertSame(200, $res->status);
        self::assertStringStartsWith('%PDF-', $res->body);
    }

    public function testNamesAndNotesAreEscapedInThePdfHtml(): void
    {
        $this->registerTeacher('default', 'ana@school.ph');
        $learner = $this->createLearner(overrides: ['first_name' => '<img src=x>', 'needs' => '<tcpdf method="AddPage" />']);
        $full = $this->call('GET', '/api/learners/' . $learner['id'])->data()['learner'];

        $pdf = new IepPdf();
        $info = (new \ReflectionMethod($pdf, 'learnerInfo'))->invoke($pdf, $full, ['name' => 'T & <b>', 'school' => '']);
        $levels = (new \ReflectionMethod($pdf, 'presentLevels'))->invoke($pdf, $full);

        self::assertStringContainsString('&lt;img src=x&gt;', $info);
        self::assertStringNotContainsString('<img', $info);
        self::assertStringContainsString('T &amp; &lt;b&gt;', $info);
        self::assertStringNotContainsString('<tcpdf', $levels);
    }
}
