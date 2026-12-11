<?php

return [
    'panels' => [
        'admin' => 'SIAKAD Core — Admin',
        'lecturer' => 'SIAKAD Core — Lecturer Portal',
        'student' => 'SIAKAD Core — Student Portal',
        'admission' => 'SIAKAD Core — Admission Portal',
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
