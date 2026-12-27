<?php

return [
    'parent_label' => 'Questionnaire',

    'actions' => [
        'add' => 'Add',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'copy_data' => 'Copy Data',
        'copy_submit' => 'Copy',
    ],

    'filters' => [
        'academic_period' => 'Academic Period',
        'education_level' => 'Education Level',
        'category' => 'Category',
        'all_categories' => '-- All Categories --',
    ],

    'locked_callout' => 'The questionnaire for :period has already been filled out by students, so this data can no longer be modified.',

    'validation' => [
        'copy_same_target' => 'Target period and target education level must differ from the source.',
        'copy_target_locked' => 'Target data for :period is locked because students have already submitted responses.',
        'copy_source_empty_questions' => 'There are no questionnaire questions in the source period and education level to copy.',
        'copy_source_empty_answers' => 'There are no questionnaire answers in the source period and education level to copy.',
        'period_locked' => 'Questionnaire data for this period is locked because students have already submitted responses.',
    ],

    'questions' => [
        'nav_label' => 'Question List',
        'title' => 'Question List',
        'label' => 'Questionnaire Question',
        'plural_label' => 'Question List',
        'search_placeholder' => 'Search Questions',
        'empty_table' => 'No questionnaire questions have been configured for this period and education level.',
        'columns' => [
            'no' => 'No.',
            'question' => 'Question',
            'category' => 'Category',
            'is_essay' => 'Essay?',
            'actions' => 'Actions',
        ],
        'fields' => [
            'sort_order' => 'No.',
            'question_text' => 'Question',
            'edom_category' => 'Category',
            'is_essay' => 'Essay?',
            'target_period' => 'Target Period',
            'target_education_level' => 'Target Education Level',
        ],
        'modals' => [
            'create_heading' => 'Add Questionnaire Question',
            'edit_heading' => 'Edit Questionnaire Question',
            'delete_heading' => 'Delete Questionnaire Question',
            'delete_description' => 'Are you sure you want to delete this questionnaire question?',
            'copy_heading' => 'Copy Questionnaire Questions',
        ],
        'notifications' => [
            'created' => 'Questionnaire question created successfully.',
            'updated' => 'Questionnaire question updated successfully.',
            'deleted' => 'Questionnaire question deleted successfully.',
            'copied' => ':count questionnaire questions copied successfully.',
        ],
    ],

    'answers' => [
        'nav_label' => 'Answer List',
        'title' => 'Answer List',
        'label' => 'Questionnaire Answer',
        'plural_label' => 'Answer List',
        'search_placeholder' => 'Search Answers',
        'empty_table' => 'No questionnaire answers have been configured for this period and education level.',
        'columns' => [
            'no' => 'No.',
            'label' => 'Answer',
            'score' => 'Score',
            'actions' => 'Actions',
        ],
        'fields' => [
            'sort_order' => 'No.',
            'label' => 'Answer',
            'score' => 'Score',
            'target_period' => 'Target Period',
            'target_education_level' => 'Target Education Level',
        ],
        'modals' => [
            'create_heading' => 'Add Questionnaire Answer',
            'edit_heading' => 'Edit Questionnaire Answer',
            'delete_heading' => 'Delete Questionnaire Answer',
            'delete_description' => 'Are you sure you want to delete this questionnaire answer?',
            'copy_heading' => 'Copy Questionnaire Answers',
        ],
        'notifications' => [
            'created' => 'Questionnaire answer created successfully.',
            'updated' => 'Questionnaire answer updated successfully.',
            'deleted' => 'Questionnaire answer deleted successfully.',
            'copied' => ':count questionnaire answers copied successfully.',
        ],
    ],

    'categories' => [
        'nav_label' => 'EDOM Categories',
        'title' => 'EDOM Categories',
        'label' => 'EDOM Category',
        'plural_label' => 'EDOM Categories',
        'search_placeholder' => 'Search EDOM Categories',
        'empty_table' => 'No EDOM categories found.',
        'columns' => [
            'no' => 'No.',
            'name' => 'Category Name',
            'actions' => 'Actions',
        ],
        'fields' => [
            'sort_order' => 'No.',
            'name' => 'Category Name',
        ],
        'modals' => [
            'create_heading' => 'Add EDOM Category',
            'edit_heading' => 'Edit EDOM Category',
            'delete_heading' => 'Delete EDOM Category',
            'delete_description' => 'Are you sure you want to delete this EDOM category?',
        ],
        'notifications' => [
            'created' => 'EDOM category created successfully.',
            'updated' => 'EDOM category updated successfully.',
            'deleted' => 'EDOM category deleted successfully.',
        ],
    ],
];
