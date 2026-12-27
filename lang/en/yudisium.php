<?php

return [
    'parent_label' => 'Judicium Data',

    'actions' => [
        'add' => 'Add',
        'edit' => 'Edit',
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

    'decree' => [
        'nav_label' => 'Judicium Decree',
        'label' => 'Judicium Decree',
        'plural_label' => 'Judicium Decrees',
        'list_title' => 'Judicium Decree Determination',
        'create_title' => 'Add Judicium Decree',
        'edit_title' => 'Edit Judicium Decree',
        'view_title' => 'Judicium Decree Detail',
        'search_placeholder' => 'Search Judicium Decrees',
        'empty_table' => 'No data available',

        'statuses' => [
            'draft' => 'Draft',
            'finalized' => 'Finalized',
        ],

        'filters' => [
            'academic_period' => 'Academic Period',
            'all_academic_periods' => '-- All Academic Periods --',
            'yudisium_period' => 'Judicium Period',
            'all_yudisium_periods' => '-- All Judicium Periods --',
            'choose_all' => '-- Select All --',
            'unit' => 'Unit',
            'status' => 'Status',
            'all_statuses' => '-- All Statuses --',
        ],

        'columns' => [
            'decree_number' => 'Judicium Decree Number',
            'yudisium_period' => 'Judicium Period',
            'decree_date' => 'Decree Date',
            'ceremony_date' => 'Judicium Ceremony Date',
            'status' => 'Status',
            'participants_count' => 'Judicium Participants',
            'actions' => 'Actions',
        ],

        'form' => [
            'filter_section' => 'Filter Judicium Participants',
            'decree_section' => 'Judicium Decree Data',
            'ceremony_date' => 'Exit / Graduation Date',
            'decree_number' => 'Judicium Decree Number',
            'decree_date' => 'Decree Date',
            'participants_section' => 'Judicium Participants (:count)',
            'participants_notice' => 'This list only displays judicium participants who do not yet have a decree',
            'search_participants_placeholder' => 'Search NIM or student name...',
            'no_participants' => 'No judicium participants without a decree match the current filters.',
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Student Name',
                'study_program' => 'Study Program',
                'entry_period' => 'Cohort',
                'yudisium_period' => 'Judicium Period',
            ],
            'pagination' => [
                'showing' => 'Showing :from - :to of :total records',
                'previous' => 'Previous',
                'next' => 'Next',
                'page_of' => 'Page :page of :last',
            ],
        ],

        'detail' => [
            'summary_section' => 'Judicium Decree Information',
            'participants_section' => 'Judicium Participants (:count)',
            'fields' => [
                'decree_number' => 'Judicium Decree Number',
                'decree_date' => 'Decree Date',
                'ceremony_date' => 'Exit / Ceremony Date',
                'academic_period' => 'Academic Period',
                'yudisium_period' => 'Judicium Period',
                'status' => 'Determination Status',
                'participants_count' => 'Participant Count',
                'finalized_at' => 'Finalized At',
                'finalized_by' => 'Finalized By',
            ],
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Student Name',
                'study_program' => 'Study Program',
                'entry_period' => 'Cohort',
                'yudisium_period' => 'Judicium Period',
                'student_status' => 'Student Status',
                'sk_number' => 'Decree No.',
                'sk_date' => 'Decree Date',
            ],
            'empty_participants' => 'No judicium participants are currently attached to this decree.',
        ],

        'actions' => [
            'finalize' => 'Finalize Decree',
            'revert_finalization' => 'Revert Finalization',
        ],

        'modals' => [
            'finalize' => [
                'heading' => 'Confirm Judicium Decree Finalization',
                'description' => 'Are you sure you want to finalize this judicium decree? All attached participants will have their student status updated to Graduated.',
                'submit' => 'Finalize Decree',
            ],
            'revert' => [
                'heading' => 'Confirm Decree Finalization Reversal',
                'description' => 'Are you sure you want to revert this finalized judicium decree? Its status will return to Draft and graduated participants will be restored to Active.',
                'submit' => 'Revert Finalization',
            ],
            'delete' => [
                'heading' => 'Delete Judicium Decree',
                'description' => 'Are you sure you want to delete this judicium decree? All attached participants will be detached and return to without-decree status.',
            ],
        ],

        'validation' => [
            'participants_required' => 'Select at least 1 judicium participant to include in the decree.',
            'decree_number_unique' => 'This judicium decree number is already in use.',
        ],

        'notifications' => [
            'created' => 'Judicium decree saved successfully.',
            'updated' => 'Judicium decree updated successfully.',
            'finalized' => 'Judicium decree finalized and attached students marked as Graduated.',
            'reverted' => 'Judicium decree finalization reverted to Draft.',
            'deleted' => 'Judicium decree deleted successfully.',
        ],
    ],

    'numbering' => [
        'nav_label' => 'Document Numbering',
        'title' => 'Document Numbering',
        'subheading' => 'Judicium Document Numbering (Decree/Diploma/Transcript)',
        'search_placeholder' => 'Search Document Numbering',
        'empty_table' => 'No data available',

        'filters' => [
            'yudisium_period' => 'Judicium Period',
            'all_yudisium_periods' => '-- All Judicium Periods --',
            'study_program' => 'Study Program',
        ],

        'columns' => [
            'nim' => 'NIM',
            'student_name' => 'Student Name',
            'sk_number' => 'Decree No.',
            'sk_date' => 'Decree Date',
            'diploma_number' => 'Diploma No.',
            'diploma_date' => 'Diploma Date',
            'transcript_number' => 'Transcript No.',
            'transcript_date' => 'Transcript Date',
            'pisn_number' => 'National Diploma No. (PISN)',
            'diploma_collected_at' => 'Diploma Collection Date',
            'skpi_number' => 'SKPI No.',
            'skpi_date' => 'SKPI Date',
        ],

        'actions' => [
            'sk' => 'Decree Numbering',
            'diploma' => 'Diploma Numbering',
            'transcript' => 'Transcript Numbering',
            'skpi' => 'SKPI Numbering',
        ],

        'modals' => [
            'sk_heading' => 'Judicium Decree Numbering',
            'diploma_heading' => 'Diploma Numbering',
            'transcript_heading' => 'Transcript Numbering',
            'skpi_heading' => 'SKPI Numbering',
            'doc_labels' => [
                'sk' => 'Judicium Decree',
                'diploma' => 'Diploma',
                'transcript' => 'Transcript',
                'skpi' => 'SKPI',
            ],
            'callout_line_1' => 'The * wildcard in Number will be replaced by a sequential number starting from Start based on participant NIM',
            'callout_line_2' => 'Important: All :label Numbers in the table below will be Regenerated',
            'fields' => [
                'pattern' => 'Number',
                'pattern_placeholder' => '15.***',
                'start_number' => 'Start',
                'document_date' => 'Date',
            ],
            'submit' => 'Set Number and Date',
        ],

        'notifications' => [
            'generated' => 'Successfully numbered :count judicium participants for :label.',
            'no_participants' => 'No judicium participants match the active filters to number.',
        ],
    ],
];
