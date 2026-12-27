<?php

return [
    'parent_label' => 'Short Semester',
    'nav_label' => 'Short Semester Configuration',
    'label' => 'Short Semester Configuration',
    'plural_label' => 'Short Semester Configurations',

    'list_title' => 'Short Semester Configuration per Study Program',
    'detail_title' => 'Setting',
    'detail_subheading' => 'Study Program Setting Details',
    'search_placeholder' => 'Search Study Program',
    'empty_table' => 'No study programs found.',

    'boolean' => [
        'yes' => 'Yes',
        'no' => 'No',
    ],

    'course_scopes' => [
        'retake_only' => 'Retake Courses Only',
        'all_courses' => 'All Courses',
    ],

    'actions' => [
        'set_rules' => 'Set Rules',
        'detail' => 'Detail',
        'edit' => 'Edit',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'apply' => 'Apply',
        'back_to_list' => 'Back to list',
    ],

    'filters' => [
        'unit' => 'Unit/Study Program',
        'lecture_system' => 'Lecture System',
        'is_open' => 'Open SP',
        'course_scope' => 'Opened Course Type',
        'all' => '-- All --',
    ],

    'columns' => [
        'faculty' => 'Faculty',
        'unit' => 'Unit/Study Program',
        'is_open' => 'Open SP',
        'course_scope' => 'Opened Course Type',
        'lecture_systems' => 'Applied Lecture Systems',
        'tariff' => 'Tariff',
        'actions' => 'Actions',
    ],

    'fields' => [
        'unit' => 'Unit',
        'is_open' => 'Open SP?',
        'open_short_semester' => 'Open Short Semester',
        'course_scope' => 'Opened Course Type',
        'course_scope_full' => 'Opened Course Type',
        'lecture_systems' => 'Applied Lecture Systems',
        'lecture_systems_helper' => 'Short semester will be opened for the following lecture systems:',
    ],

    'tariff_table' => [
        'heading' => 'Short Semester Tariffs',
        'col_no' => 'No',
        'col_lecture_system' => 'Lecture System',
        'col_tariff' => 'Tariff',
        'currency_prefix' => 'Rp',
        'placeholder' => '0',
        'empty' => 'No lecture systems have been selected for short semester yet.',
    ],

    'modals' => [
        'bulk_set_rules' => [
            'heading' => 'Study Program Settings',
            'subheading' => 'Settings will be applied to :count selected study programs',
            'warning' => 'Please review carefully; this action will overwrite previously applied short semester rules.',
        ],
    ],

    'notifications' => [
        'bulk_updated' => 'Short semester rules applied to :count study programs.',
        'updated' => 'Study program short semester settings saved successfully.',
    ],
];
