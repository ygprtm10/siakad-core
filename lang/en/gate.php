<?php

return [
    'panels' => [
        'gate' => 'SIAKAD Core — Application Gate',
        'admin' => 'SIAKAD Core — Admin',
        'lecturer' => 'SIAKAD Core — Lecturer Portal',
        'student' => 'SIAKAD Core — Student Portal',
        'admission' => 'SIAKAD Core — Admission Portal',
    ],

    'auth' => [
        'title' => 'Sign in to SIAKAD Core',
        'heading' => 'Single Sign-On (SSO)',
        'subheading' => 'Use your email or username / Student ID / Lecturer ID to access your modules.',
        'fields' => [
            'login' => 'Email or Username / Student ID',
            'login_placeholder' => 'email@campus.ac.id or Student / Lecturer ID',
        ],
    ],

    'launcher' => [
        'title' => 'Module Launcher',
        'heading' => 'Welcome, :name',
        'subheading' => 'Select a module to open based on your assigned roles and unit scopes.',
        'switch_module' => 'Switch Module',
        'open_module' => 'Open Module',
        'active_period' => 'Active Period: :period',
        'roles_label' => 'Assigned Roles',
        'unit_scopes_label' => 'Unit Scopes',
        'all_units' => 'All Study Programs (Full Access)',
        'no_unit_scope' => 'Personal Scope',
        'available_modules_heading' => 'Available Modules',
        'available_modules_description' => 'Choose any module below to enter directly without signing in again.',
        'empty_heading' => 'No Modules Available',
        'empty_description' => 'Your account does not currently have an active role linked to any module. Please contact your campus administrator.',
        'modules' => [
            'gate_admin' => [
                'title' => 'Administration & Settings (Gate)',
                'description' => 'Manage users, roles, unit scopes, activity logs, and campus system settings.',
                'badge' => 'Admin',
            ],
            'academic_admin' => [
                'title' => 'Academic Management',
                'description' => 'Manage curriculums, courses, classes, study plans, grades, final projects, and graduation.',
                'badge' => 'Academic',
            ],
            'admission_admin' => [
                'title' => 'Admission Management (PMB)',
                'description' => 'Manage admission waves, tracks, applicant verification, student numbers, and enrollment.',
                'badge' => 'Admission',
            ],
            'finance_admin' => [
                'title' => 'Finance & Billing',
                'description' => 'Manage fee schedules, mass invoicing, scholarships, installments, and payment verification.',
                'badge' => 'Finance',
            ],
            'feeder' => [
                'title' => 'Profeeder & Neo Feeder',
                'description' => 'Run PDDikti Pre-Flight Checks, pull national references, and push data to Neo Feeder.',
                'badge' => 'PDDikti',
            ],
            'lecturer' => [
                'title' => 'Lecturer Portal',
                'description' => 'Teaching schedules, attendance & BAP, class grading, academic advising, and thesis supervision.',
                'badge' => 'Lecturer',
            ],
            'student' => [
                'title' => 'Student Portal',
                'description' => 'Study plan (KRS), schedule & attendance, EDOM, grade reports, transcripts, billing, and thesis.',
                'badge' => 'Student',
            ],
            'admission' => [
                'title' => 'Applicant Portal (PMB)',
                'description' => 'Complete application biodata, upload documents, pay admission fees, and track admission status.',
                'badge' => 'Applicant',
            ],
        ],
    ],

    'navigation' => [
        'gate' => 'Administration & Access',
        'settings' => 'System Settings',
        'reference' => 'Master References',
        'admission' => 'Admission (PMB)',
        'finance' => 'Finance',
        'academic' => 'Academic',
        'feeder' => 'Profeeder / Neo Feeder',
    ],

    'roles' => [
        'super_admin' => 'Super Admin',
        'academic_admin' => 'Academic Admin',
        'admission_admin' => 'Admission Admin',
        'finance_admin' => 'Finance Admin',
        'lecturer' => 'Lecturer',
        'student' => 'Student',
        'applicant' => 'Admission Applicant',
    ],

    'locales' => [
        'id' => 'Bahasa Indonesia',
        'en' => 'English',
    ],

    'users' => [
        'label' => 'User',
        'plural_label' => 'User Management',
        'navigation_label' => 'Users',
        'sections' => [
            'account' => 'Account Information',
            'access' => 'Roles & Unit Scopes',
        ],
        'fields' => [
            'name' => 'Full Name',
            'username' => 'Username (Student / Lecturer / Staff ID)',
            'email' => 'Email',
            'password' => 'Password',
            'locale' => 'Interface Language',
            'is_active' => 'Active Account',
            'roles' => 'Roles',
            'study_programs' => 'Study Program Scopes',
            'study_programs_helper' => 'Restrict operator access to selected study programs. Super Admin automatically has full access.',
            'last_login_at' => 'Last Login',
            'created_at' => 'Created At',
        ],
        'filters' => [
            'role' => 'Filter by Role',
            'is_active' => 'Active Status',
            'study_program' => 'Study Program',
        ],
        'actions' => [
            'impersonate' => 'Impersonate',
        ],
    ],

    'activity_logs' => [
        'label' => 'Activity Log',
        'plural_label' => 'Activity Logs',
        'navigation_label' => 'Activity Logs',
        'sections' => [
            'summary' => 'Activity Summary',
            'changes' => 'Attribute Changes',
            'properties' => 'Additional Properties',
        ],
        'fields' => [
            'log_name' => 'Category',
            'event' => 'Event',
            'description' => 'Description',
            'causer' => 'Actor',
            'subject_type' => 'Subject Type',
            'subject_id' => 'Subject ID',
            'attribute_changes' => 'Attribute Changes',
            'properties' => 'Properties',
            'created_at' => 'Timestamp',
            'from_date' => 'From Date',
            'until_date' => 'Until Date',
        ],
        'filters' => [
            'causer' => 'User (Actor)',
            'subject_type' => 'Subject Type',
            'event' => 'Event Type',
            'date_range' => 'Date Range',
        ],
        'events' => [
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'impersonate_enter' => 'Impersonate Started',
            'impersonate_leave' => 'Impersonate Ended',
        ],
        'system' => 'System',
    ],

    'settings' => [
        'saved_notification' => 'Settings have been saved.',

        'campus' => [
            'title' => 'Campus Profile',
            'navigation_label' => 'Campus Profile',
            'sections' => [
                'identity' => 'Institution Identity',
                'contact' => 'Contact & Address',
                'letterhead' => 'Letterhead & Signatory',
                'pmb_storefront' => 'Public PMB Storefront & Support',
            ],
            'fields' => [
                'institution_name' => 'Institution Name',
                'institution_code' => 'Institution Code (PDDikti)',
                'foundation_name' => 'Foundation Name',
                'address' => 'Campus Address',
                'phone' => 'Phone Number',
                'email' => 'Official Email',
                'website' => 'Website',
                'logo_path' => 'Campus Logo Path',
                'letterhead_title' => 'Letterhead Title',
                'letterhead_subtitle' => 'Letterhead Subtitle',
                'signatory_name' => 'Signatory Name',
                'signatory_title' => 'Signatory Title',
                'signatory_id_number' => 'Signatory National / Staff ID',
                'default_locale' => 'Default Application Locale',
                'pmb_hero_headline' => 'PMB Hero Headline',
                'pmb_hero_subheadline' => 'PMB Hero Subheadline',
                'pmb_brochure_url' => 'PMB Official Brochure URL',
                'pmb_whatsapp_number' => 'PMB WhatsApp Support Number',
                'pmb_whatsapp_number_helper' => 'Use international format without leading + (e.g. 6281200008899).',
            ],
        ],

        'finance' => [
            'title' => 'Finance Settings',
            'navigation_label' => 'Finance',
            'sections' => [
                'midtrans_fee' => 'Midtrans Admin Fee',
                'manual_transfer' => 'Manual Bank Transfer',
                'blocking_rules' => 'Academic Auto-Blocking Rules',
            ],
            'fields' => [
                'pass_on_fee' => 'Charge Admin Fee to Student (Pass-On Fee)',
                'pass_on_fee_helper' => 'When enabled, Midtrans admin fees are added to the student payable total.',
                'admin_fee_type' => 'Admin Fee Type',
                'admin_fee_value' => 'Admin Fee Value',
                'enable_manual_transfer' => 'Enable Manual Transfer Verification',
                'manual_bank_accounts' => 'Campus Bank Accounts',
                'bank_name' => 'Bank Name',
                'account_number' => 'Account Number',
                'account_holder' => 'Account Holder',
                'block_study_plan_on_unpaid_invoice' => 'Block Study Plan on Unpaid Invoice',
                'block_exam_on_unpaid_invoice' => 'Block Exam Card on Unpaid Invoice',
                'block_graduation_on_unpaid_invoice' => 'Block Graduation on Unpaid Invoice',
            ],
            'fee_types' => [
                'fixed' => 'Fixed Amount (IDR)',
                'percentage' => 'Percentage (%)',
            ],
        ],

        'integration' => [
            'title' => 'Integration Settings',
            'navigation_label' => 'Integrations (Midtrans & Neo Feeder)',
            'sections' => [
                'midtrans' => 'Midtrans Payment Gateway',
                'feeder' => 'Neo Feeder PDDikti Web Service',
            ],
            'fields' => [
                'midtrans_environment' => 'Midtrans Environment',
                'midtrans_merchant_id' => 'Merchant ID',
                'midtrans_client_key' => 'Client Key (Encrypted)',
                'midtrans_server_key' => 'Server Key (Encrypted)',
                'feeder_sandbox_mode' => 'Neo Feeder Sandbox Mode',
                'feeder_sandbox_mode_helper' => 'Uses sandbox2.php when enabled and live2.php when disabled.',
                'feeder_base_url' => 'Neo Feeder Endpoint URL',
                'feeder_username' => 'Neo Feeder Username',
                'feeder_password' => 'Neo Feeder Password (Encrypted)',
                'feeder_auto_sync_enabled' => 'Enable Automatic Sync',
                'feeder_batch_chunk_size' => 'Sync Batch Chunk Size',
            ],
            'environments' => [
                'sandbox' => 'Sandbox (Testing)',
                'production' => 'Production (Live)',
            ],
        ],
    ],
];
