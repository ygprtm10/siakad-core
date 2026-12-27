<?php

return [
    'nav_label' => 'Graduation Participants',
    'label' => 'Graduation Participant',
    'plural_label' => 'Graduation Participants',

    'list_title' => 'Graduation Participants',
    'list_subheading' => 'Graduation Participant List',
    'detail_title' => 'Graduation Participant Data',
    'detail_subheading' => 'Graduation Participant Details',
    'search_placeholder' => 'Search Graduation Participants',
    'empty_table' => 'No graduation participants found.',

    'ipk_warning' => 'If GPA data does not appear, please check the student\'s latest advising period and exit period.',
    'validated_lock_notice' => 'This graduation participant has been validated and can no longer be edited or deleted.',

    'boolean' => [
        'yes' => 'Yes',
        'no' => 'No',
    ],

    'actions' => [
        'add' => 'Add',
        'action_group' => 'Actions',
        'generate_participants' => 'Generate Participants',
        'validate_participants' => 'Validate Participants',
        'set_present' => 'Set Attended Graduation',
        'print_list' => 'Print Participant List',
        'detail' => 'Detail',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'close' => 'Close',
        'back_to_list' => 'Back to List',
    ],

    'filters' => [
        'graduation_period' => 'Graduation Period',
        'all_graduation_periods' => '-- All Graduation Periods --',
        'graduation_group' => 'Graduation Group',
        'all_groups' => '-- All Groups --',
        'yudisium_period' => 'Yudisium Period',
        'all_yudisium_periods' => '-- All Yudisium Periods --',
        'study_program' => 'Study Program',
        'agrees_to_attend' => 'Agrees to Attend?',
        'is_present' => 'Attended Graduation?',
        'all' => '-- All --',
    ],

    'columns' => [
        'nim' => 'NIM',
        'name' => 'Name',
        'cohort' => 'Cohort',
        'study_program' => 'Study Program',
        'yudisium_period' => 'Yudisium Period',
        'ipk' => 'GPA',
        'agrees_to_attend' => 'Agrees to Attend',
        'is_validated' => 'Graduation Validation',
        'is_present' => 'Attended Graduation',
        'actions' => 'Actions',
    ],

    'fields' => [
        'yudisium_student' => 'Yudisium Student',
        'yudisium_student_placeholder' => 'Search NIM or student name...',
        'cohort' => 'Cohort',
        'study_program' => 'Study Program',
        'yudisium_period' => 'Yudisium Period',
        'ipk' => 'GPA',
        'graduation_period' => 'Graduation Period',
        'graduation_group' => 'Graduation Group',
        'agrees_to_attend' => 'Agrees to Attend Graduation',
        'agrees_to_attend_checkbox' => 'Attend Graduation',
        'is_validated' => 'Validate Graduation Participation',
        'is_validated_checkbox' => 'Valid',
        'is_present' => 'Attended Graduation Ceremony',
        'is_present_checkbox' => 'Present',
        'invitations_count' => 'Invitations Count',
        'extra_invitations_count' => 'Extra Invitations Count',
    ],

    'modals' => [
        'generate' => [
            'heading' => 'Graduation Participants',
            'graduation_period' => 'Graduation Period',
            'col_no' => 'No.',
            'col_study_program' => 'Study Program',
            'col_count' => 'Graduation Participants',
            'total_label' => 'Total Participants',
            'empty_preview' => 'No eligible yudisium students found for this graduation period.',
        ],
        'validate' => [
            'heading' => 'Validate Graduation Participants',
            'description' => 'Are you sure you want to validate the selected participants? (Data cannot be modified after validation)',
        ],
        'set_present' => [
            'heading' => 'Set Attended Graduation',
            'description' => 'Are you sure you want to mark the selected participants as Attended Graduation?',
        ],
        'delete' => [
            'heading' => 'Delete Graduation Participant',
            'description' => 'Are you sure you want to delete this graduation participant?',
            'bulk_description' => 'Are you sure you want to delete the selected graduation participants? Validated records will be skipped.',
        ],
    ],

    'notifications' => [
        'created' => 'Graduation participant created successfully.',
        'updated' => 'Graduation participant updated successfully.',
        'deleted' => 'Graduation participant deleted successfully.',
        'bulk_deleted' => ':deleted graduation participants deleted successfully.',
        'bulk_deleted_with_skipped' => ':deleted graduation participants deleted (:skipped skipped because already validated).',
        'none_deleted_validated' => 'No records were deleted because all selected participants are already validated.',
        'generated' => ':created graduation participants generated (:skipped already registered / skipped).',
        'validated' => ':count graduation participants validated successfully.',
        'marked_present' => ':count graduation participants marked as present.',
        'select_at_least_one' => 'Please check at least one graduation participant first.',
    ],

    'validation' => [
        'graduation_period_not_found' => 'Selected graduation period was not found.',
        'yudisium_student_required' => 'Yudisium student is required.',
        'yudisium_student_not_participant' => 'Selected student is not registered as a yudisium participant.',
        'duplicate_participant' => 'This student is already registered for the selected graduation period.',
        'locked_after_validation' => 'Validated graduation participants cannot be modified or deleted.',
    ],

    'report' => [
        'title' => 'GRADUATION PARTICIPANTS LIST',
        'empty' => 'No graduation participants match the selected filters.',
        'columns' => [
            'no' => 'No',
            'nim' => 'NIM',
            'name' => 'Student Name',
            'cohort' => 'Cohort',
            'study_program' => 'Study Program',
            'yudisium_period' => 'Yudisium Period',
            'graduation_group' => 'Group',
            'ipk' => 'GPA',
            'agrees' => 'Agrees',
            'validated' => 'Validated',
            'present' => 'Present',
            'invitations' => 'Invitations',
        ],
        'summary' => [
            'total_participants' => 'Total Participants',
            'total_validated' => 'Total Validated',
            'total_present' => 'Total Present',
            'total_invitations' => 'Total Invitations',
        ],
    ],
];
