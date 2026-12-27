<?php

return [
    'parent_label' => 'Judicium Data',

    'actions' => [
        'save' => 'Save',
        'cancel' => 'Cancel',
        'close' => 'Close',
        'back_to_list' => 'Back to List',
        'detail' => 'Detail',
        'delete' => 'Delete',
        'upload_file' => 'Upload / Replace File',
        'delete_file' => 'Delete File',
        'open_file' => 'View File',
    ],

    'verification_statuses' => [
        'draft' => 'Draft',
        'pending_verification' => 'Pending Verification',
        'needs_revision' => 'Needs Revision',
        'approved' => 'Approved',
    ],

    'period_statuses' => [
        'ongoing' => 'Ongoing',
        'elapsed' => 'Elapsed',
    ],

    'thesis_statuses' => [
        'completed' => 'COMPLETED',
        'in_progress' => 'IN PROGRESS',
        'not_taken' => 'NOT TAKEN',
    ],

    'eligibility_badges' => [
        'eligible' => 'ELIGIBLE',
        'ineligible' => 'INELIGIBLE',
    ],

    'eligibility_reasons' => [
        'registered_participant' => 'Registered as Judicium Participant: :period',
        'unpaid_bills' => 'Still Has Unpaid Bills',
        'thesis_not_taken' => 'Final Thesis Not Yet Taken',
        'thesis_in_progress' => 'Final Thesis Not Completed Yet',
        'min_ipk' => 'Minimum Graduation GPA :ipk',
        'min_credits' => 'Minimum Passed Credits :credits SKS',
        'remaining_mandatory' => 'Still Has :count Remaining Mandatory Courses',
        'all_met' => 'Meets All Judicium Requirements',
    ],

    'study_duration_format' => ':years Years :months Months (:semesters semesters)',

    'eligibility' => [
        'nav_label' => 'Eligible / Judicium Registration',
        'label' => 'Eligible Judicium',
        'plural_label' => 'Eligible Judicium',
        'title' => 'Eligible Judicium',
        'subheading' => 'List of Students Eligible for Judicium',
        'search_placeholder' => 'Search Eligible Judicium',
        'empty_table' => 'No student records found.',

        'filters' => [
            'academic_period' => 'Academic Period',
            'unit' => 'Work Unit',
            'entry_period' => 'Cohort',
            'all_entry_periods' => '-- All Cohorts --',
            'eligibility_status' => 'Eligibility Status',
            'all_eligibility_statuses' => '-- All Statuses --',
            'eligible' => 'Eligible',
            'ineligible' => 'Ineligible',
            'participant_status' => 'Judicium Participant Status',
            'all_participant_statuses' => '-- All Participant Statuses --',
            'registered' => 'Already Registered',
            'unregistered' => 'Not Yet Registered',
        ],

        'columns' => [
            'student' => 'Student',
            'study_program' => 'Study Program',
            'study_duration' => 'Study Duration',
            'passed_credits' => 'Passed Credits',
            'passed_ipk' => 'Passed GPA',
            'thesis' => 'Final Thesis',
            'remaining_mandatory' => 'Remaining Mandatory Courses',
            'bill_free' => 'Bill Free',
            'status' => 'Status',
            'notes' => 'Notes',
            'actions' => 'Actions',
        ],

        'actions' => [
            'show_recap' => 'Show Recapitulation',
            'print' => 'Print',
            'bulk_add' => 'Bulk Add Judicium Applications',
            'add_single' => 'Add to Judicium',
        ],

        'recap_modal' => [
            'heading' => 'Eligible Judicium Students Recapitulation',
            'columns' => [
                'study_program' => 'Study Program',
                'entry_period' => 'Cohort',
                'eligible_count' => 'Eligible Count',
            ],
            'total_label' => 'Total Eligible Students',
            'empty' => 'No eligible judicium students match the selected filters.',
        ],

        'bulk_add_modal' => [
            'heading' => 'Add Judicium Application',
            'period_field' => 'Judicium Period',
            'period_placeholder' => 'Select Judicium Period',
            'info_callout' => 'Displayed judicium periods correspond to the academic period and study program selected in this page filters.',
        ],

        'single_add_modal' => [
            'heading' => 'Add Student to Judicium',
            'description' => 'Register students who have met graduation requirements into an available judicium period.',
            'ineligible_warning' => 'Student is ineligible: Does not meet graduation requirements.',
            'student_info_section' => 'Student Information',
            'fields' => [
                'nim' => 'Student ID (NIM)',
                'name' => 'Name',
                'study_program' => 'Study Program',
                'entry_period' => 'Cohort',
                'yudisium_period' => 'Select Judicium Period',
            ],
            'period_table' => [
                'name' => 'Period Name',
                'status' => 'Period Status',
                'start_date' => 'Start Date',
                'end_date' => 'End Date',
                'eligibility' => 'Eligibility Status',
            ],
            'no_periods' => 'No judicium periods are currently available.',
        ],

        'notifications' => [
            'single_saved' => 'Student successfully registered into judicium application.',
            'bulk_saved' => ':created judicium applications added (:skipped skipped as already registered).',
            'no_valid_students' => 'No selected students to process.',
        ],

        'report' => [
            'title' => 'ELIGIBLE JUDICIUM STUDENTS',
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Student Name',
                'study_program' => 'Study Program',
                'study_duration' => 'Study Duration',
                'passed_credits' => 'Passed Credits',
                'passed_ipk' => 'Passed GPA',
                'thesis' => 'Final Thesis',
                'remaining_mandatory' => 'Remaining Mandatory',
                'bill_free' => 'Bill Free',
                'status' => 'Status',
                'notes' => 'Notes',
            ],
            'bill_free_yes' => 'Cleared',
            'bill_free_no' => 'Unpaid',
            'empty' => 'No student records match these filter criteria.',
        ],
    ],

    'validation' => [
        'nav_label' => 'Judicium Application Validation',
        'label' => 'Judicium Application Validation',
        'plural_label' => 'Judicium Application Validations',
        'title' => 'Judicium Application Validation',
        'subheading' => 'Students who have applied for judicium',
        'search_placeholder' => 'Search Judicium Application Validation',
        'empty_table' => 'No judicium applications found.',

        'filters' => [
            'academic_period' => 'Academic Period',
            'all_periods' => '-- All Periods --',
            'unit' => 'Unit',
            'yudisium_period' => 'Judicium Period',
            'all_yudisium_periods' => '-- All Periods --',
            'participant' => 'Judicium Participant',
            'all_participants' => '-- All Participant Statuses --',
            'is_participant_yes' => 'Already Judicium Participant',
            'is_participant_no' => 'Not Yet Judicium Participant',
            'status' => 'Status',
            'all_statuses' => '-- All Statuses --',
        ],

        'columns' => [
            'student' => 'Student',
            'program_and_entry' => 'Study Program & Cohort',
            'yudisium_period' => 'Judicium Period',
            'verification_status' => 'Verification Status',
            'is_participant' => 'Judicium Participant?',
            'actions' => 'Actions',
        ],

        'actions' => [
            'add_application' => 'Add Judicium Application',
            'approve' => 'Approve',
            'cancel_approval' => 'Cancel Approval',
        ],

        'modals' => [
            'approve' => [
                'heading' => 'Confirm Judicium Validation',
                'description' => 'Are you sure you want to validate the judicium applications from the following students?',
                'submit' => 'Approve',
            ],
            'cancel_approval' => [
                'heading' => 'Confirm Validation Cancellation',
                'description' => 'Are you sure you want to cancel the judicium validation for the following students?',
                'submit' => 'Cancel Approval',
            ],
            'delete' => [
                'heading' => 'Delete Judicium Application',
                'description' => 'Are you sure you want to delete this judicium application along with all uploaded requirement documents?',
            ],
        ],

        'notifications' => [
            'approved' => ':count judicium applications approved and marked as judicium participants.',
            'approval_cancelled' => 'Validation cancelled for :count judicium applications.',
            'deleted' => 'Judicium application deleted successfully.',
        ],
    ],

    'detail' => [
        'title' => 'Judicium Application Document Detail',
        'breadcrumb' => 'Document Detail',
        'participant_warning' => 'Student is already a judicium participant. Changing the judicium period can only be done in the Judicium List.',

        'sections' => [
            'yudisium_data' => 'Judicium Data',
            'requirements' => 'Judicium Requirement Documents',
            'requirements_subtitle' => 'Please complete all required documents and requirements to register for judicium.',
            'identity_documents' => 'ID Card (KTP) and Passport Photo Upload',
        ],

        'summary_fields' => [
            'student_name' => 'Student Name',
            'nim' => 'NIM',
            'nik' => 'National ID (NIK)',
            'gender' => 'Gender',
            'birth_place_date' => 'Place & Date of Birth',
            'student_status' => 'Student Status',
            'entry_period' => 'Cohort',
            'study_program' => 'Study Program',
            'yudisium_period' => 'Judicium Period',
            'registered_at' => 'Registration Date',
            'eligibility_status' => 'Eligibility Status',
            'application_status' => 'Application Status',
            'is_participant' => 'Judicium Participant',
            'approved_at' => 'Approval Date',
        ],

        'yes' => 'Yes',
        'no' => 'No',
        'not_uploaded' => 'No file uploaded yet',
        'last_updated' => 'Last Updated: :time',
        'never_updated' => 'Last Updated: -',

        'requirements_table' => [
            'no' => 'No.',
            'name' => 'Requirement Name',
            'upload' => 'Upload File',
            'verification_status' => 'Verification Status',
            'revision_notes' => 'Revision Notes',
            'revision_placeholder' => 'Write revision notes if needed...',
            'empty' => 'No active judicium document requirements configured.',
        ],

        'identity' => [
            'ktp_title' => 'Upload ID Card (KTP)',
            'ktp_subtitle' => 'Photo/Scan of ID Card',
            'photo_title' => 'Upload Passport Photo',
            'photo_subtitle' => 'Upload Passport Photo',
            'verification_status' => 'Verification Status',
            'empty_ktp' => 'No ID card photo/scan uploaded yet',
            'empty_photo' => 'No passport photo uploaded yet',
        ],

        'upload_modals' => [
            'document_heading' => 'Upload File: :name',
            'document_field' => 'Requirement Document',
            'document_helper' => 'Supported formats: PDF, JPG, JPEG, PNG. Max size 5 MB.',
            'ktp_heading' => 'Upload ID Card (KTP) Photo / Scan',
            'ktp_field' => 'ID Card File',
            'photo_heading' => 'Upload Passport Photo',
            'photo_field' => 'Passport Photo File',
            'image_helper' => 'Image formats (JPG, JPEG, PNG). Max size 2 MB.',
            'delete_document_heading' => 'Delete Requirement File',
            'delete_document_description' => 'Are you sure you want to remove the uploaded file for this requirement?',
            'delete_identity_heading' => 'Delete Identity File',
            'delete_identity_description' => 'Are you sure you want to remove this uploaded identity file?',
        ],

        'notifications' => [
            'verification_saved' => 'Judicium application verification statuses saved successfully.',
            'document_uploaded' => 'Requirement document updated successfully.',
            'document_deleted' => 'Requirement document deleted successfully.',
            'identity_uploaded' => 'Identity document updated successfully.',
            'identity_deleted' => 'Identity document deleted successfully.',
        ],
    ],
];
