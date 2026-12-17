<?php

declare(strict_types=1);

namespace IepPlanner;

use IepPlanner\Http\HttpError;
use PDO;

final class LearnerStore
{
    private const LEARNER_FIELDS = [
        'first_name', 'last_name', 'birth_date', 'grade_level', 'section', 'school_name', 'school_year',
        'needs', 'assessment_status', 'strengths', 'present_academic', 'present_functional', 'family_input',
        'iep_start', 'iep_end', 'review_date',
    ];

    public const MAX_SUPPORTS = 60;
    public const MAX_TEAM = 15;
    public const MAX_OBJECTIVES = 10;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public static function validateLearner(array $input): array
    {
        $v = (new Validator($input))
            ->text('first_name', 80, true, 'First name')
            ->text('last_name', 80, true, 'Last name')
            ->date('birth_date', false, 'Birth date', true)
            ->text('grade_level', 40, true, 'Grade level')
            ->text('section', 60, false, 'Section')
            ->text('school_name', 160, false, 'School')
            ->text('school_year', 20, false, 'School year')
            ->text('needs', 600, true, 'Disability or learning needs')
            ->choice('assessment_status', Catalog::ASSESSMENT_STATUSES, 'observed', 'Assessment status')
            ->text('strengths', 2000, false, 'Strengths')
            ->text('present_academic', 3000, false, 'Academic performance')
            ->text('present_functional', 3000, false, 'Functional performance')
            ->text('family_input', 2000, false, 'Family input')
            ->date('iep_start', false, 'IEP start date')
            ->date('iep_end', false, 'IEP end date')
            ->date('review_date', false, 'Review date');
        $data = $v->validated();
        if ($data['iep_start'] !== null && $data['iep_end'] !== null && $data['iep_end'] < $data['iep_start']) {
            throw HttpError::invalid(['iep_end' => 'The end date must be after the start date.']);
        }

        return $data;
    }

    public static function validateGoal(array $input): array
    {
        return (new Validator($input))
            ->choice('area', Catalog::GOAL_AREAS, null, 'Area')
            ->text('statement', 600, true, 'Goal')
            ->text('baseline', 600, false, 'Baseline')
            ->text('criteria', 200, false, 'Criteria for success')
            ->text('method', 200, false, 'How progress is measured')
            ->noBlanks('statement', 'baseline', 'criteria', 'method')
            ->validated();
    }

    public static function validateObjective(array $input): array
    {
        return (new Validator($input))
            ->text('description', 400, true, 'Step')
            ->noBlanks('description')
            ->date('target_date', false, 'Target date')
            ->boolean('done')
            ->validated();
    }

    public static function validateProgress(array $input): array
    {
        return (new Validator($input))
            ->date('entry_date', true, 'Date', true)
            ->integer('rating', 0, 4, 'Rating')
            ->text('note', 500, false, 'Note')
            ->validated();
    }

    public function listLearners(int $teacherId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT l.id, l.first_name, l.last_name, l.grade_level, l.section, l.needs, l.assessment_status,
                    l.review_date, l.is_sample, l.updated_at,
                    (SELECT COUNT(*) FROM goals g WHERE g.learner_id = l.id) AS goal_count,
                    (SELECT MAX(p.entry_date) FROM progress_entries p JOIN goals g ON g.id = p.goal_id
                       WHERE g.learner_id = l.id) AS last_progress
               FROM learners l
              WHERE l.teacher_id = ?
              ORDER BY l.last_name COLLATE NOCASE, l.first_name COLLATE NOCASE'
        );
        $stmt->execute([$teacherId]);

        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['goal_count'] = (int) $row['goal_count'];
            $row['is_sample'] = (bool) $row['is_sample'];

            return $row;
        }, $stmt->fetchAll());
    }

    public function createLearner(int $teacherId, array $data, bool $isSample = false): int
    {
        $now = gmdate('c');
        $cols = self::LEARNER_FIELDS;
        $sql = 'INSERT INTO learners (teacher_id, ' . implode(', ', $cols) . ', is_sample, created_at, updated_at, profile_updated_at) VALUES (?, '
            . implode(', ', array_fill(0, count($cols), '?')) . ', ?, ?, ?, ?)';
        $values = [$teacherId];
        foreach ($cols as $col) {
            $values[] = $data[$col] ?? null;
        }
        array_push($values, $isSample ? 1 : 0, $now, $now, $now);
        $this->pdo->prepare($sql)->execute($values);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateLearner(int $teacherId, int $learnerId, array $data, ?string $editedAt = null): void
    {
        $current = $this->requireLearner($teacherId, $learnerId);

        // An edit made offline carries the time it was made. If the profile changed
        if ($editedAt !== null) {
            $serverTime = strtotime((string) ($current['profile_updated_at'] ?? $current['updated_at']));
            if ($serverTime !== false && $serverTime > strtotime($editedAt)) {
                throw new HttpError(409, 'This profile was changed after your offline edit, so the newer change was kept.');
            }
        }

        $sets = implode(', ', array_map(static fn ($c) => $c . ' = ?', self::LEARNER_FIELDS));
        $values = array_map(static fn ($c) => $data[$c] ?? null, self::LEARNER_FIELDS);
        $now = gmdate('c');
        array_push($values, $now, $now, $learnerId);
        $this->pdo->prepare('UPDATE learners SET ' . $sets . ', updated_at = ?, profile_updated_at = ? WHERE id = ?')->execute($values);
    }

    public static function editedAt(array $body): ?string
    {
        $value = $body['edited_at'] ?? null;
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || strlen($value) > 40 || strtotime($value) === false) {
            throw HttpError::invalid(['edited_at' => 'The time of the offline edit could not be read.']);
        }
        return gmdate('c', min(strtotime($value), time()));
    }

    public function deleteLearner(int $teacherId, int $learnerId): void
    {
        $this->requireLearner($teacherId, $learnerId);
        $this->pdo->prepare('DELETE FROM learners WHERE id = ?')->execute([$learnerId]);
    }

    public function getLearner(int $teacherId, int $learnerId): array
    {
        $learner = $this->requireLearner($teacherId, $learnerId);

        $goals = $this->fetchAll('SELECT * FROM goals WHERE learner_id = ? ORDER BY sort_order, id', [$learnerId]);
        $goalIds = array_map(static fn ($g) => (int) $g['id'], $goals);
        $objectives = [];
        $progress = [];
        if ($goalIds !== []) {
            $in = implode(',', array_fill(0, count($goalIds), '?'));
            foreach ($this->fetchAll("SELECT * FROM objectives WHERE goal_id IN ($in) ORDER BY sort_order, id", $goalIds) as $o) {
                $objectives[(int) $o['goal_id']][] = [
                    'id' => (int) $o['id'],
                    'description' => $o['description'],
                    'target_date' => $o['target_date'],
                    'done' => (bool) $o['done'],
                ];
            }
            foreach ($this->fetchAll("SELECT * FROM progress_entries WHERE goal_id IN ($in) ORDER BY entry_date, id", $goalIds) as $p) {
                $progress[(int) $p['goal_id']][] = [
                    'id' => (int) $p['id'],
                    'entry_date' => $p['entry_date'],
                    'rating' => (int) $p['rating'],
                    'note' => $p['note'],
                ];
            }
        }

        $learner['goals'] = array_map(static fn (array $g): array => [
            'id' => (int) $g['id'],
            'area' => $g['area'],
            'statement' => $g['statement'],
            'baseline' => $g['baseline'],
            'criteria' => $g['criteria'],
            'method' => $g['method'],
            'objectives' => $objectives[(int) $g['id']] ?? [],
            'progress' => $progress[(int) $g['id']] ?? [],
        ], $goals);

        $learner['supports'] = array_map(static fn (array $s): array => [
            'id' => (int) $s['id'],
            'category' => $s['category'],
            'label' => $s['label'],
            'note' => $s['note'],
        ], $this->fetchAll('SELECT * FROM supports WHERE learner_id = ? ORDER BY sort_order, id', [$learnerId]));

        $learner['team'] = array_map(static fn (array $t): array => [
            'id' => (int) $t['id'],
            'role' => $t['role'],
            'name' => $t['name'],
        ], $this->fetchAll('SELECT * FROM team_members WHERE learner_id = ? ORDER BY sort_order, id', [$learnerId]));

        return $learner;
    }

    public function createGoal(int $teacherId, int $learnerId, array $data, array $objectives = []): int
    {
        $this->requireLearner($teacherId, $learnerId);
        $this->pdo->beginTransaction();
        try {
            $order = (int) $this->scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM goals WHERE learner_id = ?', [$learnerId]);
            $this->pdo->prepare(
                'INSERT INTO goals (learner_id, area, statement, baseline, criteria, method, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$learnerId, $data['area'], $data['statement'], $data['baseline'], $data['criteria'], $data['method'], $order, gmdate('c')]);
            $goalId = (int) $this->pdo->lastInsertId();
            foreach ($objectives as $objective) {
                $this->insertObjective($goalId, $objective);
            }
            $this->touch($learnerId);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $goalId;
    }

    public function updateGoal(int $teacherId, int $goalId, array $data): int
    {
        $learnerId = $this->requireGoal($teacherId, $goalId);
        $this->pdo->prepare('UPDATE goals SET area = ?, statement = ?, baseline = ?, criteria = ?, method = ? WHERE id = ?')
            ->execute([$data['area'], $data['statement'], $data['baseline'], $data['criteria'], $data['method'], $goalId]);
        $this->touch($learnerId);

        return $learnerId;
    }

    public function deleteGoal(int $teacherId, int $goalId): int
    {
        $learnerId = $this->requireGoal($teacherId, $goalId);
        $this->pdo->prepare('DELETE FROM goals WHERE id = ?')->execute([$goalId]);
        $this->touch($learnerId);

        return $learnerId;
    }

    public function createObjective(int $teacherId, int $goalId, array $data): int
    {
        $learnerId = $this->requireGoal($teacherId, $goalId);
        $count = (int) $this->scalar('SELECT COUNT(*) FROM objectives WHERE goal_id = ?', [$goalId]);
        if ($count >= self::MAX_OBJECTIVES) {
            throw HttpError::invalid(['description' => 'A goal can have up to ' . self::MAX_OBJECTIVES . ' steps.']);
        }
        $this->insertObjective($goalId, $data);
        $this->touch($learnerId);

        return $learnerId;
    }

    public function updateObjective(int $teacherId, int $objectiveId, array $data): int
    {
        [$goalId, $learnerId] = $this->requireObjective($teacherId, $objectiveId);
        $this->pdo->prepare('UPDATE objectives SET description = ?, target_date = ?, done = ? WHERE id = ?')
            ->execute([$data['description'], $data['target_date'], $data['done'] ? 1 : 0, $objectiveId]);
        $this->touch($learnerId);

        return $learnerId;
    }

    public function deleteObjective(int $teacherId, int $objectiveId): int
    {
        [, $learnerId] = $this->requireObjective($teacherId, $objectiveId);
        $this->pdo->prepare('DELETE FROM objectives WHERE id = ?')->execute([$objectiveId]);
        $this->touch($learnerId);

        return $learnerId;
    }

    public function addProgress(int $teacherId, int $goalId, array $data): int
    {
        $learnerId = $this->requireGoal($teacherId, $goalId);
        $this->pdo->prepare('INSERT INTO progress_entries (goal_id, entry_date, rating, note, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$goalId, $data['entry_date'], $data['rating'], $data['note'], gmdate('c')]);
        $this->touch($learnerId);

        return $learnerId;
    }

    public function deleteProgress(int $teacherId, int $entryId): int
    {
        $row = $this->fetchOne(
            'SELECT g.learner_id FROM progress_entries p JOIN goals g ON g.id = p.goal_id JOIN learners l ON l.id = g.learner_id
              WHERE p.id = ? AND l.teacher_id = ?',
            [$entryId, $teacherId]
        );
        if ($row === null) {
            throw HttpError::notFound('Progress entry');
        }
        $this->pdo->prepare('DELETE FROM progress_entries WHERE id = ?')->execute([$entryId]);
        $this->touch((int) $row['learner_id']);

        return (int) $row['learner_id'];
    }

    public function replaceSupports(int $teacherId, int $learnerId, mixed $items): void
    {
        $this->requireLearner($teacherId, $learnerId);
        if (!is_array($items) || !array_is_list($items)) {
            throw HttpError::invalid(['supports' => 'Send the supports as a list.']);
        }
        if (count($items) > self::MAX_SUPPORTS) {
            throw HttpError::invalid(['supports' => 'Choose up to ' . self::MAX_SUPPORTS . ' supports.']);
        }
        $clean = [];
        $errors = [];
        foreach ($items as $i => $item) {
            $v = (new Validator(is_array($item) ? $item : []))
                ->choice('category', Catalog::SUPPORT_CATEGORIES, null, 'Category')
                ->text('label', 200, true, 'Support')
                ->text('note', 200, false, 'Note');
            if ($v->fails()) {
                foreach ($v->errors() as $field => $message) {
                    $errors["supports.$i.$field"] = $message;
                }
                continue;
            }
            $clean[] = $v->validated();
        }
        if ($errors !== []) {
            throw HttpError::invalid($errors);
        }

        $this->pdo->beginTransaction();
        $this->pdo->prepare('DELETE FROM supports WHERE learner_id = ?')->execute([$learnerId]);
        $insert = $this->pdo->prepare('INSERT INTO supports (learner_id, category, label, note, sort_order) VALUES (?, ?, ?, ?, ?)');
        foreach ($clean as $i => $s) {
            $insert->execute([$learnerId, $s['category'], $s['label'], $s['note'], $i]);
        }
        $this->pdo->commit();
        $this->touch($learnerId);
    }

    public function replaceTeam(int $teacherId, int $learnerId, mixed $items): void
    {
        $this->requireLearner($teacherId, $learnerId);
        if (!is_array($items) || !array_is_list($items)) {
            throw HttpError::invalid(['team' => 'Send the team as a list.']);
        }
        if (count($items) > self::MAX_TEAM) {
            throw HttpError::invalid(['team' => 'A team can have up to ' . self::MAX_TEAM . ' people.']);
        }
        $clean = [];
        $errors = [];
        foreach ($items as $i => $item) {
            $v = (new Validator(is_array($item) ? $item : []))
                ->text('role', 80, true, 'Role')
                ->text('name', 120, false, 'Name');
            if ($v->fails()) {
                foreach ($v->errors() as $field => $message) {
                    $errors["team.$i.$field"] = $message;
                }
                continue;
            }
            $clean[] = $v->validated();
        }
        if ($errors !== []) {
            throw HttpError::invalid($errors);
        }

        $this->pdo->beginTransaction();
        $this->pdo->prepare('DELETE FROM team_members WHERE learner_id = ?')->execute([$learnerId]);
        $insert = $this->pdo->prepare('INSERT INTO team_members (learner_id, role, name, sort_order) VALUES (?, ?, ?, ?)');
        foreach ($clean as $i => $t) {
            $insert->execute([$learnerId, $t['role'], $t['name'], $i]);
        }
        $this->pdo->commit();
        $this->touch($learnerId);
    }

    private function requireLearner(int $teacherId, int $learnerId): array
    {
        $row = $this->fetchOne(
            'SELECT id, ' . implode(', ', self::LEARNER_FIELDS) . ', is_sample, created_at, updated_at, profile_updated_at
               FROM learners WHERE id = ? AND teacher_id = ?',
            [$learnerId, $teacherId]
        );
        if ($row === null) {
            throw HttpError::notFound('Learner');
        }
        $row['id'] = (int) $row['id'];
        $row['is_sample'] = (bool) $row['is_sample'];

        return $row;
    }

    private function requireGoal(int $teacherId, int $goalId): int
    {
        $row = $this->fetchOne(
            'SELECT g.learner_id FROM goals g JOIN learners l ON l.id = g.learner_id WHERE g.id = ? AND l.teacher_id = ?',
            [$goalId, $teacherId]
        );
        if ($row === null) {
            throw HttpError::notFound('Goal');
        }

        return (int) $row['learner_id'];
    }

    private function requireObjective(int $teacherId, int $objectiveId): array
    {
        $row = $this->fetchOne(
            'SELECT o.goal_id, g.learner_id FROM objectives o JOIN goals g ON g.id = o.goal_id JOIN learners l ON l.id = g.learner_id
              WHERE o.id = ? AND l.teacher_id = ?',
            [$objectiveId, $teacherId]
        );
        if ($row === null) {
            throw HttpError::notFound('Step');
        }

        return [(int) $row['goal_id'], (int) $row['learner_id']];
    }

    private function insertObjective(int $goalId, array $data): void
    {
        $order = (int) $this->scalar('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM objectives WHERE goal_id = ?', [$goalId]);
        $this->pdo->prepare('INSERT INTO objectives (goal_id, description, target_date, done, sort_order) VALUES (?, ?, ?, ?, ?)')
            ->execute([$goalId, $data['description'], $data['target_date'] ?? null, !empty($data['done']) ? 1 : 0, $order]);
    }

    private function touch(int $learnerId): void
    {
        $this->pdo->prepare('UPDATE learners SET updated_at = ? WHERE id = ?')->execute([gmdate('c'), $learnerId]);
    }

    private function fetchAll(string $sql, array $params): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function fetchOne(string $sql, array $params): ?array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    private function scalar(string $sql, array $params): mixed
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn();
    }
}
