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

    'participants' => [
        'nav_label' => 'Judicium List / Add Participant',
        'label' => 'Judicium Participant',
        'plural_label' => 'Judicium List',
        'list_title' => 'Judicium List',
        'list_subheading' => 'List of Registered Judicium Students',
        'create_title' => 'Judicium Data',
        'create_subheading' => 'Judicium Participant Student Detail',
        'search_placeholder' => 'Search Judicium List',
        'empty_table' => 'No judicium participants registered yet.',

        'filters' => [
            'yudisium_period' => 'Judicium Period',
            'study_program' => 'Study Program',
            'entry_year' => 'Cohort',
            'student_status' => 'Student Status',
            'choose_all' => '-- Select All --',
        ],

        'columns' => [
            'yudisium_period' => 'Judicium Period',
            'student_name' => 'Student Name',
            'program_and_entry' => 'Program & Entry Period',
            'student_status' => 'Student Status',
            'sk_number' => 'Judicium Decree No.',
            'diploma_and_pisn' => 'Diploma No. / PISN',
            'semester' => 'Sem',
            'credits' => 'Credits',
            'ipk' => 'GPA',
            'predicate' => 'Graduation Predicate',
            'actions' => 'Actions',
        ],

        'actions' => [
            'action_group' => 'Actions',
            'print_group' => 'Print',
            'check_pisn_status' => 'Check PISN Upload Status',
            'add_new' => 'Add New',
            'change_history' => 'Change History',
            'import_pisn' => 'Import PISN',
            'import_yudisium' => 'Import Judicium',
            'download_photos' => 'Download Graduated Student Photos',
            'print_yudisium_list' => 'Judicium List',
            'print_transcript' => 'Student Transcript',
            'print_diploma' => 'Student Diploma',
            'download_template' => 'Download',
            'import_submit' => 'Import',
            'download_submit' => 'Download',
        ],

        'form' => [
            'info_callout_title' => 'Student Graduation Rule',
            'info_callout_intro' => 'Filling all three fields below will automatically update the Student Status to Graduated:',
            'info_callout_bullets' => [
                'Judicium Decree No.',
                'Judicium Decree Date',
                'Exit / Graduation Date',
            ],
            'warning_callout_title' => 'PISN Input Notice',
            'warning_callout_body' => 'Leave the National Diploma Number (PISN/Professional Certificate) blank/null if not yet issued so PISN system reads remain valid.',
            'section_title' => 'Participant & Judicium Document Data',
            'fields' => [
                'student_id' => 'Student',
                'student_placeholder' => 'Search NIM or Student Name...',
                'yudisium_period_id' => 'Judicium Period',
                'yudisium_period_placeholder' => '-- Select Judicium Period --',
                'graduation_date' => 'Exit Date',
                'sk_date' => 'Judicium Decree Date',
                'sk_number' => 'Judicium Decree No.',
                'diploma_date' => 'Diploma Date',
                'diploma_number' => 'University Diploma No.',
                'transcript_date' => 'Transcript Date',
                'transcript_number' => 'Transcript No.',
                'skpi_number' => 'SKPI No.',
                'skpi_date' => 'SKPI Date',
                'pisn_number' => 'National Diploma No. (PISN/Professional Certificate)',
                'is_diploma_collected' => 'Diploma Collected?',
                'diploma_collected_at' => 'Diploma Collection Date',
                'semester' => 'Semester',
                'passed_credits' => 'Passed Credits',
                'passed_ipk' => 'Passed GPA',
            ],
        ],

        'pisn_status' => [
            'modal_heading' => 'PISN Import Process List',
            'empty' => 'No PISN import process is currently running',
            'columns' => [
                'started_at' => 'Request Start Time',
                'total' => 'Total',
                'success' => 'Succeeded',
                'failed' => 'Failed',
                'notes' => 'Notes',
                'duration' => 'Duration',
                'actions' => 'Action',
            ],
            'statuses' => [
                'running' => 'Running',
                'completed' => 'Completed',
                'failed' => 'Failed',
            ],
            'row_skipped' => 'Row :row skipped because NIM or PISN is empty.',
            'row_not_found' => 'Row :row: Participant with NIM ":nim" was not found.',
        ],

        'history' => [
            'title' => 'Judicium History',
            'subheading' => 'Judicium History Data',
            'back_to_participant' => 'Back to Judicium Data',
            'student_summary' => 'Student Information',
            'show_all' => 'Show All',
            'empty_table' => 'No judicium data change history recorded yet.',
            'strip' => [
                'nim' => 'NIM',
                'student_name' => 'Student Name',
                'study_program' => 'Study Program',
                'credits_and_ipk' => 'Passed Credits / Passed GPA',
                'curriculum_year' => 'Curriculum Year',
                'semester' => 'Semester',
                'student_status' => 'Student Status',
                'entry_period' => 'Cohort',
            ],
            'columns' => [
                'occurred_at' => 'Time',
                'action' => 'Action',
                'user' => 'User',
                'old_values' => 'Initial Data',
                'new_values' => 'New Data',
            ],
        ],

        'modals' => [
            'import_pisn' => [
                'heading' => 'Import PISN',
                'file_label' => 'File Upload',
                'file_helper' => 'xlsx, xls (maxsize: 5 MB)',
                'yudisium_period' => 'Judicium Period',
                'study_program' => 'Study Program',
                'info_title' => 'PISN Import Instructions',
                'info_body' => 'Use the Download button to get the Excel template (Format Isian). Importing updates ONLY the National Diploma Number (PISN) column matched by existing judicium participant NIM.',
            ],
            'import_yudisium' => [
                'heading' => 'Import Judicium',
                'file_label' => 'File Upload',
                'file_helper' => 'xlsx, xls (maxsize: 5 MB)',
                'info_title' => 'Judicium Import Instructions',
                'info_body' => 'Use the Download button to get the 2-sheet Excel template (Format Isian and Daftar Periode Yudisium). Filling Exit Date, Decree Date, and Decree No. together automatically marks the student as Graduated.',
            ],
            'download_photos' => [
                'heading' => 'Download Graduated Student Photos',
                'yudisium_period' => 'Judicium Period',
                'unit_key' => 'Work Unit',
            ],
            'delete' => [
                'heading' => 'Delete Judicium Participant',
                'description' => 'Are you sure you want to delete this judicium participant record?',
            ],
            'bulk_delete' => [
                'heading' => 'Delete Selected Judicium Participants',
                'description' => 'Are you sure you want to delete all selected judicium participants?',
            ],
        ],

        'import_errors' => [
            'file_missing' => 'Excel file was not found or could not be read.',
            'empty_file' => 'Excel file contains no data rows to import.',
            'row_missing_required' => 'Row :row: NIM and Judicium Period are required.',
            'row_student_not_found' => 'Row :row: Student with NIM ":nim" was not found.',
            'row_period_not_found' => 'Row :row: Judicium Period ":period" was not found.',
        ],

        'notifications' => [
            'created' => 'Judicium participant added successfully.',
            'created_graduated' => 'Judicium participant added and student status automatically updated to Graduated.',
            'updated' => 'Judicium participant updated successfully.',
            'updated_graduated' => 'Judicium participant updated and student status automatically updated to Graduated.',
            'deleted' => 'Judicium participant deleted successfully.',
            'import_pisn_result' => 'PISN import completed: :updated updated, :skipped skipped, :not_found not found.',
            'import_yudisium_result' => 'Judicium import completed: :imported imported, :skipped skipped.',
            'no_photos' => 'No graduated student photo files were found for the selected period and work unit.',
        ],
    ],

    'requirements' => [
        'nav_label' => 'Judicium Requirements',
        'label' => 'Judicium Requirement',
        'plural_label' => 'Judicium Requirements',
        'title' => 'Judicium Requirements',
        'search_placeholder' => 'Search Judicium Requirements',
        'empty_table' => 'No judicium requirements configured yet.',

        'columns' => [
            'no' => 'No.',
            'name' => 'Requirement Name',
            'description' => 'Description',
            'is_active' => 'Active?',
            'actions' => 'Actions',
        ],

        'fields' => [
            'name' => 'Requirement Name',
            'description' => 'Description',
            'is_active_toggle' => 'Active?',
        ],

        'modals' => [
            'create_heading' => 'Add Judicium Requirement',
            'edit_heading' => 'Edit Judicium Requirement',
            'delete_heading' => 'Delete Judicium Requirement',
            'delete_description' => 'Are you sure you want to delete this judicium requirement?',
        ],

        'notifications' => [
            'created' => 'Judicium requirement added successfully.',
            'updated' => 'Judicium requirement updated successfully.',
            'deleted' => 'Judicium requirement deleted successfully.',
            'in_use' => 'This judicium requirement is currently used in Requirements by Study Program and cannot be deleted.',
        ],
    ],

    'period_requirements' => [
        'nav_label' => 'Requirements by Study Program',
        'label' => 'Study Program Judicium Requirement',
        'plural_label' => 'Requirements by Study Program',
        'title' => 'Requirements by Study Program',
        'detail_title' => 'Study Program Judicium Requirement Settings',
        'search_placeholder' => 'Search Requirements by Study Program',
        'empty_table' => 'No study program judicium requirement settings found.',
        'empty_items' => 'No requirements have been added to this setting yet.',
        'inheritance_note' => 'Settings will be applied to all units under :unit.',

        'callout' => [
            'bullet_1' => 'Requirement settings configured at University or Faculty level apply automatically to all child study programs unless overridden.',
            'bullet_2_prefix' => 'If a requirement option does not appear, ensure the requirement is active',
            'bullet_2_link' => 'here',
        ],

        'filters' => [
            'academic_period' => 'Academic Period',
            'unit' => 'Unit',
        ],

        'fields' => [
            'academic_period' => 'Academic Period',
            'unit' => 'Unit',
        ],

        'placeholders' => [
            'select_period' => '-- Select Academic Period --',
            'select_unit' => '-- Select Unit --',
            'select_requirement' => '-- Select Judicium Requirement --',
        ],

        'sections' => [
            'items_heading' => 'Judicium Requirements List',
        ],

        'columns' => [
            'study_program' => 'Study Program',
            'requirements' => 'Judicium Requirements',
            'requirement_name' => 'Requirement Name',
            'description' => 'Description',
            'upload' => 'Upload',
            'upload_question' => 'Upload?',
            'is_required' => 'Mandatory?',
            'actions' => 'Actions',
        ],

        'actions' => [
            'add_setting' => 'Add Requirement Setting',
            'add_requirement' => '+ Add Requirement',
            'see_all' => 'View All',
            'edit_requirements' => 'Edit Requirements',
        ],

        'modals' => [
            'detail_heading' => 'Judicium Requirements Detail :unit',
            'group_subheader' => ':unit Requirements',
            'delete_heading' => 'Delete Study Program Requirement Setting',
            'delete_description' => 'Are you sure you want to delete the judicium requirement setting for this unit?',
        ],

        'validation' => [
            'header_required' => 'Academic Period and Unit are required.',
            'duplicate_requirement' => 'Each judicium requirement may only be selected once per setting.',
            'period_unit_unique' => 'A requirement setting for this Academic Period and Unit already exists.',
        ],

        'notifications' => [
            'created' => 'Study program judicium requirement setting saved successfully.',
            'updated' => 'Study program judicium requirement setting updated successfully.',
            'deleted' => 'Study program judicium requirement setting deleted successfully.',
        ],
    ],

    'reports' => [
        'yudisium_list' => [
            'nav_label' => 'Judicium List',
            'title' => 'Judicium',
            'report_title' => 'JUDICIUM PARTICIPANTS LIST',
            'fields' => [
                'yudisium_period' => 'Judicium Period',
                'diploma_collection_status' => 'Diploma Collection Status',
                'unit' => 'Work Unit',
                'entry_year' => 'Cohort',
            ],
            'placeholders' => [
                'all_periods' => '-- All Judicium Periods --',
                'select_entry_year' => '-- Select Cohort --',
            ],
            'collection_statuses' => [
                'all' => 'All',
                'collected' => 'Collected',
                'uncollected' => 'Not Collected',
            ],
            'columns' => [
                'no' => 'No',
                'nim' => 'NIM',
                'student_name' => 'Student Name',
                'study_program' => 'Study Program',
                'entry_year' => 'Cohort',
                'yudisium_period' => 'Judicium Period',
                'sk_number' => 'Judicium Decree No.',
                'sk_date' => 'Decree Date',
                'graduation_date' => 'Exit Date',
                'diploma_number' => 'Diploma No.',
                'pisn_number' => 'National Diploma No. (PISN)',
                'diploma_status' => 'Diploma Collection',
                'ipk' => 'GPA',
                'predicate' => 'Graduation Predicate',
            ],
            'empty' => 'No judicium participant records match the selected filters.',
        ],

        'student_transcript' => [
            'nav_label' => 'Student Transcript',
            'title' => 'Transcript',
            'report_title' => 'ACADEMIC TRANSCRIPT',
            'fields' => [
                'student' => 'Student',
                'unit' => 'Work Unit',
                'yudisium_period' => 'Judicium Period',
                'entry_year' => 'Cohort',
            ],
            'placeholders' => [
                'search_student' => 'Search NIM or Student Name...',
                'select_period' => '-- Select Judicium Period --',
                'select_entry_year' => '-- Select Cohort --',
            ],
            'helpers' => [
                'student_optional' => 'Fill only if you want to display 1 selected student',
            ],
            'meta' => [
                'transcript_number' => 'Transcript No.',
                'transcript_date' => 'Transcript Date',
                'diploma_number' => 'Diploma No.',
                'pisn_number' => 'National Diploma No. (PISN)',
                'yudisium_period' => 'Judicium Period',
                'graduation_date' => 'Graduation Date',
                'predicate' => 'Graduation Predicate',
            ],
            'empty' => 'No student records found to print on the academic transcript.',
        ],

        'student_diploma' => [
            'nav_label' => 'Student Diploma',
            'title' => 'Student Diploma',
            'report_title' => 'DIPLOMA CERTIFICATE',
            'fields' => [
                'student' => 'Student',
                'unit' => 'Work Unit',
                'yudisium_period' => 'Judicium Period',
                'entry_year' => 'Cohort',
            ],
            'placeholders' => [
                'search_student' => 'Search Student',
                'select_period' => '-- Select Judicium Period --',
                'select_entry_year' => '-- Select Cohort --',
            ],
            'helpers' => [
                'student_optional' => 'Fill only if you want to display 1 selected student',
            ],
            'certificate' => [
                'diploma_number' => 'Diploma Number',
                'pisn_number' => 'National Diploma Number (PISN)',
                'certify_line' => 'This is to certify that',
                'name' => 'Full Name',
                'nim' => 'Student ID Number (NIM)',
                'birth_place_date' => 'Place and Date of Birth',
                'study_program' => 'Study Program',
                'education_level' => 'Education Level',
                'graduation_date' => 'Graduation Date',
                'sk_number' => 'Judicium Decree Number',
                'predicate' => 'Graduation Predicate',
                'confer_line' => 'Has successfully completed all prescribed academic requirements and is therefore conferred all rights and privileges pertaining to this diploma, and is entitled to bear the academic degree of:',
                'rector_title' => 'Rector',
                'dean_title' => 'Dean',
            ],
            'empty' => 'No judicium participant records found to print on the diploma.',
        ],
    ],

    'periods' => [
        'nav_label' => 'Judicium Period',
        'label' => 'Judicium Period',
        'plural_label' => 'Judicium Periods',
        'title' => 'Judicium Period',
        'settings_title' => 'Judicium Period Settings',
        'search_placeholder' => 'Search Judicium Periods',
        'empty_table' => 'No judicium periods configured yet.',
        'empty_study_programs' => 'No study programs are currently assigned to this judicium period.',
        'participant_lock_notice' => 'This judicium period already has registered participants or graduates. Only Graduation Predicate, Registration Dates, and Study Programs without registered students can be modified.',
        'locked_program_tooltip' => 'This study program already has registered participants in this period and cannot be unchecked.',
        'selected_programs_counter' => ':selected / :total Study Programs selected',

        'statuses' => [
            'published' => 'Published',
            'draft' => 'Draft',
        ],

        'filters' => [
            'academic_period' => 'Academic Period',
            'unit' => 'Unit',
        ],

        'columns' => [
            'name' => 'Judicium Period',
            'registration_dates' => 'Registration Dates',
            'study_programs' => 'Study Program Distribution',
            'auto_graduation_predicate' => 'Auto Graduation Predicate',
            'status' => 'Period Status',
            'actions' => 'Actions',
        ],

        'fields' => [
            'academic_period' => 'Academic Period',
            'name' => 'Judicium Period Name',
            'status' => 'Period Status',
            'registration_start_date' => 'Registration Start Date',
            'registration_end_date' => 'Registration End Date',
            'auto_graduation_predicate' => 'Auto Graduation Predicate',
        ],

        'placeholders' => [
            'select_period' => '-- Select Academic Period --',
        ],

        'helpers' => [
            'name_example' => 'Example: 2023/2024 Odd - Wave I',
        ],

        'sections' => [
            'select_study_programs' => 'Select Study Programs*',
            'select_study_programs_desc' => 'Settings will only be applied to the selected study programs',
            'study_programs_distribution' => 'Study Program Distribution',
        ],

        'actions' => [
            'add' => 'Add Judicium Period',
            'see_all' => 'View All',
            'edit_study_programs' => 'Edit Study Programs',
        ],

        'modals' => [
            'study_programs_heading' => 'Study Program Distribution - :name',
            'delete_heading' => 'Delete Judicium Period',
            'delete_description' => 'Are you sure you want to delete this judicium period?',
        ],

        'validation' => [
            'academic_period_required' => 'Academic Period is required.',
            'name_required' => 'Judicium Period Name is required.',
            'start_date_required' => 'Registration Start Date is required.',
            'end_date_required' => 'Registration End Date is required.',
            'end_date_after_or_equal' => 'Registration End Date must be on or after the Registration Start Date.',
            'study_programs_required' => 'Select at least 1 study program for this judicium period.',
            'cannot_delete_with_participants' => 'This judicium period cannot be deleted because it already has registered participants.',
        ],

        'notifications' => [
            'created' => 'Judicium period created successfully.',
            'updated' => 'Judicium period updated successfully.',
            'deleted' => 'Judicium period deleted successfully.',
        ],
    ],
];
