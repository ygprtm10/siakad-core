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
        'delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'close' => 'Close',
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

    'periods' => [
        'nav_label' => 'Short Semester Periods',
        'label' => 'Short Semester Period',
        'plural_label' => 'Short Semester Periods',
        'list_title' => 'Short Semester Periods',
        'list_subheading' => 'List of Short Semester Periods',
        'detail_title' => 'Short Semester Period Data',
        'detail_subheading' => 'Short Semester Period Details',
        'search_placeholder' => 'Search Short Semester Period',
        'empty_table' => 'No short semester periods found.',

        'actions' => [
            'add_period' => 'Add Period',
            'set_active' => 'Set Active',
        ],

        'sections' => [
            'detail_period' => 'Period Details',
            'detail_rules' => 'Rule Details',
        ],

        'fields' => [
            'code' => 'Period Code',
            'academic_year' => 'Academic Year',
            'name' => 'Period Name',
            'short_name' => 'Short Name',
            'is_active' => 'Active',
            'offering_start_date' => 'Offering Start Date',
            'offering_end_date' => 'Offering End Date',
            'lecture_start_date' => 'Lecture Start Date',
            'lecture_end_date' => 'Lecture End Date',
            'min_applicants' => 'Minimum Applicants',
            'show_fee_estimation' => 'Show Fee Estimation to Students',
        ],

        'placeholders' => [
            'code' => 'Auto-derived from Academic Year',
        ],

        'columns' => [
            'code' => 'Period Code',
            'name' => 'Period Name',
            'offering_dates' => 'Offering Dates',
            'lecture_dates' => 'Lecture Dates',
            'min_applicants' => 'Min. Applicants',
            'is_active' => 'Active?',
        ],

        'modals' => [
            'activate' => [
                'heading' => 'Confirm Period Activation',
                'description' => 'Activating this period will deactivate all other periods, because only one period can be active at a time.',
            ],
            'delete' => [
                'heading' => 'Delete Short Semester Period',
                'description' => 'Are you sure you want to delete this short semester period? This action cannot be undone.',
            ],
        ],

        'notifications' => [
            'created' => 'Short semester period created successfully.',
            'updated' => 'Short semester period updated successfully.',
            'deleted' => 'Short semester period deleted successfully.',
            'activated' => 'Short semester period activated successfully.',
        ],

        'validation' => [
            'invalid_academic_year' => 'Invalid academic year for deriving period code.',
            'duplicate_code' => 'A short semester period with code :code already exists.',
            'cannot_delete_with_courses' => 'This period cannot be deleted because it already has short semester courses.',
        ],
    ],

    'courses' => [
        'nav_label' => 'Open Courses and Classes',
        'label' => 'Short Semester Course',
        'plural_label' => 'Open Courses and Classes',
        'list_title' => 'Short Semester Course and Class Offerings',
        'detail_title' => 'Short Semester Course Details',
        'add_registrants_title' => 'Add Registrants',
        'search_placeholder' => 'Search Course',
        'empty_table' => 'No data',
        'staged_empty' => 'No registrants have been staged yet.',
        'course_meta' => ':sks Credits · Curriculum :year',

        'statuses' => [
            'waiting' => 'Waiting',
            'quota_met' => 'Quota Met',
            'class_opened' => 'Class Opened',
            'closed' => 'Closed',
        ],

        'registration_statuses' => [
            'interested' => 'Interested',
            'registered' => 'Registered',
            'participant' => 'Participant',
        ],

        'kinds' => [
            'mandatory' => 'Mandatory',
            'elective' => 'Elective',
        ],

        'actions' => [
            'add_registrants' => 'Add Short Semester Registrants',
            'add_registrants_short' => 'Add Registrants',
            'stage_registrant' => 'Add Registrant',
            'save_registrants' => 'Save Registrants',
            'import' => 'Import',
            'import_logs' => 'Import Logs',
            'download_template' => 'download',
        ],

        'filters' => [
            'period' => 'Short Semester Period',
            'unit' => 'Unit/Study Program',
            'curriculum' => 'Curriculum',
            'all_curricula' => '-- All Curricula --',
            'status' => 'Status',
            'choose_status' => '-- Choose Status --',
        ],

        'columns' => [
            'course' => 'Course',
            'study_program' => 'Host Study Program',
            'course_kind' => 'Course Type',
            'min_applicants' => 'Min. Applicants',
            'interested' => 'Interested',
            'registered' => 'Registered',
            'participants' => 'Participants',
            'classes_count' => 'Classes',
            'status' => 'Status',
        ],

        'tooltips' => [
            'interested' => 'Number of students expressing interest in this short semester course.',
            'registered' => 'Number of students formally registered for this short semester course.',
            'participants' => 'Number of students enrolled as active participants in short semester classes.',
        ],

        'fields' => [
            'curriculum' => 'Curriculum',
            'course' => 'Course',
            'student' => 'Student',
        ],

        'placeholders' => [
            'choose_course' => '-- Select Course --',
            'search_student' => 'Search NIM / Student Name',
        ],

        'sections' => [
            'add_registrant' => 'Add Registrant',
            'staged_registrants' => 'Added Registrants (:count)',
            'summary' => 'Short Semester Course Summary',
        ],

        'tabs' => [
            'registrations' => 'Registrants & Participants',
            'classes' => 'Short Semester Classes',
        ],

        'registrants_table' => [
            'no' => 'No.',
            'nim' => 'NIM',
            'full_name' => 'Student Name',
            'cohort' => 'Cohort',
            'semester' => 'Sem.',
            'study_program' => 'Study Program',
            'lecture_system' => 'Lecture System',
            'empty' => 'No registrants or participants found for this course.',
        ],

        'classes_table' => [
            'class_name' => 'Class Name',
            'study_program' => 'Study Program',
            'lecture_system' => 'Lecture System',
            'capacity' => 'Enrolled / Capacity',
            'lecturers' => 'Lecturers',
            'empty' => 'No short semester classes have been opened for this course yet.',
        ],

        'modals' => [
            'import' => [
                'heading' => 'Import Short Semester Course Proposals & Registrants',
                'file_label' => 'File Upload',
                'file_helper' => 'Supported file formats: .xlsx or .xls (max 5 MB).',
                'info_title' => 'Import Template Guide',
                'info_body' => 'Use the download button below to get the 3-sheet Excel template (Format Isian, Referensi Mata Kuliah, Daftar Periode Akademik). Fill rows on Format Isian starting at row 2.',
            ],
            'import_logs' => [
                'heading' => 'Short Semester Import Logs',
            ],
            'delete_offering' => [
                'heading' => 'Delete Short Semester Course',
                'description' => 'Are you sure you want to delete this short semester course offering and all its registrants?',
            ],
            'delete_registration' => [
                'heading' => 'Remove Short Semester Registrant',
                'description' => 'Are you sure you want to remove this student from the short semester course registrants?',
            ],
        ],

        'import_log' => [
            'columns' => [
                'started_at' => 'Request Started At',
                'total' => 'Total',
                'success' => 'Succeeded',
                'failed' => 'Failed',
                'notes' => 'Notes',
                'duration' => 'Duration',
            ],
            'empty' => 'No data',
            'seconds_unit' => 'sec',
            'notes_empty_file' => 'No data rows were processed from the Excel workbook.',
            'notes_summary' => 'Import finished: :success succeeded, :failed failed.',
        ],

        'import_errors' => [
            'missing_required' => 'Row :row: ID PERIODE, KODE MK, and NIM are required.',
            'period_not_found' => 'Row :row: Short Semester Period ":code" was not found.',
            'course_not_found' => 'Row :row: Course with code ":code" was not found.',
            'student_not_found' => 'Row :row: Student with NIM ":nim" was not found.',
        ],

        'notifications' => [
            'registrants_saved' => 'Registrants saved (:added added, :skipped already registered).',
            'offering_deleted' => 'Short semester course offering deleted successfully.',
            'registration_deleted' => 'Registrant removed from short semester course.',
            'import_result' => 'Import finished: :success succeeded, :failed failed.',
        ],

        'validation' => [
            'students_required' => 'Add at least one student before saving.',
            'period_required' => 'No short semester period is available. Please create a period first.',
            'course_required' => 'Please select a valid course.',
            'select_student_first' => 'Please select a student before clicking Add.',
            'duplicate_staged_student' => 'This student is already in the staged registrants list.',
            'student_not_found' => 'Student record was not found.',
        ],
    ],
];
