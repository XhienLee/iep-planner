<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

use IepPlanner\Database;
use PDO;

final class OfflineSyncTest extends ApiTestCase
{
    public function testAnOfflineEditNewerThanTheServerIsSaved(): void
    {
        $this->registerTeacher('default', 'ana@school.ph');
        $learner = $this->createLearner();
        $id = $learner['id'];

        $later = gmdate('c', time() + 60);
        $res = $this->call('PUT', "/api/learners/$id", $this->learnerInput(['strengths' => 'Sorts by color.', 'edited_at' => $later]));

        self::assertSame(200, $res->status, $res->body);
        self::assertSame('Sorts by color.', $res->data()['learner']['strengths']);
    }

    public function testAnOfflineEditOlderThanTheServerIsRefused(): void
    {
        $this->registerTeacher('default', 'ana@school.ph');
        $id = $this->createLearner()['id'];
        $hourAgo = gmdate('c', time() - 3600);

        $this->call('PUT', "/api/learners/$id", $this->learnerInput(['strengths' => 'Newer change.']));

        $res = $this->call('PUT', "/api/learners/$id", $this->learnerInput(['strengths' => 'Older offline edit.', 'edited_at' => $hourAgo]));
        self::assertSame(409, $res->status);
        self::assertStringContainsString('newer change was kept', $res->data()['error']);

        $kept = $this->call('GET', "/api/learners/$id")->data()['learner'];
        self::assertSame('Newer change.', $kept['strengths']);
    }

    public function testAGoalOrProgressChangeDoesNotCountAsAProfileEdit(): void
    {
        $this->registerTeacher('default', 'ana@school.ph');
        $id = $this->createLearner()['id'];
        $beforeGoal = gmdate('c', time() - 30);
        $this->pdo->exec("UPDATE learners SET profile_updated_at = '" . gmdate('c', time() - 120) . "'");

        $this->call('POST', "/api/learners/$id/goals", [
            'area' => 'reading', 'statement' => 'Reads 20 sight words.', 'baseline' => 'Reads 5.',
            'criteria' => '4 of 5 days.', 'method' => 'Word cards.', 'objectives' => [],
        ]);

        $res = $this->call('PUT', "/api/learners/$id", $this->learnerInput(['needs' => 'Reading', 'edited_at' => $beforeGoal]));
        self::assertSame(200, $res->status, $res->body);
    }

    public function testAnUnreadableEditTimeIsAFieldError(): void
    {
        $this->registerTeacher('default', 'ana@school.ph');
        $id = $this->createLearner()['id'];

        $res = $this->call('PUT', "/api/learners/$id", $this->learnerInput(['edited_at' => 'last Tuesday-ish!!']));
        self::assertSame(422, $res->status);
        self::assertArrayHasKey('edited_at', $res->data()['fields']);
    }

    public function testOldDatabasesGetTheNewColumn(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $old = (string) file_get_contents(__DIR__ . '/../database/schema.sql');
        $old = (string) preg_replace('/,\s*profile_updated_at TEXT/', '', $old);
        self::assertStringNotContainsString('profile_updated_at', $old);
        $pdo->exec($old);

        Database::migrate($pdo);
        Database::migrate($pdo);

        $columns = array_column($pdo->query('PRAGMA table_info(learners)')->fetchAll(), 'name');
        self::assertContains('profile_updated_at', $columns);
    }
}
