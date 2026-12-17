<?php

declare(strict_types=1);

namespace IepPlanner\Tests;

use IepPlanner\Catalog;
use IepPlanner\GoalBank;
use IepPlanner\Http\HttpError;
use IepPlanner\LearnerStore;
use PHPUnit\Framework\TestCase;

final class GoalBankTest extends TestCase
{
    public function testEveryAreaHasReadyMadeGoals(): void
    {
        $areas = array_count_values(array_column(GoalBank::all(), 'area'));

        foreach (array_keys(Catalog::GOAL_AREAS) as $area) {
            self::assertGreaterThanOrEqual(5, $areas[$area] ?? 0, "area $area");
        }
        self::assertSame([], array_diff(array_keys($areas), array_keys(Catalog::GOAL_AREAS)), 'no goal uses an unknown area');
    }

    public function testIdsAreUniqueAndEveryGoalIsComplete(): void
    {
        $goals = GoalBank::all();
        self::assertCount(count($goals), array_unique(array_column($goals, 'id')));

        foreach ($goals as $goal) {
            foreach (['skill', 'statement', 'baseline', 'criteria', 'method'] as $field) {
                self::assertNotSame('', trim($goal[$field]), "{$goal['id']} $field");
            }
            self::assertCount(3, $goal['steps'], $goal['id']);
        }
    }

    public function testEveryGoalPassesValidationOnceTheBlanksAreFilled(): void
    {
        foreach (GoalBank::all() as $goal) {
            $filled = static fn (string $text): string => str_replace('___', '10', $text);
            $data = LearnerStore::validateGoal([
                'area' => $goal['area'],
                'statement' => $filled($goal['statement']),
                'baseline' => $filled($goal['baseline']),
                'criteria' => $filled($goal['criteria']),
                'method' => $filled($goal['method']),
            ]);
            self::assertSame($goal['area'], $data['area']);
            foreach ($goal['steps'] as $step) {
                LearnerStore::validateObjective(['description' => $filled($step)]);
            }
        }
        $this->addToAssertionCount(1);
    }

    public function testABlankLeftInIsRefused(): void
    {
        $goal = GoalBank::all()[0];

        try {
            LearnerStore::validateGoal(['area' => $goal['area'], 'statement' => $goal['statement'], 'criteria' => 'On 3 checks.']);
            self::fail('a goal with ___ was accepted');
        } catch (HttpError $e) {
            self::assertSame(['statement'], array_keys($e->fields));
        }
    }
}
