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
            'goalBank' => GoalBank::all(),
            'supportCategories' => $pairs(self::SUPPORT_CATEGORIES),
            'supportOptions' => self::SUPPORT_OPTIONS,
            'teamRoles' => self::TEAM_ROLES,
            'ratings' => $pairs(self::RATINGS),
        ];
    }
}
