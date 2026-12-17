<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

use IepPlanner\LearnerStore;

final class LearnerTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->registerTeacher('default', 'ana@school.ph');
    }

    public function testCreateReadUpdateDeleteLearner(): void
    {
        $learner = $this->createLearner(overrides: ['first_name' => 'Niño', 'iep_start' => '2026-06-15', 'iep_end' => '2027-03-31']);
        self::assertSame('Niño', $learner['first_name']);
        self::assertSame([], $learner['goals']);

        $list = $this->call('GET', '/api/learners')->data()['learners'];
        self::assertCount(1, $list);
        self::assertSame(0, $list[0]['goal_count']);

        $updated = $this->call('PUT', '/api/learners/' . $learner['id'], $this->learnerInput(['strengths' => "Kind\nPatient"]));
        self::assertSame(200, $updated->status, $updated->body);
        self::assertSame("Kind\nPatient", $updated->data()['learner']['strengths']);

        self::assertSame(204, $this->call('DELETE', '/api/learners/' . $learner['id'])->status);
        self::assertSame(404, $this->call('GET', '/api/learners/' . $learner['id'])->status);
    }

    public function testLearnerValidation(): void
    {
        $res = $this->call('POST', '/api/learners', [
            'first_name' => '',
            'last_name' => str_repeat('x', 81),
            'grade_level' => 'Grade 1',
            'needs' => 'x',
            'assessment_status' => 'made-up',
            'birth_date' => '2026-02-30',
        ]);

        self::assertSame(422, $res->status);
        $fields = $res->data()['fields'];
        foreach (['first_name', 'last_name', 'assessment_status', 'birth_date'] as $field) {
            self::assertArrayHasKey($field, $fields);
        }
    }

    public function testPlanEndMustFollowStart(): void
    {
        $res = $this->call('POST', '/api/learners', $this->learnerInput(['iep_start' => '2027-01-01', 'iep_end' => '2026-06-01']));

        self::assertSame(422, $res->status);
        self::assertArrayHasKey('iep_end', $res->data()['fields']);
    }

    public function testGoalsWithStepsAndProgress(): void
    {
        $learner = $this->createLearner();
        $res = $this->call('POST', '/api/learners/' . $learner['id'] . '/goals', [
            'area' => 'reading',
            'statement' => 'Read 20 CVC words with 80% accuracy.',
            'baseline' => '8 of 20',
            'objectives' => [
                ['description' => 'Say all letter sounds', 'target_date' => '2026-09-30'],
                ['description' => ''],
            ],
        ]);
        self::assertSame(201, $res->status, $res->body);
        $goal = $res->data()['learner']['goals'][0];
        self::assertCount(1, $goal['objectives'], 'blank steps are skipped');

        $goalId = $goal['id'];
        $this->call('POST', "/api/goals/$goalId/objectives", ['description' => 'Blend sounds']);
        $objectiveId = $goal['objectives'][0]['id'];
        $done = $this->call('PUT', "/api/objectives/$objectiveId", ['description' => 'Say all letter sounds', 'done' => true]);
        self::assertTrue($done->data()['learner']['goals'][0]['objectives'][0]['done']);

        $this->call('POST', "/api/goals/$goalId/progress", ['entry_date' => '2026-10-01', 'rating' => 2, 'note' => 'Better']);
        $after = $this->call('POST', "/api/goals/$goalId/progress", ['entry_date' => '2026-09-01', 'rating' => 1]);
        $entries = $after->data()['learner']['goals'][0]['progress'];
        self::assertSame(['2026-09-01', '2026-10-01'], array_column($entries, 'entry_date'), 'sorted by date');

        $badRating = $this->call('POST', "/api/goals/$goalId/progress", ['entry_date' => '2026-10-02', 'rating' => 7]);
        self::assertSame(422, $badRating->status);
        $future = $this->call('POST', "/api/goals/$goalId/progress", ['entry_date' => '2099-01-01', 'rating' => 1]);
        self::assertSame(422, $future->status);
        self::assertArrayHasKey('entry_date', $future->data()['fields']);

        $list = $this->call('GET', '/api/learners')->data()['learners'];
        self::assertSame(1, $list[0]['goal_count']);
        self::assertSame('2026-10-01', $list[0]['last_progress']);

        $deleted = $this->call('DELETE', '/api/progress/' . $entries[0]['id']);
        self::assertCount(1, $deleted->data()['learner']['goals'][0]['progress']);

        $gone = $this->call('DELETE', "/api/goals/$goalId");
        self::assertSame([], $gone->data()['learner']['goals']);
        self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM objectives')->fetchColumn(), 'steps go with the goal');
    }

    public function testGoalNeedsAKnownArea(): void
    {
        $learner = $this->createLearner();
        $res = $this->call('POST', '/api/learners/' . $learner['id'] . '/goals', ['area' => 'astrology', 'statement' => 'x']);

        self::assertSame(422, $res->status);
        self::assertArrayHasKey('area', $res->data()['fields']);
    }

    public function testSupportsAndTeamAreSavedAsLists(): void
    {
        $learner = $this->createLearner();
        $id = $learner['id'];

        $res = $this->call('PUT', "/api/learners/$id/supports", ['supports' => [
            ['category' => 'setting', 'label' => 'Seated near the teacher', 'note' => ''],
            ['category' => 'timing', 'label' => 'Extra time on tasks and tests', 'note' => 'Math'],
        ]]);
        self::assertSame(200, $res->status, $res->body);
        self::assertSame(['Seated near the teacher', 'Extra time on tasks and tests'], array_column($res->data()['learner']['supports'], 'label'));

        $replaced = $this->call('PUT', "/api/learners/$id/supports", ['supports' => [
            ['category' => 'service', 'label' => 'Speech therapy'],
        ]]);
        self::assertCount(1, $replaced->data()['learner']['supports']);

        $bad = $this->call('PUT', "/api/learners/$id/supports", ['supports' => [['category' => 'nope', 'label' => '']]]);
        self::assertSame(422, $bad->status);
        self::assertArrayHasKey('supports.0.category', $bad->data()['fields']);
        self::assertCount(1, $this->call('GET', "/api/learners/$id")->data()['learner']['supports'], 'a bad save changes nothing');

        $team = $this->call('PUT', "/api/learners/$id/team", ['team' => [
            ['role' => 'Class adviser', 'name' => 'Ana Cruz'],
            ['role' => 'Parent or guardian', 'name' => ''],
        ]]);
        self::assertSame(['Class adviser', 'Parent or guardian'], array_column($team->data()['learner']['team'], 'role'));
    }

    public function testAGoalKeepsAtMostTenSteps(): void
    {
        $learner = $this->createLearner();
        $steps = [];
        for ($i = 1; $i <= 12; $i++) {
            $steps[] = ['description' => "Step $i"];
        }
        $steps[] = ['description' => '   '];

        $res = $this->call('POST', '/api/learners/' . $learner['id'] . '/goals', [
            'area' => 'reading', 'statement' => 'Reads 40 words a minute.', 'objectives' => $steps,
        ]);
        self::assertSame(201, $res->status, $res->body);
        $goal = $res->data()['learner']['goals'][0];
        self::assertCount(LearnerStore::MAX_OBJECTIVES, $goal['objectives']);

        $more = $this->call('POST', '/api/goals/' . $goal['id'] . '/objectives', ['description' => 'One too many']);
        self::assertSame(422, $more->status);
        self::assertArrayHasKey('description', $more->data()['fields']);
    }

    public function testABadStepSavesNoGoal(): void
    {
        $learner = $this->createLearner();

        $res = $this->call('POST', '/api/learners/' . $learner['id'] . '/goals', [
            'area' => 'math', 'statement' => 'Adds within 20.',
            'objectives' => [['description' => 'Counts on', 'target_date' => 'not-a-date']],
        ]);

        self::assertSame(422, $res->status);
        self::assertSame(0, (int) $this->pdo->query('SELECT COUNT(*) FROM goals')->fetchColumn());
    }

    public function testTeamRowsNeedARole(): void
    {
        $learner = $this->createLearner();

        $res = $this->call('PUT', '/api/learners/' . $learner['id'] . '/team', ['team' => [
            ['role' => 'Class adviser', 'name' => 'Ana Cruz'],
            ['role' => '', 'name' => 'Someone'],
        ]]);

        self::assertSame(422, $res->status);
        self::assertArrayHasKey('team.1.role', $res->data()['fields']);
    }

    public function testProgressDatesCannotBeInTheFuture(): void
    {
        $learner = $this->createLearner();
        $goal = $this->call('POST', '/api/learners/' . $learner['id'] . '/goals', ['area' => 'reading', 'statement' => 'Reads.'])
            ->data()['learner']['goals'][0];

        $future = $this->call('POST', '/api/goals/' . $goal['id'] . '/progress', ['entry_date' => '2099-01-01', 'rating' => 2]);
        self::assertSame(422, $future->status);
        self::assertArrayHasKey('entry_date', $future->data()['fields']);

        $badRating = $this->call('POST', '/api/goals/' . $goal['id'] . '/progress', ['entry_date' => '2026-11-01', 'rating' => 9]);
        self::assertSame(422, $badRating->status);
        self::assertArrayHasKey('rating', $badRating->data()['fields']);
    }

    public function testCatalogListsReadyMadeChoices(): void
    {
        $catalog = $this->call('GET', '/api/catalog')->data();

        self::assertNotEmpty($catalog['goalAreas']);
        self::assertNotEmpty($catalog['supportOptions']['presentation']);
        self::assertNotEmpty($catalog['goalBank']);
        self::assertSame(['id', 'area', 'skill', 'statement', 'baseline', 'criteria', 'method', 'steps'], array_keys($catalog['goalBank'][0]));
        self::assertCount(5, $catalog['ratings']);
    }

    public function testUnknownRoutesAndBadJson(): void
    {
        self::assertSame(404, $this->call('GET', '/api/nothing-here')->status);
        self::assertSame(405, $this->call('PATCH', '/api/learners')->status);
        $bad = $this->browser()->handle(new \IepPlanner\Http\Request('POST', '/api/learners', [], ['__invalid_json' => true]));
        self::assertSame(400, $bad->status);
    }
}
