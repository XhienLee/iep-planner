<?php

declare(strict_types=1);

namespace IepPlanner;

final class Catalog
{
    public const ASSESSMENT_STATUSES = [
        'assessed' => 'Assessed by a professional',
        'observed' => 'Observed by the teacher, not yet assessed',
        'in_progress' => 'Assessment in progress',
    ];

    public const GOAL_AREAS = [
        'reading' => 'Reading and literacy',
        'writing' => 'Writing',
        'math' => 'Mathematics',
        'communication' => 'Communication and language',
        'social' => 'Social and emotional',
        'behavior' => 'Behavior and self-regulation',
        'daily_living' => 'Daily living and self-help',
        'motor' => 'Motor skills',
        'transition' => 'Pre-vocational and transition',
    ];

    public const GOAL_STARTERS = [
        'reading' => [
            'Given a list of ___ CVC words, the learner will read them aloud with ___% accuracy.',
            'After listening to a short story, the learner will answer ___ of 5 "who, what, where" questions.',
            'The learner will name all 26 letters and their sounds in ___ of ___ trials.',
        ],
        'writing' => [
            'The learner will copy a ___-word sentence with correct spacing in ___ of 5 tries.',
            'Using a picture prompt, the learner will write ___ sentences with a capital letter and end mark.',
            'The learner will write their full name without a model in ___ of 5 tries.',
        ],
        'math' => [
            'Using counters, the learner will add numbers up to ___ with ___% accuracy.',
            'The learner will identify coins and bills up to ₱___ in ___ of 5 trials.',
            'The learner will tell time to the hour on an analog clock in ___ of 5 trials.',
        ],
        'communication' => [
            'The learner will ask for help using words, signs or a picture card in ___ of 5 chances.',
            'The learner will follow ___-step directions without repeating in ___ of 5 trials.',
            'The learner will greet a classmate or teacher on arrival on ___ of 5 school days.',
        ],
        'social' => [
            'During group work, the learner will take turns for ___ minutes with ___ reminders or fewer.',
            'The learner will name a feeling and a way to calm down when upset in ___ of 5 events.',
            'The learner will join a group activity at recess on ___ of 5 days.',
        ],
        'behavior' => [
            'The learner will stay with a seated task for ___ minutes with ___ prompt or fewer.',
            'When frustrated, the learner will use a break card instead of leaving the room in ___ of 5 events.',
            'The learner will move between activities within ___ minutes using a visual schedule.',
        ],
        'daily_living' => [
            'The learner will wash and dry hands in the correct order with ___ prompts or fewer.',
            'The learner will pack their own bag at dismissal on ___ of 5 days.',
            'The learner will buy a snack at the canteen and count their change with ___ help.',
        ],
        'motor' => [
            'The learner will hold a pencil with a tripod grasp for ___ minutes.',
            'The learner will cut along a straight line within ___ cm of the line.',
            'The learner will catch a ball thrown from ___ meters in ___ of 5 tries.',
        ],
        'transition' => [
            'The learner will finish a ___-step work task using a picture checklist.',
            'The learner will say their name, address and a parent\'s phone number when asked.',
            'The learner will sort items by color or kind for ___ minutes with ___ reminders.',
        ],
    ];

    public const SUPPORT_CATEGORIES = [
        'presentation' => 'How lessons are presented',
        'response' => 'How the learner responds',
        'setting' => 'Setting and environment',
        'timing' => 'Timing and schedule',
        'modification' => 'Changes to what is taught or tested',
        'service' => 'Services and people',
    ];

    public const SUPPORT_OPTIONS = [
        'presentation' => [
            'Directions given one step at a time',
            'Directions read aloud',
            'Visual aids and picture cues',
            'Large print materials',
            'Key words highlighted',
            'Concrete objects and manipulatives',
            'Lesson broken into short parts',
            'Model or demonstration first',
        ],
        'response' => [
            'Answers given orally',
            'Pointing or picture choices allowed',
            'Teacher or peer writes what the learner says',
            'Fewer items to answer',
            'Use of calculator or number line',
            'Fill-in-the-blank instead of essay',
        ],
        'setting' => [
            'Seated near the teacher',
            'Seated away from doors and windows',
            'Quiet corner for tests',
            'Visual schedule posted on the desk',
            'Peer buddy',
            'Calm-down space available',
        ],
        'timing' => [
            'Extra time on tasks and tests',
            'Short breaks between tasks',
            'Test split across sessions',
            'Hardest work scheduled in the morning',
            'Advance notice before changes in routine',
        ],
        'modification' => [
            'Fewer learning competencies per quarter',
            'Simplified reading materials',
            'Separate grading criteria based on IEP goals',
            'Alternative project instead of written test',
        ],
        'service' => [
            'Consultation with the SPED teacher',
            'Speech therapy',
            'Occupational therapy',
            'Guidance counseling',
            'Regular parent meetings',
            'Home reading program with the family',
        ],
    ];

    public const TEAM_ROLES = [
        'Class adviser',
        'Parent or guardian',
        'SPED teacher',
        'School head',
        'Guidance counselor',
        'Subject teacher',
        'Therapist',
        'Learner',
    ];

    public const RATINGS = [
        0 => 'Not yet',
        1 => 'Beginning',
        2 => 'Developing',
        3 => 'Nearly there',
        4 => 'Achieved',
    ];

    public static function all(): array
    {
        $pairs = static fn (array $map): array => array_map(
            static fn ($key, $label) => ['value' => $key, 'label' => $label],
            array_keys($map),
            array_values($map),
        );

        return [
            'assessmentStatuses' => $pairs(self::ASSESSMENT_STATUSES),
            'goalAreas' => $pairs(self::GOAL_AREAS),
            'goalStarters' => self::GOAL_STARTERS,
            'supportCategories' => $pairs(self::SUPPORT_CATEGORIES),
            'supportOptions' => self::SUPPORT_OPTIONS,
            'teamRoles' => self::TEAM_ROLES,
            'ratings' => $pairs(self::RATINGS),
        ];
    }
}
