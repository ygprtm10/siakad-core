<?php

return [
    'parent_label' => 'Violations',

    'units' => [
        'points' => 'Points',
    ],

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

    'types' => [
        'nav_label' => 'Violation Types',
        'heading' => 'Violation Types',
        'label' => 'Violation Type',
        'plural_label' => 'Violation Types',
        'search_placeholder' => 'Search Violation Types',
        'empty_table' => 'No violation types available.',
        'columns' => [
            'name' => 'Violation Type',
            'min_point' => 'Min Points',
            'max_point' => 'Max Points',
        ],
        'fields' => [
            'name' => 'Violation Type',
            'min_point' => 'Min Points',
            'max_point' => 'Max Points',
        ],
        'modals' => [
            'create_heading' => 'Add Violation Type',
            'edit_heading' => 'Edit Violation Type',
            'delete_heading' => 'Delete Violation Type',
            'delete_description' => 'Are you sure you want to delete this violation type?',
        ],
        'notifications' => [
            'created' => 'Violation type created successfully.',
            'updated' => 'Violation type updated successfully.',
            'deleted' => 'Violation type deleted successfully.',
        ],
        'validation' => [
            'in_use' => 'This violation type cannot be deleted because it is still referenced by groups, sanctions, or student violations.',
        ],
    ],

    'groups' => [
        'nav_label' => 'Violation Groups',
        'heading' => 'Violation Groups',
        'label' => 'Violation Group',
        'plural_label' => 'Violation Groups',
        'search_placeholder' => 'Search Violation Groups',
        'empty_table' => 'No violation groups available.',
        'columns' => [
            'violation_type' => 'Violation Type',
            'education_level' => 'Level',
            'name' => 'Violation Group',
            'points' => 'Points',
        ],
        'fields' => [
            'violation_type' => 'Violation Type',
            'violation_type_placeholder' => 'Select Violation Type',
            'education_level' => 'Education Level',
            'education_level_placeholder' => 'Select Education Level',
            'name' => 'Violation Group',
            'points' => 'Points',
        ],
        'modals' => [
            'create_heading' => 'Add Violation Group',
            'edit_heading' => 'Edit Violation Group',
            'delete_heading' => 'Delete Violation Group',
            'delete_description' => 'Are you sure you want to delete this violation group?',
        ],
        'notifications' => [
            'created' => 'Violation group created successfully.',
            'updated' => 'Violation group updated successfully.',
            'deleted' => 'Violation group deleted successfully.',
        ],
        'validation' => [
            'in_use' => 'This violation group cannot be deleted because it is still referenced by student violations.',
        ],
    ],

    'sanctions' => [
        'nav_label' => 'Violation Sanctions',
        'heading' => 'Violation Sanctions',
        'label' => 'Violation Sanction',
        'plural_label' => 'Violation Sanctions',
        'search_placeholder' => 'Search Violation Sanctions',
        'empty_table' => 'No violation sanctions available.',
        'columns' => [
            'violation_type' => 'Violation Type',
            'name' => 'Sanction',
        ],
        'fields' => [
            'violation_type' => 'Violation Type',
            'violation_type_placeholder' => 'Select Violation Type',
            'name' => 'Sanction',
        ],
        'modals' => [
            'create_heading' => 'Add Violation Sanction',
            'edit_heading' => 'Edit Violation Sanction',
            'delete_heading' => 'Delete Violation Sanction',
            'delete_description' => 'Are you sure you want to delete this violation sanction?',
        ],
        'notifications' => [
            'created' => 'Violation sanction created successfully.',
            'updated' => 'Violation sanction updated successfully.',
            'deleted' => 'Violation sanction deleted successfully.',
        ],
        'validation' => [
            'in_use' => 'This violation sanction cannot be deleted because it is still referenced by student violations.',
        ],
    ],

    'violations' => [
        'nav_label' => 'Violation List',
        'heading' => 'Student Violations',
        'detail_subheading' => 'Student Violation Details',
        'label' => 'Student Violation',
        'plural_label' => 'Student Violations',
        'search_placeholder' => 'Search Student Violations',
        'empty_table' => 'No student violations recorded yet.',
        'sections' => [
            'main' => 'Student Violation Details',
        ],
        'filters' => [
            'period' => 'Period',
            'all_periods' => '-- All Periods --',
            'type' => 'Type',
            'select_type' => '-- Select Type --',
            'group' => 'Group',
            'select_group' => '-- Select Group --',
        ],
        'columns' => [
            'period' => 'Period',
            'nim' => 'Student ID',
            'student_name' => 'Student Name',
            'violation' => 'Violation',
            'sanction' => 'Sanction',
            'date' => 'Date',
            'points' => 'Points',
            'valid' => 'Valid',
        ],
        'fields' => [
            'student' => 'Student ID (NIM)',
            'student_placeholder' => 'Search Student ID or Name',
            'violation_type' => 'Violation Type',
            'violation_type_placeholder' => 'Select Violation Type',
            'academic_period' => 'Period',
            'name' => 'Violation Name',
            'location' => 'Violation Location',
            'violation_date' => 'Violation Date',
            'violation_group' => 'Violation Group',
            'violation_group_placeholder' => 'Select Violation Group',
            'points' => 'Points',
            'sanction' => 'Sanction',
            'sanction_placeholder' => 'Select Sanction',
            'supporting_file' => 'Supporting File',
            'supporting_file_helper' => 'jpg, jpeg, pdf (maxsize: 2 MB)',
            'is_valid' => 'Valid',
        ],
        'modals' => [
            'delete' => [
                'heading' => 'Delete Student Violation',
                'description' => 'Are you sure you want to delete this student violation record?',
            ],
            'bulk_delete' => [
                'heading' => 'Delete Selected Student Violations',
                'description' => 'Are you sure you want to delete all selected student violation records?',
            ],
        ],
        'notifications' => [
            'created' => 'Student violation created successfully.',
            'updated' => 'Student violation updated successfully.',
            'deleted' => 'Student violation deleted successfully.',
        ],
        'validation' => [
            'group_type_mismatch' => 'Violation group must belong to the selected violation type.',
            'sanction_type_mismatch' => 'Violation sanction must belong to the selected violation type.',
        ],
    ],

    'validation_page' => [
        'nav_label' => 'Violation Validation',
        'heading' => 'Student Violation Validation',
        'search' => [
            'student_label' => 'Student',
            'student_placeholder' => 'Search Student ID or Name',
            'submit' => 'Find Student',
            'empty_prompt' => 'Select a student first to view and validate their violation records.',
        ],
        'summary' => [
            'heading' => 'Student Information',
            'name' => 'Name',
            'faculty' => 'Faculty',
            'study_program' => 'Study Program',
            'entry_period' => 'Entry Period',
            'semester' => 'Semester',
            'ipk' => 'GPA',
            'total_points' => 'Total Points',
            'total_valid_points' => 'Total Valid Points',
        ],
        'violations' => [
            'heading' => 'Violation Records',
            'empty' => 'This student has no recorded violations.',
        ],
        'table' => [
            'no' => 'No.',
            'period' => 'Period',
            'type_group' => 'Type & Group',
            'violation' => 'Violation',
            'sanction' => 'Sanction',
            'date' => 'Date',
            'points' => 'Points',
            'file' => 'File',
            'valid' => 'Valid?',
            'download_file' => 'Download File',
        ],
        'notifications' => [
            'student_not_found' => 'Student record not found.',
            'saved' => 'Validation for :count student violation record(s) saved successfully.',
        ],
    ],
];
