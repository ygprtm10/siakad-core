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
        'ok' => 'On Track',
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
        'mandatory_footnote' => '* Indicates a mandatory checkpoint for passing the stage.',
    ],

    'values' => [
        'yes' => 'Yes',
        'no' => 'No',
    ],

    'obe_stages' => [
        'not_started' => 'Not Started',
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
            'grading_schedule_dated' => 'Dated grading schedule',
            'grading_opened' => 'Grading opened',
            'grade_composition_filled' => 'Grade composition filled',
            'student_grades_filled' => 'Student grades filled',
            'class_grades_locked' => 'Class grades locked',
            'grades_published_khs_open' => 'Grades published / KHS opened',
        ],
    ],

    'notifications' => [
        'select_period' => 'Please select an academic period first.',
        'no_snapshot_yet' => 'Monitoring data is not available yet. Run Refresh Data first.',
        'refreshed' => 'Academic cycle monitoring data refreshed successfully.',
        'summary_copied' => 'Agenda Summary copied to clipboard.',
        'reminder_copied' => 'Study program reminder copied to clipboard.',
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
