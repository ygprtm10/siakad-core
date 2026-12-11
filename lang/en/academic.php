<?php

return [
    'fields' => [
        'study_program' => 'Study Program',
        'academic_period' => 'Academic Period',
        'is_active' => 'Active',
    ],

    'course_types' => [
        'mandatory' => 'Mandatory',
        'elective' => 'Elective',
        'final_project' => 'Final Project',
    ],

    'days' => [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ],

    'study_plan_statuses' => [
        'draft' => 'Draft',
        'submitted' => 'Submitted (Pending PA)',
        'approved' => 'Approved',
        'rejected' => 'Rejected (Needs Revision)',
    ],

    'attendance_statuses' => [
        'present' => 'Present',
        'excused' => 'Excused',
        'sick' => 'Sick',
        'absent' => 'Absent',
    ],

    'activity_statuses' => [
        'active' => 'Active',
        'leave' => 'On Leave',
        'inactive' => 'Inactive',
    ],

    'repeat_policies' => [
        'best' => 'Best Grade',
        'latest' => 'Latest Attempt',
    ],

    'settings' => [
        'title' => 'Academic Settings',
        'navigation_label' => 'Academic Policies',
        'sections' => [
            'policies' => 'Core Academic & EDOM Policies',
            'default_grade_weights' => 'Default Grade Component Weights (Must Sum to 100%)',
            'graduation' => 'Graduation Requirements',
        ],
        'fields' => [
            'require_evaluation_for_grade_report' => 'Require EDOM Before Viewing KHS',
            'require_evaluation_for_grade_report_helper' => 'When enabled, students must submit EDOM for all enrolled classes in a period before their KHS is unlocked.',
            'min_attendance_percentage' => 'Minimum Attendance for Exam Eligibility',
            'repeat_course_grade_policy' => 'Repeated Course Grade Policy',
            'default_first_semester_max_credits' => 'Default First-Semester Max SKS',
            'min_graduation_credits' => 'Minimum Graduation Credits (SKS)',
            'min_graduation_gpa' => 'Minimum Graduation GPA (IPK)',
        ],
    ],

    'curriculums' => [
        'relations' => [
            'courses' => 'Curriculum Courses',
        ],
        'fields' => [
            'semester_number' => 'Semester',
            'is_mandatory' => 'Mandatory',
        ],
    ],

    'students' => [
        'fields' => [
            'advisor_lecturer' => 'Academic Advisor (PA)',
        ],
    ],

    'courses' => [
        'label' => 'Course',
        'plural_label' => 'Courses',
        'navigation_label' => 'Courses',
        'sections' => [
            'details' => 'Course Details',
        ],
        'relations' => [
            'prerequisites' => 'Course Prerequisites',
        ],
        'fields' => [
            'code' => 'Course Code',
            'name' => 'Course Name',
            'theory_credits' => 'Theory Credits',
            'practice_credits' => 'Practice Credits',
            'total_credits' => 'Credits (SKS)',
            'course_type' => 'Course Type',
            'prerequisite_course' => 'Prerequisite Course',
            'min_grade_point' => 'Minimum Grade Point',
        ],
    ],

    'lecturers' => [
        'label' => 'Lecturer',
        'plural_label' => 'Lecturers',
        'navigation_label' => 'Lecturers',
        'sections' => [
            'profile' => 'Lecturer Profile',
        ],
        'fields' => [
            'homebase_program' => 'Homebase Study Program',
            'user_account' => 'Linked User Account',
            'nidn' => 'NIDN',
            'nuptk' => 'NUPTK',
            'front_title' => 'Front Title',
            'back_title' => 'Back Title',
            'full_name' => 'Full Name',
            'national_id_number' => 'National ID (NIK)',
            'email' => 'Email',
            'phone' => 'Phone',
        ],
    ],

    'rooms' => [
        'label' => 'Room',
        'plural_label' => 'Rooms',
        'navigation_label' => 'Rooms',
        'fields' => [
            'code' => 'Room Code',
            'name' => 'Room Name',
            'building' => 'Building',
            'capacity' => 'Capacity',
        ],
    ],

    'grade_scales' => [
        'label' => 'Grade Scale',
        'plural_label' => 'Grading Scales',
        'navigation_label' => 'Grading Scales',
        'institutional_default' => 'Institutional Default',
        'fields' => [
            'study_program' => 'Study Program Override',
            'study_program_helper' => 'Leave empty to apply as the institutional default grading scale.',
            'grade_letter' => 'Letter Grade',
            'min_score' => 'Min Score',
            'max_score' => 'Max Score',
            'grade_point' => 'Grade Point',
            'is_passing' => 'Passing',
        ],
    ],

    'credit_rules' => [
        'label' => 'Credit Rule',
        'plural_label' => 'SKS-by-IPS Rules',
        'navigation_label' => 'SKS-by-IPS Rules',
        'fields' => [
            'min_gpa' => 'Minimum IPS',
            'max_gpa' => 'Maximum IPS',
            'max_credits' => 'Max Allowed Credits (SKS)',
        ],
    ],

    'course_classes' => [
        'label' => 'Course Class',
        'plural_label' => 'Course Classes & Schedules',
        'navigation_label' => 'Course Classes',
        'sections' => [
            'class_info' => 'Class Information',
            'schedule' => 'Schedule & Room',
            'grade_weights' => 'Grade Component Weights',
        ],
        'relations' => [
            'lecturers' => 'Teaching Lecturers',
        ],
        'fields' => [
            'name' => 'Class Name',
            'capacity' => 'Seat Capacity',
            'seats_left' => 'Seats Left',
            'day_of_week' => 'Day',
            'start_time' => 'Start Time',
            'end_time' => 'End Time',
            'is_primary' => 'Primary Lecturer',
            'credit_allocation' => 'Credit Allocation',
            'planned_meetings' => 'Planned Meetings',
            'actual_meetings' => 'Actual Meetings',
        ],
    ],

    'study_plans' => [
        'label' => 'Study Plan (KRS)',
        'plural_label' => 'Study Plans (KRS)',
        'navigation_label' => 'Study Plans (KRS)',
        'sections' => [
            'summary' => 'Study Plan Summary',
        ],
        'relations' => [
            'items' => 'Selected Courses',
        ],
        'fields' => [
            'total_credits' => 'Selected Credits',
            'max_credits_allowed' => 'Max Allowed Credits',
            'status' => 'Status',
            'approved_by' => 'Approved By',
            'approved_at' => 'Approved At',
            'rejection_note' => 'Revision / Rejection Note',
        ],
    ],

    'student_activities' => [
        'label' => 'Student Activity (AKM)',
        'plural_label' => 'Student Activities (AKM)',
        'navigation_label' => 'Student Activities (AKM)',
        'fields' => [
            'status' => 'Status',
            'semester_credits' => 'Semester SKS',
            'semester_gpa' => 'Semester GPA (IPS)',
            'total_credits' => 'Total Earned SKS',
            'cumulative_gpa' => 'Cumulative GPA (IPK)',
        ],
    ],

    'evaluation_questions' => [
        'label' => 'EDOM Question',
        'plural_label' => 'EDOM Questions',
        'navigation_label' => 'EDOM Questions',
        'fields' => [
            'code' => 'Question Code',
            'sort_order' => 'Order',
            'question_id_text' => 'Question Text (Indonesian)',
            'question_en_text' => 'Question Text (English)',
        ],
    ],

    'attendance' => [
        'eligible' => 'Eligible',
        'ineligible' => 'Below Threshold',
        'fields' => [
            'meeting_number' => 'Meeting #',
            'meeting_date' => 'Meeting Date',
            'topic' => 'BAP Topic / Material',
            'notes' => 'Session Notes',
            'meetings_count' => 'Meetings Held',
            'student_attendance' => 'Student Attendance',
            'status' => 'Attendance Status',
            'present_count' => 'Attended / Total',
            'percentage' => 'Attendance %',
            'exam_eligibility' => 'Exam Eligibility',
        ],
    ],

    'grades' => [
        'components' => [
            'attendance' => 'Attendance',
            'assignment' => 'Assignment',
            'midterm' => 'Midterm (UTS)',
            'final' => 'Final (UAS)',
        ],
        'fields' => [
            'numeric_score' => 'Numeric Score',
            'grade_letter' => 'Letter',
            'grade_point' => 'Point',
            'quality_points' => 'Quality Points',
            'is_locked' => 'Finalized',
        ],
    ],

    'edom' => [
        'status_submitted' => 'Submitted',
        'status_pending' => 'Pending',
        'fields' => [
            'status' => 'Evaluation Status',
            'average_score' => 'Average Rating',
            'comment' => 'Constructive Feedback / Comment (Optional)',
        ],
        'likert' => [
            1 => '1 - Strongly Disagree',
            2 => '2 - Disagree',
            3 => '3 - Neutral',
            4 => '4 - Agree',
            5 => '5 - Strongly Agree',
        ],
    ],

    'lecturer_portal' => [
        'advising' => [
            'navigation_label' => 'Academic Advising (PA)',
            'title' => 'Academic Advising — KRS Approval',
        ],
        'classes' => [
            'navigation_label' => 'Teaching Classes',
            'title' => 'My Teaching Classes & Schedules',
        ],
        'attendance' => [
            'navigation_label' => 'Meetings (BAP) & Attendance',
            'title' => 'Class Meetings (BAP) & Attendance',
        ],
        'grading' => [
            'navigation_label' => 'Grading & Finalization',
            'title' => 'Student Grade Input & Finalization',
        ],
    ],

    'student_portal' => [
        'study_plan' => [
            'navigation_label' => 'Study Plan (KRS)',
            'title' => 'Study Plan (KRS)',
            'summary_section' => 'KRS Overview & Financial Clearance',
            'financial_status' => 'Financial Clearance',
        ],
        'schedule' => [
            'navigation_label' => 'Schedule & Attendance',
            'title' => 'Class Schedule & Attendance Summary',
        ],
        'edom' => [
            'navigation_label' => 'Course Evaluation (EDOM)',
            'title' => 'Course Evaluation (EDOM)',
        ],
        'khs' => [
            'navigation_label' => 'Grade Report (KHS)',
            'title' => 'Semester Grade Report (KHS)',
            'period_section' => 'Grade Report Summary & EDOM Gate',
            'edom_gate_status' => 'EDOM Gate Status',
            'unlocked' => 'Unlocked',
            'locked_badge' => 'Locked (:completed/:total EDOM)',
            'locked_heading' => 'KHS Locked Until EDOM Is Completed',
            'empty_heading' => 'No Grades Available',
            'empty_description' => 'There are no approved courses or published grades for this academic period.',
        ],
        'transcript' => [
            'navigation_label' => 'Academic Transcript',
            'title' => 'Cumulative Academic Transcript',
            'summary_section' => 'Cumulative Academic Standing',
            'earned_credits' => 'Total Earned SKS',
            'total_attempted_credits' => 'Unique Attempted SKS',
        ],
    ],

    'actions' => [
        'add_class' => 'Add Course Class',
        'remove_class' => 'Remove',
        'submit_krs' => 'Submit KRS for Approval',
        'approve_krs' => 'Approve KRS',
        'reject_krs' => 'Request Revision',
        'record_bap_attendance' => 'Record BAP & Attendance',
        'update_attendance' => 'Edit Attendance',
        'configure_grade_weights' => 'Configure Weights',
        'input_grade' => 'Input Grade',
        'finalize_grades' => 'Finalize / Lock Class Grades',
        'fill_edom' => 'Submit EDOM',
        'go_to_edom' => 'Complete EDOM Now',
        'recalculate_akm' => 'Recalculate AKM',
    ],

    'notifications' => [
        'class_added_to_krs' => 'Course class added to your Study Plan.',
        'class_removed_from_krs' => 'Course class removed from your Study Plan.',
        'study_plan_submitted' => 'Study Plan submitted to your Academic Advisor.',
        'study_plan_approved' => 'Study Plan has been approved.',
        'study_plan_rejected' => 'Study Plan returned to student for revision.',
        'meeting_recorded' => 'Class meeting (BAP) and student attendance have been recorded.',
        'attendance_saved' => 'Attendance records updated successfully.',
        'grade_weights_updated' => 'Class grade weights updated successfully.',
        'grade_saved' => 'Student grade calculated and saved.',
        'grades_finalized' => ':count student grade(s) finalized and locked.',
        'edom_submitted' => 'Course evaluation (EDOM) submitted successfully.',
        'akm_recalculated' => 'Student semester activity (AKM) recalculated.',
    ],

    'errors' => [
        'study_plan_window_closed' => 'The Study Plan (KRS) submission window is currently closed for this period.',
        'krs_financially_blocked' => 'KRS is blocked due to unsettled financial obligations. :reason',
        'class_not_available_for_period' => 'The selected course class is not active for this academic period.',
        'course_not_found' => 'Associated course record was not found.',
        'duplicate_course_in_study_plan' => 'Course :course is already selected in your Study Plan.',
        'prerequisite_not_met' => 'Cannot enroll in :course because prerequisite :prerequisite requires a minimum grade point of :min_grade_point.',
        'max_credits_exceeded' => 'Total credits (:projected SKS) exceed your maximum allowed limit of :max SKS.',
        'class_capacity_full' => 'Class :class has reached its maximum seat capacity.',
        'schedule_conflict' => 'Schedule conflict detected between :class and :conflict_class (:schedule).',
        'invalid_study_plan_context' => 'Study Plan is missing a valid student or academic period context.',
        'study_plan_empty' => 'Cannot submit an empty Study Plan. Please add at least one course class.',
        'study_plan_not_editable' => 'This Study Plan can no longer be edited in its current status.',
        'study_plan_cannot_submit' => 'Only Draft or Rejected Study Plans can be submitted.',
        'study_plan_must_be_submitted' => 'Only Submitted Study Plans can be approved or rejected.',
        'rejection_note_required' => 'Please provide a revision note explaining why the Study Plan is rejected.',
        'invalid_grade_weight_range' => 'Each grade component weight must be between 0% and 100%.',
        'grade_weights_must_sum_100' => 'Grade component weights must sum to exactly 100% (currently :total%).',
        'grade_scale_not_found' => 'No active grading scale matches the numeric score :score.',
        'grade_already_locked' => 'This student grade has already been finalized and locked.',
        'cannot_grade_unapproved_study_plan' => 'Grades can only be recorded for approved Study Plans.',
        'invalid_meeting_number' => 'Meeting number must be between 1 and 32.',
        'duplicate_meeting_number' => 'Meeting #:number has already been recorded for this class.',
        'khs_locked_pending_edom' => 'Grade Report (KHS) is locked. Please complete EDOM for :pending of :total enrolled classes in this period.',
        'student_not_enrolled_in_class' => 'You are not enrolled in an approved KRS for this course class.',
        'no_active_edom_questions' => 'No active EDOM questionnaire items are configured.',
        'edom_all_questions_required' => 'Please rate every EDOM questionnaire statement before submitting.',
        'edom_invalid_likert_score' => 'EDOM ratings must be an integer between 1 and 5.',
    ],
];
