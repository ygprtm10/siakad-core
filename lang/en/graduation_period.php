<?php

return [
    'parent_label' => 'Graduation Data',
    'nav_label' => 'Graduation Periods',
    'label' => 'Graduation Period',
    'plural_label' => 'Graduation Periods',

    'title' => 'Graduation',
    'subheading' => 'Graduation List',
    'create_title' => 'Add Graduation Period',
    'detail_title' => 'Graduation Details',
    'edit_title' => 'Edit Graduation Details',
    'search_placeholder' => 'Search Graduation',
    'empty_table' => 'No graduation periods have been added yet.',

    'subnav' => [
        'detail' => 'Graduation Details',
        'yudisium_periods' => 'Yudisium Periods',
        'groups' => 'Graduation Groups',
    ],

    'actions' => [
        'add' => 'Add',
        'add_new' => 'Add New',
        'detail' => 'Detail',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'bulk_delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'back_to_list' => 'Back to List',
    ],

    'filters' => [
        'academic_period' => 'Academic Period',
        'all_periods' => '-- All Periods --',
        'year' => 'Year',
    ],

    'fields' => [
        'name' => 'Graduation Name',
        'academic_period' => 'Academic Period',
    ],

    'summary' => [
        'name' => 'Graduation Name',
        'period' => 'Period',
    ],

    'columns' => [
        'name' => 'Graduation Name',
        'academic_period' => 'Academic Period',
        'actions' => 'Actions',
    ],

    'modals' => [
        'delete_heading' => 'Delete Graduation Period',
        'delete_description' => 'Are you sure you want to delete this graduation period and all associated graduation groups?',
        'delete_group_heading' => 'Delete Graduation Group',
        'delete_group_description' => 'Are you sure you want to delete this graduation group?',
    ],

    'notifications' => [
        'created' => 'Graduation period created successfully.',
        'updated' => 'Graduation period updated successfully.',
        'deleted' => 'Graduation period deleted successfully.',
        'yudisium_attached' => 'Yudisium period linked to graduation period.',
        'yudisium_detached' => 'Yudisium period removed from graduation period.',
        'group_deleted' => 'Graduation group deleted successfully.',
    ],

    'validation' => [
        'yudisium_period_not_found' => 'Selected yudisium period was not found.',
    ],

    'yudisium_periods' => [
        'title' => 'Yudisium Participant Periods',
        'subheading' => 'Yudisium Participant Period List',
        'section_heading' => 'Yudisium Periods',
        'empty_year' => 'No yudisium periods found for the selected year.',
    ],

    'groups' => [
        'title' => 'Graduation Groups',
        'subheading' => 'Graduation Group List',
        'empty_table' => 'No graduation groups have been entered yet',
        'columns' => [
            'name' => 'Group Name',
            'ceremony_date' => 'Date',
            'venue' => 'Venue',
            'time' => 'Time',
            'quota' => 'Quota',
            'participants_count' => 'Participants',
            'actions' => 'Actions',
        ],
    ],
];
