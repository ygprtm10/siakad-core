<?php

return [
    'nav_label' => 'Academic Cycle',
    'title' => 'Academic Cycle Monitoring',
    'system_user' => 'System',

    'filters' => [
        'period' => 'Academic Period',
        'unit' => 'Work Unit',
        'education_level' => 'Education Level',
        'all_levels' => '-- All Education Levels --',
    ],

    'actions' => [
        'summary' => 'Summary',
        'print_report' => 'Print Report',
        'refresh_data' => 'Refresh Data',
        'reload_data' => 'Reload data',
        'cancel' => 'Cancel',
        'continue' => 'Continue',
        'copy' => 'Copy',
        'print' => 'Print',
        'close' => 'Close',
    ],

    'empty' => [
        'title' => 'Monitoring data for :period is not available yet',
        'description' => 'Academic cycle checkpoints for this period have never been computed. Run Refresh Data to compute metrics from all sources.',
        'no_prodi_in_scope' => 'No study programs found in the selected filter scope.',
    ],

    'snapshot_meta' => [
        'updated_at' => 'Last updated :time by :user (:duration)',
        'scope_summary' => ':unit · :level · :count study programs',
    ],

    'refresh_steps' => [
        1 => 'KRS Preparation Monitoring',
        2 => 'OBE Curriculum Monitoring',
        3 => 'Lecture Monitoring: classes and grades',
        4 => 'Lecture Monitoring: sessions and attendance',
        5 => 'Lecture Monitoring: Edlink',
        6 => 'Academic cycle checkpoints',
        7 => 'PDDikti reporting recap',
        8 => 'Save data',
    ],

    'refresh_confirm_modal' => [
        'heading' => 'Confirm Data Refresh',
        'description' => 'Refreshing Academic Cycle data may take a few seconds. Continue?',
    ],

    'refresh_modal' => [
        'heading' => 'Refresh Academic Cycle Data',
        'description' => 'Period :period · Triggered by :initiator · Elapsed :elapsed',
        'progress_label' => 'Computation progress',
        'step_pending' => 'Pending',
        'step_running' => 'Processing...',
        'step_done' => 'Done',
    ],

    'pddikti' => [
        'strip_heading' => 'PDDikti Reporting Status (:period)',
        'strip_message' => 'Period :prev_period was closed by PDDikti on :date. Reported :pct% (:reported of :total AKM), :behind study programs below 100%. Corrections require an official submission.',
        'view_by_prodi' => 'View by study program',
        'modal_heading' => 'PDDikti Reporting Recap by Study Program (:period)',
        'reported_col' => 'Reported',
        'total_col' => 'Total AKM',
        'pct_col' => 'Percentage',
        'status_complete' => '100% Reported',
        'status_incomplete' => 'Below 100%',
    ],

    'tabs' => [
        'agenda' => 'Agenda',
    ],

    'stages' => [
        'kurikulum' => 'Curriculum',
        'persiapan_krs' => 'KRS Preparation',
        'perkuliahan' => 'Lectures',
        'penilaian' => 'Grading',
    ],

    'stage_states' => [
        'upcoming' => 'Upcoming',
        'running' => 'In Progress',
        'finished' => 'Finished',
    ],

    'stepper' => [
        'agenda_overdue' => ':count overdue deadlines',
        'agenda_ok' => ':upcoming deadlines in next 14 days',
        'agenda_all_clear' => 'All deadlines on track',
        'ok' => 'On Track',
        'running_until' => 'In progress until :date',
        'finished_at' => 'Finished :date',
        'not_scheduled' => 'Not scheduled yet',
        'starts_at' => 'Starts :date',
        'prodi_not_achieved' => ':count study programs not achieved',
        'prodi_needs_attention' => ':count study programs need attention',
        'early_findings' => ':count early findings',
        'prodi_all_passed' => ':passed of :total study programs passed',
        'no_data' => 'No data yet',
    ],

    'stage_tabs' => [
        'filters' => [
            'all' => 'All',
            'problem' => 'Issues',
            'passed' => 'Passed',
        ],
        'mandatory_tag' => 'mandatory',
        'common_issues_heading' => 'Issues across multiple study programs',
        'deadline_prefix' => 'Deadline:',
        'lecture_ends_pill' => ':date Lectures end',
        'more_deadlines' => '+:count more deadlines',
        'lecture_deadlines_modal_heading' => 'Semester Lecture Deadlines',
        'lecture_deadlines_modal_description' => 'All lecture schedule deadlines for period :period.',
        'stage3_incomplete_pill' => 'Stage 3 incomplete',
        'faculty_prodi_count' => ':count study programs',
        'faculty_all_passed' => 'on target',
        'faculty_needs_attention' => ':count need attention',
        'faculty_not_achieved' => ':count not achieved',
        'faculty_early_findings' => ':count early findings',
        'no_matching_rows' => 'No study programs in this filter',
        'buttons' => [
            'open_curriculum_obe' => 'Open OBE Curriculum Monitoring',
            'open_krs_prep' => 'Open KRS Preparation Monitoring',
            'open_lecture_tab' => 'Open Lecture Monitoring, Lectures tab',
            'open_grading_tab' => 'Open Lecture Monitoring, Grading tab',
        ],
        'columns' => [
            'kurikulum' => [
                'active_curriculum' => 'Active curriculum',
                'validated_curriculum' => 'Validated curriculum',
                'obe_design_score' => 'OBE design score',
                'obe_assessment_score' => 'OBE assessment score',
                'obe_stage' => 'OBE stage',
            ],
            'persiapan_krs' => [
                'schedule_perm_classes' => 'Schedule, permissions & classes',
                'students_advisors' => 'Students & academic advisors',
                'akm_bills' => 'AKM & billing',
            ],
            'perkuliahan' => [
                'prodi_sublabel' => 'deadline if different',
                'schedule_lecturers_sessions' => 'Schedule, lecturers & sessions',
                'attendance' => 'Attendance',
                'exams_cards' => 'Exams & exam cards',
                'not_achieved_sublabel' => ':count not achieved',
            ],
            'penilaian' => [
                'grades_and_lock' => 'Grades entered & classes locked',
                'clean_data_before_khs' => 'Clean data before KHS',
                'schedule_khs_perm' => 'Schedule, KHS & permissions',
                'grade_quality' => 'Grade quality',
            ],
        ],
        'issues' => [
            'krs_dates_missing' => ':items dates not filled — :count of :total study programs',
            'krs_not_open' => 'KRS not opened yet — :count of :total study programs',
            'krs_advisor_incomplete' => 'Students with academic advisors below 100% — :count of :total study programs',
            'edlink_sync_low' => 'Edlink sync score :avg% — :count of :total study programs',
            'attendance_on_time_low' => 'On-time attendance below target — :count of :total study programs',
            'classes_without_exam' => 'Classes missing midterm & final exam schedules — :count of :total study programs',
            'grading_dates_missing' => ':items dates not filled — :count of :total study programs',
            'grading_perms_undated' => ':items without dates — :count of :total study programs',
            'classes_unlocked' => 'Classes not 100% locked — :count of :total study programs',
        ],
    ],

    'timeline' => [
        'heading' => 'Semester plan :period',
        'today_label' => 'Today :date',
        'today_pill' => 'Today',
        'legend' => [
            'met' => 'Deadline met',
            'overdue' => 'Overdue, incomplete',
            'upcoming' => 'Upcoming',
            'pddikti' => 'Previous period PDDikti reporting deadline',
        ],
    ],

    'agenda' => [
        'overdue_heading' => 'Overdue and incomplete (:count)',
        'upcoming_heading' => 'Due within the next 14 days (:count)',
        'no_overdue' => 'No overdue incomplete deadlines.',
        'no_upcoming' => 'No at-risk deadlines in the next 14 days.',
    ],

    'deadlines' => [
        'curriculum_validation' => 'Active study program curriculum validation',
        'krs_schedule_open' => 'KRS schedule setup and opening',
        'krs_fill_and_approval' => 'Student KRS submission and advisor validation',
        'lecture_readiness' => 'Class schedule and lecturer assignment readiness',
        'pddikti_prev_close' => 'PDDikti reporting deadline for :period',
        'uts_readiness' => 'Midterm exam card and schedule readiness',
        'uas_and_sessions' => 'Lecture session execution and attendance before final exams',
        'grading_lock' => 'Final grade entry and class grade locking',
        'overdue_days' => 'overdue by :days days',
        'due_today' => 'due today',
        'remaining_days' => ':days days left',
        'card_subtitle' => ':date · :behind of :total study programs incomplete',
    ],

    'deadline_modal' => [
        'heading' => 'Academic Cycle Deadline Details',
        'issue_detail' => 'Unmet Checkpoints',
        'all_completed' => 'All study programs have met this deadline.',
    ],

    'reminders' => [
        'wa_greeting' => 'Dear Head of Study Program,',
        'wa_intro' => 'Please follow up regarding the deadline ":title" for period :period (due date: :date).',
        'wa_list_heading' => 'There are :behind of :total study programs requiring follow-up:',
        'wa_closing' => 'Please update the records in Academic SIM promptly. Thank you.',
    ],

    'summary_modal' => [
        'heading' => 'Agenda Summary',
        'subtitle' => 'Period :period · :unit',
        'kondisi_umum_heading' => 'General condition',
        'perlu_perhatian_heading' => 'Needs attention (:count of :total study programs)',
        'perlu_perhatian_fallback' => 'Needs attention',
        'saran_utama_heading' => 'Key recommendations',
        'no_attention_prodi' => 'All study programs in this scope are in good standing.',
        'kondisi_umum_template' => 'In period :period (:unit), the academic cycle is currently in the :stage stage. Out of :total monitored study programs, :attention need attention and :overdue deadlines are overdue.',
        'rec_overdue' => 'Immediately follow up on the overdue deadline ":title" affecting :behind study programs.',
        'rec_upcoming' => 'Prepare to meet the upcoming deadline ":title" before :date.',
        'rec_coordinate_kaprodi' => 'Coordinate with program heads and operators across :count study programs requiring corrective actions.',
        'rec_all_good' => 'Maintain routine monitoring so all semester checkpoints stay on schedule.',
    ],

    'summary_print' => [
        'print_button' => 'Print / Save PDF',
    ],

    'columns' => [
        'study_program' => 'Study Program',
        'status' => 'Status',
        'score' => 'Score',
        'target_row' => 'Target',
        'mandatory_footnote' => '* mandatory checkpoint: weighted twice in the stage score.',
    ],

    'values' => [
        'yes' => 'Yes',
        'no' => 'No',
        'filled' => 'filled',
        'incomplete' => 'incomplete',
        'opened' => 'opened',
        'closed' => 'closed',
        'ready' => 'ready',
        'not_ready' => 'not ready',
        'dated' => 'dated',
        'undated' => 'undated',
        'before_exam' => 'before exam',
        'normal' => 'normal',
        'abnormal' => 'skewed',
    ],

    'obe_stages' => [
        'not_started' => 'Non OBE',
        'design' => 'Design',
        'implementation' => 'Implementation',
        'complete' => 'Complete',
    ],

    'checkpoints' => [
        'a1' => [
            'active_curriculum' => 'Active curriculum',
            'validated_curriculum' => 'Validated curriculum',
            'obe_design_score' => 'OBE design score',
            'obe_assessment_score' => 'OBE assessment score',
            'obe_stage' => 'OBE stage',
        ],
        'a2' => [
            'krs_schedule_complete' => 'Complete KRS schedule',
            'krs_opened' => 'KRS opened',
            'classes_vs_prev_period' => 'Class count vs previous period',
            'students_match_krs_rules' => 'Students compliant with KRS rules',
            'students_have_advisor' => 'Students have academic advisor',
            'akm_generated' => 'AKM generated',
            'bills_ready' => 'Bills ready',
            'students_filled_krs' => 'Students filled KRS',
            'krs_approved_by_advisor' => 'KRS approved by advisor',
            'krs_validation_dated' => 'Dated KRS & validation permissions',
        ],
        'a3' => [
            'lecture_schedule_complete' => 'Complete lecture schedules',
            'classes_have_lecturer' => 'Classes have lecturers',
            'sessions_completed' => 'Completed sessions',
            'attendance_recorded' => 'Attendance recorded',
            'attendance_on_time' => 'On-time attendance entry',
            'edlink_sync' => 'Edlink sync',
            'exam_card_permission_dated' => 'Dated exam card permissions',
            'classes_have_uts_uas' => 'Classes have midterm & final exams',
            'card_open_before_first_exam' => 'Exam card opened before first exam',
            'exam_matches_period_calendar' => 'Exams align with period calendar',
        ],
        'a4' => [
            'grading_schedule_complete' => 'Complete grading schedule',
            'krs_graded' => 'KRS graded',
            'classes_locked' => 'Classes locked',
            'grades_filled_on_time' => 'Grades entered on time',
            'grades_edited_after_lock' => 'Grades edited after lock',
            'unapproved_krs_with_grade' => 'Unapproved KRS with grades',
            'locked_class_krs_without_grade' => 'KRS in locked classes without grades',
            'krs_lock_status_mismatch' => 'KRS lock status differs from class',
            'grade_distribution' => 'Grade distribution',
            'cpl_achievement' => 'CPL achievement',
            'khs_opened' => 'KHS opened',
            'inactive_leave_students_with_credits' => 'Inactive/Leave students with credits',
            'grading_questionnaire_khs_dated' => 'Dated grading, questionnaire & KHS permissions',
        ],
    ],

    'notifications' => [
        'select_period' => 'Please select an academic period first.',
        'no_snapshot_yet' => 'Monitoring data is not available yet. Run Refresh Data first.',
        'refreshed' => 'Academic cycle monitoring data refreshed successfully.',
        'summary_copied' => 'Agenda Summary copied to clipboard.',
        'reminder_copied' => 'Study program reminder copied to clipboard.',
        'monitoring_unavailable_title' => ':menu Monitoring is not available yet',
        'monitoring_unavailable_body' => 'The :menu Monitoring menu will be added soon.',
    ],

    'report' => [
        'document_title' => 'Academic Cycle Report',
        'kop_badge' => 'ACADEMIC CYCLE MONITORING',
        'back_to_monitoring' => 'Back to Monitoring',
        'print_button' => 'Print or Save PDF',
        'include_appendix_checkbox' => 'Include checkpoint detail appendices (A and B)',
        'landscape_helper' => 'Choose Save as PDF in the print dialog to distribute the report. Paper size: A4 landscape.',
        'no_faculty' => 'Other Units',
        'no_issues' => 'No checkpoint issues found in this scope.',
        'legend_meaning' => 'Status Description',

        'meta' => [
            'scope_label' => 'Scope',
            'data_state_label' => 'Data State',
            'position_date_label' => 'As-of Date',
            'printed_label' => 'Printed',
            'snapshot_state' => 'Snapshot as of :time by :user',
            'no_snapshot_state' => 'No saved snapshot yet',
        ],

        'kpis' => [
            'period' => 'Academic Period',
            'study_programs' => 'Study Programs',
            'current_stage' => 'Current Stage',
            'active_phase_sub' => 'Active calendar stage',
            'prodi_need_action' => 'Programs Needing Action',
            'of_prodi' => 'of :total study programs',
            'overdue_deadlines' => 'Overdue Unmet Deadlines',
            'unmet_sub' => 'past due date',
            'upcoming_14_days' => 'Deadlines Next 14 Days',
            'upcoming_sub' => 'requires attention',
        ],

        'exec_cards' => [
            'current_condition' => 'Current Condition',
            'main_recommendations' => 'Key Recommendations',
        ],

        'sections' => [
            's1' => '1. Executive Summary',
            's2' => '2. Status of Four Stages',
            's3' => '3. Overdue and Unmet Deadlines',
            's4' => '4. Study Program Status per Stage',
            's5' => '5. Issues Across Multiple Study Programs',
            's6' => '6. Supporting Appendices',
            'appendix_a' => 'Appendix A. Checkpoint Details per Stage',
            'a1' => 'A1. Curriculum',
            'a2' => 'A2. KRS Preparation',
            'a3' => 'A3. Lectures',
            'a4' => 'A4. Grading',
            'appendix_b' => 'Appendix B. Semester Deadlines and Reading Guide',
        ],

        'appendix_b' => [
            'cols' => [
                'deadline' => 'Deadline',
                'stage' => 'Stage',
                'date_majority' => 'Date (majority of study programs)',
                'notes' => 'Notes',
            ],
            'rows' => [
                'lecture_start' => 'Lectures start',
                'lecture_start_note' => 'Official reference: Lecture Start Date in Academic Period.',
                'uts_start' => 'Midterms start',
                'uts_start_note' => 'Midterm date is derived from the first midterm session in class schedules; official reference is Midterm Start Date in Period.',
                'uas_start' => 'Finals start',
                'uas_start_note' => 'Final exam date is derived from the first final exam session in class schedules; official reference is Final Exam Start Date in Period.',
                'lecture_end' => 'Lectures end',
                'lecture_end_note' => 'Official reference: Lecture End Date in Academic Period.',
            ],
            'bullets' => [
                'The semester cycle consists of four stages: Curriculum, KRS Preparation, Lectures, and Grading. Each stage has checkpoints representing the criteria evaluated.',
                'Passed: all mandatory checkpoints are achieved and score is 80 or above. Needs Attention: at least one mandatory checkpoint is incomplete or score is below 80. Not Achieved: mandatory checkpoints fall far short of target past their schedule.',
                'Blocked: the previous stage is not achieved so this stage cannot run properly. Not Yet Due: the stage has not started yet.',
                'Stage score is the checkpoint average: passed 100, needs attention 60, not achieved 0; mandatory checkpoints are weighted twice.',
                'Deadline dates reflect the majority of study programs; study programs with different schedules are evaluated against their own schedules.',
            ],
            'footer_prepared' => 'Prepared by :user on :datetime.',
            'footer_source' => 'Source: SIAKAD :institution, Academic Cycle Monitoring, period :period.',
        ],

        's6_intro' => 'Appendix A presents individual checkpoint values per study program across the four academic cycle stages, while Appendix B summarizes semester deadlines and status definitions.',

        's2_cols' => [
            'no' => 'No.',
            'stage' => 'Stage',
            'start' => 'Start',
            'end' => 'End',
            'stage_status' => 'Stage Status',
        ],

        's3_cols' => [
            'deadline' => 'Deadline',
            'date' => 'Date',
            'days_left' => 'Days Left',
            'related_prodi' => 'Related Programs',
            'unmet' => 'Unmet',
            'affected_prodi' => 'Affected Study Programs',
        ],

        's5_cols' => [
            'no' => 'No.',
            'stage' => 'Stage',
            'checkpoint' => 'Checkpoint',
            'mandatory' => 'Mandatory',
            'target' => 'Target',
            'not_achieved' => 'Not Achieved',
            'needs_attention' => 'Needs Attention',
        ],

        'legend' => [
            'passed' => 'All mandatory checkpoints are met and the stage score is at least 80.',
            'needs_attention' => 'At most 1 mandatory checkpoint is unmet or the score is between 55 and 79.',
            'not_achieved' => 'More than 1 mandatory checkpoint is unmet or the stage score is below 55.',
            'blocked' => 'Multiple mandatory checkpoints failed, blocking stage progression (score < 35).',
            'not_yet_due' => 'The stage has not reached its scheduled start date in the academic calendar.',
            'no_data' => 'Insufficient operational data is available to evaluate this study program.',
        ],
    ],
];
