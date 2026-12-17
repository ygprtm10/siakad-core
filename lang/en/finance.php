<?php

return [
    'navigation' => [
        'reference' => 'Reference',
        'settings' => 'Settings',
    ],

    'transaction_references' => [
        'cluster_label' => 'Transactions',
        'actions' => [
            'create' => 'Add',
            'delete' => 'Delete',
        ],
        'user_types' => [
            'student' => 'Student',
            'applicant' => 'Applicant',
        ],
        'neofeeder_fee_types' => [
            'entry_fee' => 'Entry Fee',
            'semester_fee' => 'Semester Fee',
            'not_reported' => 'Not Reported',
        ],
        'auto_events' => [
            'registration' => 'Registration',
            'selection' => 'Selection',
            'reregistration' => 'Re-registration',
            'leave_request' => 'Leave Request',
            'graduation' => 'Graduation',
        ],
        'transaction_types' => [
            'label' => 'Transaction Type',
            'plural_label' => 'Transaction Types',
            'navigation_label' => 'Transaction Types',
            'fields' => [
                'code' => 'Code',
                'name' => 'Name',
                'number_format' => 'Transaction Code Format',
            ],
            'callout_heading' => 'Transaction Numbering Format',
            'callout_sequence_label' => 'Sequence : {{urutan}}',
            'callout_period_label' => 'Period : {{periode}}',
        ],
        'transaction_groups' => [
            'label' => 'Transaction Group',
            'plural_label' => 'Transaction Groups',
            'navigation_label' => 'Groups',
            'filters' => [
                'transaction_type' => 'Transaction Type',
                'all_types' => 'All Transaction Types',
            ],
            'fields' => [
                'transaction_type' => 'Transaction Type',
                'code' => 'Code',
                'name' => 'Name',
                'user_type' => 'User Type',
            ],
        ],
        'frequencies' => [
            'label' => 'Frequency',
            'plural_label' => 'Frequencies',
            'navigation_label' => 'Frequencies',
            'fields' => [
                'code' => 'Code',
                'name' => 'Name',
                'days_count' => 'Days Count',
            ],
        ],
        'transaction_accounts' => [
            'label' => 'Transaction Account',
            'plural_label' => 'Transaction Accounts',
            'navigation_label' => 'Transaction Accounts',
            'filters' => [
                'group' => 'Group',
                'all_groups' => 'All Groups',
                'frequency' => 'Frequency',
                'all_frequencies' => 'All Frequencies',
            ],
            'fields' => [
                'code' => 'Code',
                'name' => 'Fee Item Name',
                'group' => 'Group',
                'neofeeder_fee_type' => 'Neo Feeder Fee Type',
                'frequency' => 'Frequency',
                'auto_event' => 'Event',
                'applies_to_student' => 'Student',
                'applies_to_applicant' => 'Applicant',
                'generate_lecture' => 'Generate Lecture?',
                'use_edufin' => 'EduFin?',
            ],
            'actions' => [
                'assign_neofeeder_fee_type' => 'Select Fee Type',
                'assign_neofeeder_fee_type_modal_heading' => 'Assign Neo Feeder Fee Type',
                'assign_neofeeder_fee_type_submit' => 'Save',
            ],
            'notifications' => [
                'select_records_first' => 'Please select the records you want to update first.',
                'neofeeder_fee_type_updated' => 'Neo Feeder fee type updated for :count transaction account(s).',
            ],
            'callout_heading' => 'Important Information!',
            'callout_description' => 'Neo Feeder Fee Type mapping is used for PDDikti Neo Feeder reporting: Entry Fee is reported under Student Education History (Histori Pendidikan / Riwayat Pendidikan), while Semester Fee is reported under Student Semester Activity (Aktivitas Kuliah Mahasiswa). Choose Not Reported if the billing item is excluded from Neo Feeder reporting.',
        ],
    ],

    'financing_codes' => [
        '1' => '1 — Self-Funded (Mandiri)',
        '2' => '2 — Partial Scholarship',
        '3' => '3 — Full Scholarship / KIP-K',
    ],

    'fee_types' => [
        'label' => 'Fee Type',
        'plural_label' => 'Fee Types',
        'navigation_label' => 'Fee Types',
        'sections' => [
            'general' => 'Fee Component Details',
        ],
        'fields' => [
            'code' => 'Fee Code',
            'name' => 'Fee Name',
            'blocking_stage' => 'Academic Blocking Stage',
            'is_active' => 'Active',
        ],
    ],

    'fee_schedules' => [
        'label' => 'Tariff Schedule',
        'plural_label' => 'Tariff Schedules',
        'navigation_label' => 'Tariff Schedules',
        'all_periods' => 'All Periods (Cohort Default)',
        'sections' => [
            'tariff' => 'Tariff Configuration',
        ],
        'fields' => [
            'fee_type' => 'Fee Type',
            'study_program' => 'Study Program',
            'cohort_year' => 'Cohort Year',
            'academic_period' => 'Academic Period (Optional)',
            'academic_period_helper' => 'Leave empty to apply this tariff to all academic periods for the selected cohort.',
            'amount' => 'Tariff Amount',
            'is_active' => 'Active',
            'notes' => 'Notes',
        ],
    ],

    'scholarships' => [
        'label' => 'Scholarship Scheme',
        'plural_label' => 'Scholarship Schemes',
        'navigation_label' => 'Scholarships',
        'sections' => [
            'general' => 'Scholarship & Neo Feeder Mapping',
        ],
        'fields' => [
            'code' => 'Scholarship Code',
            'name' => 'Scholarship Name',
            'discount_type' => 'Discount Type',
            'discount_value' => 'Discount Value',
            'feeder_financing_code' => 'Neo Feeder Financing (id_pembiayaan)',
            'feeder_financing_code_helper' => 'Mapped to PDDikti Neo Feeder id_pembiayaan: 1 = Self-Funded, 2 = Partial Scholarship, 3 = Full Scholarship / KIP-K.',
            'is_active' => 'Active',
        ],
    ],

    'student_scholarships' => [
        'label' => 'Student Scholarship',
        'plural_label' => 'Student Scholarships',
        'navigation_label' => 'Student Scholarships',
        'ongoing' => 'Ongoing (No End Period)',
        'sections' => [
            'assignment' => 'Scholarship Recipient Assignment',
        ],
        'fields' => [
            'nim' => 'Student Number (NIM)',
            'student' => 'Student',
            'scholarship' => 'Scholarship Scheme',
            'start_period' => 'Start Academic Period',
            'end_period' => 'End Academic Period (Optional)',
            'end_period_helper' => 'Leave empty if the scholarship remains active until graduation.',
            'is_active' => 'Active',
            'notes' => 'Notes',
        ],
    ],

    'invoices' => [
        'label' => 'Invoice',
        'plural_label' => 'Student & Admission Invoices',
        'navigation_label' => 'Invoices',
        'full_invoice' => 'Full',
        'installment_badge' => 'Installment :number',
        'auto_waived_reason' => 'Automatically waived via 100% scholarship (:scholarship).',
        'sections' => [
            'details' => 'Invoice Summary',
        ],
        'relations' => [
            'installments' => 'Installments (Termin)',
            'payments' => 'Payment Transactions',
        ],
        'fields' => [
            'invoice_number' => 'Invoice Number',
            'nim' => 'NIM',
            'payer' => 'Student / Applicant',
            'academic_period' => 'Academic Period',
            'fee_type' => 'Fee Type',
            'installment' => 'Installment',
            'installment_plan' => 'Installment Schedule (Termin)',
            'installment_amount' => 'Installment Amount',
            'blocking_stage' => 'Blocking Stage',
            'gross_amount' => 'Gross Amount',
            'discount_amount' => 'Discount',
            'net_amount' => 'Net Amount',
            'admin_fee' => 'Admin Fee',
            'total_payable' => 'Total Payable',
            'due_date' => 'Due Date',
            'status' => 'Status',
            'paid_at' => 'Paid At',
            'waived_reason' => 'Waiver Reason',
        ],
    ],

    'payments' => [
        'label' => 'Payment',
        'plural_label' => 'Payments & Manual Verifications',
        'navigation_label' => 'Payments',
        'fields' => [
            'payment_method' => 'Method',
            'midtrans_order_id' => 'Midtrans Order ID',
            'amount_paid' => 'Amount Paid',
            'admin_fee_paid' => 'Admin Fee',
            'proof_file' => 'Transfer Proof',
            'status' => 'Status',
            'verified_by' => 'Verified By',
            'verified_at' => 'Verified At',
            'notes' => 'Verification Notes',
        ],
    ],

    'actions' => [
        'generate_bulk_invoices' => 'Generate Bulk Invoices',
        'split_installments' => 'Split into Installments',
        'waive_invoice' => 'Waive Invoice',
        'pay_now' => 'Pay Now',
        'upload_manual_proof' => 'Upload Transfer Proof',
        'approve_manual_payment' => 'Approve Transfer',
        'reject_manual_payment' => 'Reject Transfer',
    ],

    'blocking' => [
        'eligible' => 'Eligible',
        'blocked' => 'Blocked (Unpaid Invoice)',
        'blocked_reason' => 'Blocked due to :count unpaid invoice(s) totaling IDR :amount.',
    ],

    'dashboard' => [
        'unpaid_invoices' => 'Unpaid Invoices',
        'collected_revenue' => 'Collected Revenue',
        'pending_manual_verifications' => 'Pending Manual Proofs',
    ],

    'blocking_monitor' => [
        'navigation_label' => 'Academic Blocking Monitor',
        'title' => 'Student Academic Blocking Monitor',
        'graduation_eligibility' => 'Graduation Clearance',
        'filter_blocked_only' => 'Has Unpaid Blocking Invoices',
    ],

    'invoice_statuses' => [
        'unpaid' => 'Unpaid',
        'paid' => 'Paid',
        'waived' => 'Waived',
        'split' => 'Split (Termin)',
    ],

    'student_portal' => [
        'billing' => [
            'navigation_label' => 'Billing & Payments',
            'title' => 'My Billing History & Payments',
            'empty_invoices' => 'No invoices match the selected filter.',
            'manual_transfer_hint' => 'Upload a clear receipt of your bank transfer for Finance Admin verification.',
            'manual_transfer_accounts' => 'Transfer to one of the official campus bank accounts: :accounts',
        ],
        'widget' => [
            'clearance_status' => 'Financial Clearance',
            'no_student_profile' => 'Student profile not linked',
            'active_period' => 'Active Period',
            'outstanding_balance' => 'Outstanding Balance',
            'unpaid_invoices_count' => ':count unpaid invoice(s)',
            'krs_eligibility' => 'Study Plan (KRS) Clearance',
            'exam_card_eligibility' => 'Exam Card Clearance',
        ],
    ],

    'notifications' => [
        'bulk_generation_complete' => 'Bulk invoice generation completed',
        'bulk_generation_summary' => 'Created: :created (Auto-waived: :waived), Skipped existing: :skipped_existing, Missing tariff: :skipped_no_tariff.',
        'invoice_split_success' => 'Invoice successfully split into :count installments.',
        'invoice_waived' => 'Invoice has been waived.',
        'snap_token_created' => 'Midtrans Snap payment token generated',
        'snap_token_body' => 'Order ID: :order_id | Snap Token: :token',
        'manual_proof_uploaded' => 'Manual transfer proof uploaded and awaiting Finance verification.',
        'payment_approved' => 'Manual transfer approved and invoice marked as paid.',
        'payment_rejected' => 'Manual transfer rejected.',
    ],

    'errors' => [
        'invoice_not_unpaid' => 'This action is only allowed for unpaid invoices.',
        'invoice_zero_amount' => 'Invoices with zero net payable amount do not require payment.',
        'invoice_cannot_be_waived' => 'This invoice cannot be waived because it is already settled or split.',
        'midtrans_not_configured' => 'Midtrans Server Key is not configured in Integration Settings.',
        'invalid_midtrans_signature' => 'Invalid Midtrans webhook signature.',
        'payment_not_found' => 'No matching payment record was found for the provided Midtrans order ID.',
        'manual_transfer_disabled' => 'Manual bank transfer verification is currently disabled.',
        'not_manual_payment' => 'Selected payment record is not a manual bank transfer.',
        'payment_already_processed' => 'This payment has already been verified or rejected.',
        'split_minimum_installments' => 'Splitting an invoice requires at least 2 installments.',
        'split_requires_unpaid' => 'Only unpaid invoices can be split into installments.',
        'split_already_installment' => 'Installment invoices or previously split invoices cannot be split again.',
        'split_positive_amount' => 'Each installment amount must be greater than zero.',
        'split_due_date_required' => 'Each installment must specify a valid due date.',
        'split_sum_mismatch' => 'Installment total (:actual) must equal the parent invoice net amount (:expected).',
        'invalid_blocking_stage' => 'Invalid academic blocking stage specified.',
    ],
];
