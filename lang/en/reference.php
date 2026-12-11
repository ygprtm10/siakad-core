<?php

return [
    'semester_types' => [
        'odd' => 'Odd',
        'even' => 'Even',
        'short' => 'Short',
    ],

    'region_levels' => [
        'province' => 'Province',
        'regency' => 'Regency / City',
        'district' => 'District',
    ],

    'degree_levels' => [
        'D3' => 'Diploma 3 (D3)',
        'D4' => 'Applied Bachelor (D4)',
        'S1' => 'Bachelor (S1)',
        'S2' => 'Master (S2)',
        'S3' => 'Doctoral (S3)',
        'Profesi' => 'Professional',
    ],

    'common' => [
        'code' => 'Code',
        'feeder_code' => 'Neo Feeder Code',
        'feeder_id' => 'Neo Feeder UUID',
        'feeder_synced_at' => 'Last Feeder Sync',
        'name' => 'Name',
        'is_active' => 'Active',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
    ],

    'faculties' => [
        'label' => 'Faculty',
        'plural_label' => 'Faculties',
        'navigation_label' => 'Faculties',
        'fields' => [
            'code' => 'Faculty Code',
            'name' => 'Faculty Name',
            'short_name' => 'Short Name',
            'study_programs_count' => 'Study Programs',
            'is_active' => 'Active',
        ],
    ],

    'study_programs' => [
        'label' => 'Study Program',
        'plural_label' => 'Study Programs',
        'navigation_label' => 'Study Programs',
        'sections' => [
            'general' => 'Academic Program Profile',
            'storefront' => 'Public PMB Storefront Marketing Content',
        ],
        'fields' => [
            'faculty' => 'Faculty',
            'code' => 'Program Code',
            'name' => 'Study Program Name',
            'slug' => 'Storefront URL Slug',
            'slug_helper' => 'Leave blank to auto-generate a URL-friendly slug from the program name.',
            'degree_level' => 'Degree Level',
            'degree_title' => 'Graduate Degree Title (e.g. S.Kom.)',
            'study_duration' => 'Study Duration (e.g. 4 Years)',
            'total_credits' => 'Total Credits (SKS)',
            'accreditation' => 'Accreditation',
            'learning_system' => 'Learning System',
            'short_career_summary' => 'Short Career Summary',
            'description' => 'Program Overview (About)',
            'curriculum_overview' => 'Curriculum Overview',
            'career_prospects' => 'Career Prospects Detail',
            'admission_requirements' => 'Admission Requirements & Schedule',
            'tuition_overview' => 'Tuition & Fee Overview',
            'hero_image_path' => 'Hero Banner Image URL / Path',
            'is_featured' => 'Featured on PMB Storefront',
            'feeder_id' => 'Neo Feeder Program UUID',
            'is_active' => 'Active',
        ],
    ],

    'academic_periods' => [
        'label' => 'Academic Period',
        'plural_label' => 'Academic Periods',
        'navigation_label' => 'Academic Periods',
        'sections' => [
            'general' => 'Period Details',
            'schedule' => 'Academic & Grading Windows',
        ],
        'fields' => [
            'code' => 'Period Code (e.g. 20261)',
            'name' => 'Period Name',
            'academic_year' => 'Academic Year',
            'semester_type' => 'Semester Type',
            'start_date' => 'Start Date',
            'end_date' => 'End Date',
            'study_plan_start_at' => 'Study Plan Start',
            'study_plan_end_at' => 'Study Plan End',
            'grading_end_at' => 'Grading Deadline',
            'is_active' => 'Active Period',
            'feeder_id' => 'Neo Feeder Semester ID',
        ],
        'actions' => [
            'activate' => 'Activate Period',
            'activate_confirm' => 'Activating this period will deactivate any other active academic period. Continue?',
        ],
        'notifications' => [
            'activated' => 'Academic period :name is now active.',
        ],
    ],

    'religions' => [
        'label' => 'Religion',
        'plural_label' => 'Religions',
        'navigation_label' => 'Religions',
    ],

    'registration_types' => [
        'label' => 'Registration Type',
        'plural_label' => 'Registration Types',
        'navigation_label' => 'Registration Types',
    ],

    'regions' => [
        'label' => 'Region (Neo Feeder)',
        'plural_label' => 'Regions',
        'navigation_label' => 'Regions',
        'fields' => [
            'feeder_region_id' => 'Region ID (Neo Feeder)',
            'parent' => 'Parent Region',
            'name' => 'Region Name',
            'level' => 'Level',
        ],
    ],
];
