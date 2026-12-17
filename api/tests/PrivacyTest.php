<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

final class PrivacyTest extends ApiTestCase
{
    private array $learner;
    private int $goalId;
    private int $objectiveId;
    private int $progressId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registerTeacher('owner', 'owner@school.ph');
        $this->registerTeacher('other', 'other@school.ph');

        $this->learner = $this->createLearner('owner');
        $res = $this->call('POST', '/api/learners/' . $this->learner['id'] . '/goals', [
            'area' => 'math', 'statement' => 'Count to 20', 'objectives' => [['description' => 'Count to 10']],
        ], 'owner');
        $goal = $res->data()['learner']['goals'][0];
        $this->goalId = $goal['id'];
        $this->objectiveId = $goal['objectives'][0]['id'];
        $res = $this->call('POST', '/api/goals/' . $this->goalId . '/progress', ['entry_date' => '2026-10-01', 'rating' => 1], 'owner');
        $this->progressId = $res->data()['learner']['goals'][0]['progress'][0]['id'];
    }

    public function testOtherTeacherSeesAnEmptyList(): void
    {
        self::assertSame([], $this->call('GET', '/api/learners', [], 'other')->data()['learners']);
    }

    public function testOtherTeacherCannotReachAnyRecord(): void
    {
        $id = $this->learner['id'];
        $attempts = [
            ['GET', "/api/learners/$id", []],
            ['GET', "/api/learners/$id/pdf", []],
            ['PUT', "/api/learners/$id", $this->learnerInput(['first_name' => 'Changed'])],
            ['PUT', "/api/learners/$id/supports", ['supports' => []]],
            ['PUT', "/api/learners/$id/team", ['team' => []]],
            ['POST', "/api/learners/$id/goals", ['area' => 'math', 'statement' => 'x']],
            ['PUT', "/api/goals/{$this->goalId}", ['area' => 'math', 'statement' => 'Changed']],
            ['POST', "/api/goals/{$this->goalId}/objectives", ['description' => 'x']],
            ['POST', "/api/goals/{$this->goalId}/progress", ['entry_date' => '2026-10-02', 'rating' => 4]],
            ['PUT', "/api/objectives/{$this->objectiveId}", ['description' => 'Changed']],
            ['DELETE', "/api/objectives/{$this->objectiveId}", []],
            ['DELETE', "/api/progress/{$this->progressId}", []],
            ['DELETE', "/api/goals/{$this->goalId}", []],
            ['DELETE', "/api/learners/$id", []],
        ];
        foreach ($attempts as [$method, $path, $body]) {
            $res = $this->call($method, $path, $body, 'other');
            self::assertSame(404, $res->status, "$method $path should be hidden from other teachers");
        }

        $mine = $this->call('GET', "/api/learners/$id", [], 'owner')->data()['learner'];
        self::assertSame('Ana', $mine['first_name']);
        self::assertSame('Count to 20', $mine['goals'][0]['statement']);
        self::assertCount(1, $mine['goals'][0]['objectives']);
        self::assertCount(1, $mine['goals'][0]['progress']);
    }

    public function testDeletingALearnerRemovesEverythingUnderIt(): void
    {
        $this->call('DELETE', '/api/learners/' . $this->learner['id'], [], 'owner');

        foreach (['goals', 'objectives', 'progress_entries', 'supports', 'team_members'] as $table) {
            self::assertSame(0, (int) $this->pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn(), $table);
        }
    }
}
