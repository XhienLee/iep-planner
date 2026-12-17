<?php

declare(strict_types=1);

namespace IepPlanner;

use PDO;

final class SampleData
{
    public const DEMO_NAME = 'Demo Teacher';
    public const DEMO_SCHOOL = 'Sample Elementary School';

    public static function seed(PDO $pdo, string $demoEmail, ?string $today = null): int
    {
        $today ??= gmdate('Y-m-d');
        $teacherId = self::demoTeacher($pdo, $demoEmail);
        $pdo->prepare('DELETE FROM learners WHERE teacher_id = ?')->execute([$teacherId]);

        $store = new LearnerStore($pdo);
        foreach (self::learners() as $sample) {
            $learnerId = $store->createLearner($teacherId, LearnerStore::validateLearner($sample['profile']), true);
            foreach ($sample['goals'] as $goal) {
                $objectives = array_map([LearnerStore::class, 'validateObjective'], $goal['objectives']);
                $goalId = $store->createGoal($teacherId, $learnerId, LearnerStore::validateGoal($goal), $objectives);
                foreach ($goal['progress'] as [$daysAgo, $rating, $note]) {
                    $date = date('Y-m-d', strtotime($today . ' -' . $daysAgo . ' days'));
                    $store->addProgress($teacherId, $goalId, ['entry_date' => $date, 'rating' => $rating, 'note' => $note]);
                }
            }
            $store->replaceSupports($teacherId, $learnerId, $sample['supports']);
            $store->replaceTeam($teacherId, $learnerId, $sample['team']);
        }

        return $teacherId;
    }

    private static function demoTeacher(PDO $pdo, string $email): int
    {
        $stmt = $pdo->prepare('SELECT id FROM teachers WHERE email = ?');
        $stmt->execute([$email]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
        // The demo account signs in with the demo button only; this password is random and never shown.
        $pdo->prepare('INSERT INTO teachers (name, email, password_hash, school, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([self::DEMO_NAME, $email, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), self::DEMO_SCHOOL, gmdate('c')]);

        return (int) $pdo->lastInsertId();
    }

    public static function learners(): array
    {
        return [
            [
                'profile' => [
                    'first_name' => 'Paolo',
                    'last_name' => 'Reyes',
                    'birth_date' => '2018-03-14',
                    'grade_level' => 'Grade 3',
                    'section' => 'Sampaguita',
                    'school_name' => self::DEMO_SCHOOL,
                    'school_year' => '2026-2027',
                    'needs' => 'Mild intellectual disability. Reads well below grade level and needs many short practice rounds to keep a new skill.',
                    'assessment_status' => 'assessed',
                    'strengths' => "Friendly and eager to help classmates.\nLoves drawing and sorting objects by color.\nRemembers songs and chants quickly.",
                    'present_academic' => "Reads 8 of 20 CVC words on a list. Knows 18 letter sounds.\nAdds numbers up to 10 with counters. Recognizes 1, 5 and 10 peso coins.",
                    'present_functional' => "Speaks in full sentences with familiar adults.\nNeeds reminders to start tasks and to put materials away.\nCan buy a snack at the canteen with a peer.",
                    'family_input' => 'His mother wants him to read simple signs and count money for errands. Reads with him at home three nights a week.',
                    'iep_start' => '2026-07-01',
                    'iep_end' => '2027-03-31',
                    'review_date' => '2027-01-15',
                ],
                'goals' => [
                    [
                        'area' => 'reading',
                        'statement' => 'Given a list of 20 CVC words, Paolo will read them aloud with 80% accuracy.',
                        'baseline' => '8 of 20 words (40%) in July 2026.',
                        'criteria' => '16 of 20 words on 3 tries in a row.',
                        'method' => 'Word list check every two weeks.',
                        'objectives' => [
                            ['description' => 'Say the sound of all 26 letters.', 'target_date' => '2026-09-30', 'done' => true],
                            ['description' => 'Blend three sounds into a word with picture support.', 'target_date' => '2026-11-30', 'done' => false],
                            ['description' => 'Read 16 of 20 CVC words without pictures.', 'target_date' => '2027-02-28', 'done' => false],
                        ],
                        'progress' => [
                            [120, 0, 'Read 8 of 20. Guesses from the first letter.'],
                            [98, 1, 'Read 10 of 20. Knows 22 letter sounds now.'],
                            [77, 1, 'Read 11 of 20.'],
                            [56, 2, 'Read 13 of 20. Starting to blend on his own.'],
                            [35, 2, 'Read 14 of 20. Tired after recess, better in the morning.'],
                            [14, 3, 'Read 16 of 20 once. Needs two more good checks.'],
                        ],
                    ],
                    [
                        'area' => 'math',
                        'statement' => 'Paolo will identify coins and bills up to 100 pesos and pay for an item up to 50 pesos in 4 of 5 trials.',
                        'baseline' => 'Recognizes 1, 5 and 10 peso coins.',
                        'criteria' => '4 of 5 trials in a pretend store.',
                        'method' => 'Pretend store activity, monthly.',
                        'objectives' => [
                            ['description' => 'Name all coins and the 20, 50 and 100 peso bills.', 'target_date' => '2026-10-31', 'done' => true],
                            ['description' => 'Count out amounts up to 50 pesos using coins.', 'target_date' => '2027-01-31', 'done' => false],
                        ],
                        'progress' => [
                            [100, 1, 'Named coins. Mixed up 20 and 50 bills.'],
                            [70, 2, 'All bills named correctly.'],
                            [40, 2, 'Counted 35 pesos with help.'],
                            [10, 3, 'Paid 42 pesos in the pretend store, 3 of 5 trials.'],
                        ],
                    ],
                    [
                        'area' => 'daily_living',
                        'statement' => 'Paolo will pack his own bag at dismissal on 4 of 5 school days using a picture checklist.',
                        'baseline' => 'Packs his bag with step-by-step reminders.',
                        'criteria' => '4 of 5 days for 3 weeks.',
                        'method' => 'Daily checklist kept by the adviser.',
                        'objectives' => [
                            ['description' => 'Follow a 4-picture checklist with one reminder.', 'target_date' => '2026-10-15', 'done' => true],
                            ['description' => 'Follow the checklist with no reminders.', 'target_date' => '2026-12-15', 'done' => false],
                        ],
                        'progress' => [
                            [90, 1, '2 of 5 days.'],
                            [60, 3, '4 of 5 days with one reminder.'],
                            [20, 4, '5 of 5 days, no reminders.'],
                        ],
                    ],
                ],
                'supports' => [
                    ['category' => 'presentation', 'label' => 'Directions given one step at a time', 'note' => ''],
                    ['category' => 'presentation', 'label' => 'Concrete objects and manipulatives', 'note' => 'Math lessons'],
                    ['category' => 'response', 'label' => 'Answers given orally', 'note' => 'Reading comprehension'],
                    ['category' => 'setting', 'label' => 'Seated near the teacher', 'note' => ''],
                    ['category' => 'setting', 'label' => 'Peer buddy', 'note' => ''],
                    ['category' => 'timing', 'label' => 'Hardest work scheduled in the morning', 'note' => ''],
                    ['category' => 'modification', 'label' => 'Simplified reading materials', 'note' => ''],
                    ['category' => 'service', 'label' => 'Consultation with the SPED teacher', 'note' => 'Once a month'],
                    ['category' => 'service', 'label' => 'Home reading program with the family', 'note' => '3 nights a week'],
                ],
                'team' => [
                    ['role' => 'Class adviser', 'name' => 'Demo Teacher'],
                    ['role' => 'Parent or guardian', 'name' => 'Liza Reyes'],
                    ['role' => 'SPED teacher', 'name' => 'Mark Villanueva'],
                    ['role' => 'School head', 'name' => 'Carmen Aquino'],
                ],
            ],
            [
                'profile' => [
                    'first_name' => 'Andrea',
                    'last_name' => 'Lim',
                    'birth_date' => '2016-09-02',
                    'grade_level' => 'Grade 5',
                    'section' => 'Narra',
                    'school_name' => self::DEMO_SCHOOL,
                    'school_year' => '2026-2027',
                    'needs' => 'Signs of autism, not yet assessed. Finds changes in routine hard and speaks in short phrases when stressed.',
                    'assessment_status' => 'observed',
                    'strengths' => "Strong memory for facts about animals.\nNeat handwriting.\nWorks well alone with clear steps.",
                    'present_academic' => "Reads at grade level but struggles with questions about feelings and reasons.\nMath at grade level.",
                    'present_functional' => "Covers ears in a noisy room.\nNeeds 5 to 10 minutes to settle after a surprise change.\nRarely asks for help; waits instead.",
                    'family_input' => 'Her father asked for advance notice before field trips and program days.',
                    'iep_start' => '2026-08-01',
                    'iep_end' => '2027-03-31',
                    'review_date' => '2027-01-29',
                ],
                'goals' => [
                    [
                        'area' => 'communication',
                        'statement' => 'Andrea will ask for help using words or a help card in 4 of 5 chances.',
                        'baseline' => 'Asked for help in 1 of 5 observed chances.',
                        'criteria' => '4 of 5 chances over two weeks.',
                        'method' => 'Teacher tally during seatwork.',
                        'objectives' => [
                            ['description' => 'Use the help card on her desk with a prompt.', 'target_date' => '2026-10-30', 'done' => true],
                            ['description' => 'Use the help card or words without a prompt.', 'target_date' => '2027-01-29', 'done' => false],
                        ],
                        'progress' => [
                            [95, 0, 'Waited instead of asking, 0 of 5.'],
                            [65, 1, 'Used the card twice after a prompt.'],
                            [45, 2, '3 of 5 with prompts.'],
                            [15, 2, '3 of 5, one without a prompt.'],
                        ],
                    ],
                    [
                        'area' => 'behavior',
                        'statement' => 'Andrea will move between activities within 2 minutes using a visual schedule.',
                        'baseline' => 'Takes 5 to 10 minutes after an unplanned change.',
                        'criteria' => 'Within 2 minutes on 4 of 5 days.',
                        'method' => 'Timed observation, weekly.',
                        'objectives' => [
                            ['description' => 'Check the visual schedule at each change with a reminder.', 'target_date' => '2026-11-15', 'done' => false],
                        ],
                        'progress' => [
                            [80, 1, 'About 6 minutes on average.'],
                            [50, 2, 'About 4 minutes. The 5-minute warning helps.'],
                            [21, 2, 'About 3 minutes.'],
                        ],
                    ],
                ],
                'supports' => [
                    ['category' => 'setting', 'label' => 'Visual schedule posted on the desk', 'note' => ''],
                    ['category' => 'setting', 'label' => 'Calm-down space available', 'note' => 'Reading corner'],
                    ['category' => 'timing', 'label' => 'Advance notice before changes in routine', 'note' => 'Note home for program days'],
                    ['category' => 'presentation', 'label' => 'Visual aids and picture cues', 'note' => ''],
                    ['category' => 'service', 'label' => 'Guidance counseling', 'note' => 'Every other week'],
                    ['category' => 'service', 'label' => 'Regular parent meetings', 'note' => 'Each quarter'],
                ],
                'team' => [
                    ['role' => 'Class adviser', 'name' => 'Demo Teacher'],
                    ['role' => 'Parent or guardian', 'name' => 'Ramon Lim'],
                    ['role' => 'Guidance counselor', 'name' => 'Grace Mendoza'],
                    ['role' => 'School head', 'name' => 'Carmen Aquino'],
                ],
            ],
            [
                'profile' => [
                    'first_name' => 'Jun',
                    'last_name' => 'Dela Peña',
                    'birth_date' => '2019-05-21',
                    'grade_level' => 'Grade 2',
                    'section' => 'Ilang-ilang',
                    'school_name' => self::DEMO_SCHOOL,
                    'school_year' => '2026-2027',
                    'needs' => 'Attention difficulties. Leaves his seat often and finds long tasks hard to finish. Referred for assessment.',
                    'assessment_status' => 'in_progress',
                    'strengths' => "Draws detailed pictures.\nQuick with oral math.\nLikes being given a class job.",
                    'present_academic' => 'Writes his first name with a model. Copies short words but skips spaces.',
                    'present_functional' => 'Stays seated for about 4 minutes during written work. Calms quickly with a movement break.',
                    'family_input' => 'His grandmother says he does homework best in two short parts.',
                    'iep_start' => '2026-09-01',
                    'iep_end' => '2027-03-31',
                    'review_date' => '2027-02-12',
                ],
                'goals' => [
                    [
                        'area' => 'behavior',
                        'statement' => 'Jun will stay with a seated task for 10 minutes with 1 prompt or fewer.',
                        'baseline' => 'About 4 minutes.',
                        'criteria' => '10 minutes on 4 of 5 days.',
                        'method' => 'Timer during morning seatwork.',
                        'objectives' => [
                            ['description' => 'Stay seated for 6 minutes with a movement break after.', 'target_date' => '2026-11-30', 'done' => false],
                            ['description' => 'Stay seated for 10 minutes with 1 prompt or fewer.', 'target_date' => '2027-03-15', 'done' => false],
                        ],
                        'progress' => [
                            [60, 1, '4 to 5 minutes.'],
                            [30, 1, '5 minutes. Movement break works well.'],
                            [7, 2, '6 minutes on 3 days.'],
                        ],
                    ],
                    [
                        'area' => 'writing',
                        'statement' => 'Jun will write his full name without a model in 4 of 5 tries.',
                        'baseline' => 'Writes his first name with a model.',
                        'criteria' => '4 of 5 tries.',
                        'method' => 'Name on daily worksheets.',
                        'objectives' => [
                            ['description' => 'Write his first name without a model.', 'target_date' => '2026-11-15', 'done' => true],
                            ['description' => 'Write his full name with a model.', 'target_date' => '2027-01-15', 'done' => false],
                        ],
                        'progress' => [],
                    ],
                ],
                'supports' => [
                    ['category' => 'timing', 'label' => 'Short breaks between tasks', 'note' => 'Movement break after each task'],
                    ['category' => 'presentation', 'label' => 'Lesson broken into short parts', 'note' => ''],
                    ['category' => 'setting', 'label' => 'Seated away from doors and windows', 'note' => ''],
                    ['category' => 'response', 'label' => 'Fewer items to answer', 'note' => 'Written work only'],
                ],
                'team' => [
                    ['role' => 'Class adviser', 'name' => 'Demo Teacher'],
                    ['role' => 'Parent or guardian', 'name' => 'Rosa Dela Peña'],
                    ['role' => 'SPED teacher', 'name' => 'Mark Villanueva'],
                ],
            ],
        ];
    }
}
