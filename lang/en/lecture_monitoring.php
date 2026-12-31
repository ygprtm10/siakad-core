<?php

return [
    'nav_label' => 'Lectures',
    'title' => 'Lecture Monitoring',
    'disabled_tooltip' => 'Not enabled yet',

    'filters' => [
        'academic_period' => 'Academic Period',
        'work_unit' => 'Work Unit',
        'curriculum' => 'Curriculum',
        'all_curricula' => '-- All Curricula --',
        'lecture_system' => 'Lecture System',
        'all_lecture_systems' => '-- All Lecture Systems --',
        'search' => 'Search',
        'search_placeholder' => 'Lecturer name, NIP, course name, or course code',
    ],

    'banner' => [
        'heading' => 'Lecture Monitoring',
        'subtitle' => 'Period :period · :unit · :status',
        'status_live' => 'Live data as of :time',
        'status_empty_questionnaire' => 'No data yet, click Refresh Data',
        'summary_bar_label' => 'Institution / Active Unit Summary',
    ],

    'actions' => [
        'summary' => 'Summary',
        'print_report' => 'Print Report',
        'refresh_data' => 'Refresh Data',
        'detail' => 'Detail',
    ],

    'tabs' => [
        'perkuliahan' => 'Lectures',
        'penilaian' => 'Grading',
        'pertemuankelas' => 'Meetings per Class',
        'keaktifandosen' => 'Lecturer Activity',
        'kuesionerdosen' => 'Lecturer Questionnaire',
    ],

    'kpis' => [
        'perkuliahan' => [
            'sessions_held' => 'Sessions Held (%)',
            'attendance_recorded' => 'Attendance Recorded (%)',
            'attention_programs' => 'Study Programs Needing Attention',
        ],
        'penilaian' => [
            'classes_locked' => 'Locked Classes (%)',
            'krs_graded' => 'Graded KRS (%)',
            'attention_programs' => 'Study Programs Needing Attention',
        ],
        'pertemuankelas' => [
            'meeting_achievement' => 'Meeting Achievement (%)',
            'closed_by_lecturer' => 'Closed by Lecturer (%)',
            'student_attendance' => 'Student Attendance (%)',
            'lagging_classes' => 'Lagging Classes',
        ],
        'keaktifandosen' => [
            'teaching_lecturers' => 'Teaching Lecturers',
            'qualifying_score' => 'Qualifying Activity Score (%)',
            'active_edlink' => 'Active on Edlink (%)',
        ],
        'kuesionerdosen' => [
            'evaluated_lecturers' => 'Evaluated Lecturers',
            'avg_edom' => 'Average EDOM',
            'edom_grade_correlation' => 'EDOM & Grade Correlation',
            'lecturers_to_review' => 'Lecturers Needing Review',
        ],
    ],

    'status_badges' => [
        'good' => 'Good Condition',
        'monitor' => 'Needs Monitoring',
        'attention' => 'Needs Attention',
        'edom_very_good' => 'Very Good',
        'edom_good' => 'Good',
        'edom_review' => 'Needs Review',
    ],

    'columns' => [
        'unit_prodi' => 'WORK UNIT / STUDY PROGRAM',
        'readiness_score' => 'READINESS SCORE',
        'grading_score' => 'GRADING SCORE',
        'actions' => 'ACTION',

        'groups' => [
            'class' => 'CLASS',
            'sessions' => 'LECTURE SESSIONS',
            'attendance' => 'ATTENDANCE',
            'krs_grades' => 'KRS GRADES',
            'process_quality' => 'PROCESS QUALITY',
        ],

        'perkuliahan' => [
            'class_count' => 'COUNT',
            'scheduled' => 'SCHEDULED',
            'completed' => 'COMPLETED',
            'manual_by_lecturer' => 'SELF-CLOSED BY LECTURER',
            'completed_via_edlink' => 'COMPLETED VIA EDLINK',
            'attendance_recorded' => 'RECORDED (%)',
            'attendance_on_time' => 'ON TIME (%)',
            'summary_unit' => 'UNIT',
            'summary_score' => 'SCORE',
            'summary_classes' => 'Total Classes',
            'summary_scheduled' => 'Scheduled',
            'summary_completed' => 'Completed',
            'summary_manual' => 'Manual',
            'summary_edlink' => 'Via Edlink',
            'summary_recorded' => 'Recorded %',
            'summary_on_time' => 'On Time %',
        ],

        'penilaian' => [
            'class_count' => 'TOTAL CLASSES',
            'locked_pct' => 'LOCKED (%)',
            'krs_count' => 'TOTAL KRS',
            'graded_pct' => 'GRADED (%)',
            'ungraded_count' => 'UNGRADED',
            'edited_after_lock_pct' => 'EDITED AFTER LOCK (%)',
            'edited_after_lock_tooltip' => 'Percentage of locked classes whose grades were modified or unlocked after locking.',
            'on_time_pct' => 'ON-TIME RATE',
            'on_time_tooltip' => 'Percentage of classes locked on or before the period grading deadline.',
            'summary_unit' => 'UNIT',
            'summary_score' => 'SCORE',
            'summary_classes' => 'Total Classes',
            'summary_locked' => 'Locked %',
            'summary_krs' => 'Total KRS',
            'summary_graded' => 'Graded %',
            'summary_ungraded' => 'Ungraded',
            'summary_edited' => 'Edited %',
            'summary_on_time' => 'On-Time Rate',
        ],

        'pertemuankelas' => [
            'course' => 'COURSE',
            'study_program' => 'STUDY PROGRAM',
            'lecturer' => 'LECTURER',
            'meetings' => 'MEETINGS',
            'achievement_pct' => 'ACHIEVEMENT (%)',
            'closed_by_lecturer_pct' => 'CLOSED BY LECTURER (%)',
            'on_time_pct' => 'ON TIME (%)',
            'attendance_pct' => 'ATTENDANCE (%)',
            'course_meta' => ':code · :sks SKS · Class :class',
            'from_plan' => 'of :plan planned',
            'participants_count' => ':count students',
        ],

        'keaktifandosen' => [
            'lecturer_name' => 'LECTURER NAME',
            'unit_prodi' => 'UNIT / STUDY PROGRAM',
            'class_count' => 'CLASSES',
            'sessions_done_total' => 'COMPLETED / TOTAL SESSIONS',
            'manual_pct' => 'MANUAL (%)',
            'attendance_pct' => 'ATTENDANCE (%)',
            'edlink' => 'EDLINK',
            'activity_score' => 'ACTIVITY SCORE',
        ],

        'kuesionerdosen' => [
            'lecturer_name' => 'LECTURER NAME',
            'unit_prodi' => 'UNIT / STUDY PROGRAM',
            'class_count' => 'CLASSES',
            'participation_pct' => 'PARTICIPATION (%)',
            'avg_edom' => 'AVG EDOM',
            'avg_grade' => 'AVG GRADE',
            'status' => 'STATUS',
        ],
    ],

    'table' => [
        'no_faculty' => 'No Faculty',
        'empty_heading' => 'No lecture monitoring data for the selected filters',
        'empty_description' => 'Try adjusting the academic period, work unit, or search keywords.',
        'questionnaire_empty_heading' => 'No data yet, please Refresh Data',
        'questionnaire_empty_description' => 'No lecturer EDOM questionnaire responses exist for the selected period and work unit.',
        'questionnaire_inferred_caption' => 'Lecturer Questionnaire columns display active EDOM summary data; populated column layout will be aligned once live questionnaire data is confirmed.',
    ],
];
