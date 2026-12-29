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
        'group_created' => 'Graduation group created successfully.',
        'group_updated' => 'Graduation group updated successfully.',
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
        'create_title' => 'Add Graduation Group',
        'detail_title' => 'Graduation Group Details',
        'edit_title' => 'Edit Graduation Group',
        'empty_table' => 'No graduation groups have been entered yet',
        'empty_study_programs' => 'No study programs are available.',
        'unlimited_label' => 'Unlimited (0)',
        'sections' => [
            'group_info' => 'Graduation Group Information',
            'study_programs' => 'Study Programs',
        ],
        'fields' => [
            'name' => 'Group Name',
            'ceremony_date' => 'Graduation Date',
            'venue' => 'Graduation Venue',
            'start_time' => 'Start Time',
            'end_time' => 'End Time',
            'invitations_per_participant' => 'Invitations per Participant',
            'seat_capacity' => 'Seat Capacity ( 0 unlimited )',
            'persons_per_invitation' => 'Persons per Invitation',
        ],
        'counters' => [
            'selected_programs_badge' => ':selected / :total Programs selected',
            'selected_graduates' => 'Students from Selected Study Programs : :count',
            'total_guests' => 'Expected Guests Attending : :count',
        ],
        'columns' => [
            'name' => 'Group Name',
            'ceremony_date' => 'Date',
            'venue' => 'Venue',
            'time' => 'Time',
            'quota' => 'Quota',
            'participants_count' => 'Participants',
            'actions' => 'Actions',
        ],
        'validation' => [
            'name_required' => 'Group name is required.',
            'ceremony_date_required' => 'Graduation date is required.',
            'venue_required' => 'Graduation venue is required.',
            'end_time_after_start' => 'End time must be later than start time.',
            'invitations_min' => 'Invitations per participant must be at least 0.',
            'seat_capacity_min' => 'Seat capacity must be at least 0.',
            'persons_min' => 'Persons per invitation must be at least 1.',
            'study_programs_required' => 'Select at least 1 study program for this graduation group.',
        ],
    ],
];
