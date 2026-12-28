<?php

return [
    'parent_label' => 'SKPI',

    'actions' => [
        'add' => 'Add',
        'add_new' => 'Add New',
        'back_to_list' => 'Back to List',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'detail' => 'Details',
    ],

    'columns' => [
        'actions' => 'Actions',
    ],

    'program_settings' => [
        'nav_label' => 'Program Info Settings',
        'heading' => 'Program Info Settings',
        'list_subheading' => 'SKPI Program Information Settings List',
        'detail_subheading' => 'SKPI Program Information Setting Details',
        'label' => 'Program Info Setting',
        'plural_label' => 'Program Info Settings',
        'search_placeholder' => 'Search Program Info Settings',
        'empty_table' => 'No data available',
        'format_callout' => [
            'heading' => 'SKPI Number Format Placeholders',
            'nomor' => 'Placeholder for SKPI Sequence Number',
            'bulan_romawi' => 'SKPI Month in Roman Numerals',
            'bulan_biasa' => 'SKPI Month in Two-Digit Format',
            'tahun' => 'SKPI Issue Year',
        ],
        'sections' => [
            'metadata' => 'Study Program & SKPI Metadata',
        ],
        'tabs' => [
            'kkni' => 'KKNI Settings',
            'working_capability' => 'Working Capability',
            'knowledge_competency' => 'Knowledge Competency',
            'special_attitude' => 'Special Attitude',
        ],
        'columns' => [
            'education_level' => 'Education Level',
            'study_program_name' => 'Study Program Name',
        ],
        'fields' => [
            'study_program' => 'Study Program',
            'study_program_placeholder' => 'Select Study Program',
            'education_level' => 'Education Level',
            'further_education_level' => 'Further Education Level',
            'further_education_level_placeholder' => 'Select Further Education Level',
            'admission_requirements' => 'Admission Requirements',
            'admission_requirements_en' => 'Admission Requirements (EN)',
            'study_duration' => 'Study Duration',
            'education_type' => 'Education Type',
            'education_type_en' => 'Education Type (EN)',
            'further_education_type' => 'Further Education Type',
            'further_education_type_en' => 'Further Education Type (EN)',
            'kkni_level' => 'KKNI Level (If Applicable)',
            'professional_status' => 'Professional Status (If Applicable)',
            'instruction_language' => 'Language of Instruction',
            'instruction_language_en' => 'Language of Instruction (EN)',
            'skpi_number_format' => 'SKPI Number Format',
            'kkni_introduction' => 'Introduction',
            'kkni_introduction_en' => 'Introduction (EN)',
            'kkni_info' => 'KKNI Information',
            'kkni_info_en' => 'KKNI Information (EN)',
            'working_capability' => 'Working Capability',
            'working_capability_en' => 'Working Capability (EN)',
            'knowledge_competency' => 'Knowledge Competency',
            'knowledge_competency_en' => 'Knowledge Competency (EN)',
            'special_attitude' => 'Special Attitude',
            'special_attitude_en' => 'Special Attitude (EN)',
        ],
        'modals' => [
            'delete' => [
                'heading' => 'Delete Program Info Setting',
                'description' => 'Are you sure you want to delete this SKPI study program setting?',
            ],
        ],
        'notifications' => [
            'created' => 'SKPI program information setting created successfully.',
            'updated' => 'SKPI program information setting updated successfully.',
            'deleted' => 'SKPI program information setting deleted successfully.',
        ],
    ],

    'report_page' => [
        'nav_label' => 'Student SKPI',
        'heading' => 'Student SKPI',
        'subheading' => 'Student Diploma Supplement (SKPI) Report',
        'search' => [
            'student_label' => 'Student',
            'student_placeholder' => 'Search Student ID or Name',
            'submit' => 'Search',
            'reset' => 'Reset',
            'empty_prompt' => 'Select a student first to check academic readiness and print the SKPI document.',
        ],
        'actions' => [
            'print_skpi' => 'Print SKPI',
        ],
        'readiness' => [
            'heading' => 'Student Academic Readiness Status',
            'ipk' => 'GPA',
            'failed_courses' => 'Failed Courses',
            'billing' => 'Billing',
            'passed_credits' => 'Passed Credits',
            'remaining_mandatory' => 'Remaining Mandatory Courses',
            'thesis_passed' => 'Thesis Passed',
            'courses_unit' => ':count Courses',
            'credits_unit' => ':count Credits',
            'paid' => 'Paid',
            'unpaid' => 'Unpaid',
            'yes' => 'Yes',
            'not_yet' => 'Not Yet',
        ],
        'notifications' => [
            'student_not_found' => 'Student record not found.',
        ],
    ],

    'print' => [
        'toolbar_title' => 'Student SKPI Report',
        'button_print' => 'Print',
        'header_id' => 'Surat Keterangan Pendamping Ijazah',
        'header_en' => 'DIPLOMA SUPPLEMENT',
        'number_prefix' => 'No. :',
    ],
];
