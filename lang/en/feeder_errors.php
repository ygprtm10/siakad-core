<?php

return [
    'codes' => [
        'token_expired' => 'Neo Feeder authentication token expired. The system will automatically refresh the token and retry.',
        'invalid_credentials' => 'Neo Feeder credentials are missing or rejected. Verify username and password in Integration Settings.',
        'duplicate_student_biodata' => 'Student biodata (NIK) is already registered in Neo Feeder. Run "Pull & Match UUIDs" to link the existing record.',
        'duplicate_nim' => 'Student Number (NIM) is already registered in Neo Feeder. Run "Pull & Match UUIDs" to link the local student without duplicating.',
        'invalid_region' => 'District region code does not match Neo Feeder reference data. Run "Pull References (GetWilayah)" and update the student address.',
        'invalid_nik' => 'Student NIK format was rejected by Neo Feeder. Ensure the NIK is a valid 16-digit numeric string.',
        'duplicate_curriculum' => 'This curriculum already exists in Neo Feeder. Match the existing UUID or update the curriculum name/period.',
        'duplicate_course' => 'This course code already exists in Neo Feeder for the study program. Verify the course UUID mapping.',
        'duplicate_course_class' => 'This course class already exists in Neo Feeder for the selected period. Verify the class UUID mapping.',
        'lecturer_assignment_not_found' => 'Lecturer does not have an active teaching assignment (penugasan dosen) in Neo Feeder for this academic year. Sync lecturer assignments first.',
        'duplicate_class_participant' => 'Student is already enrolled as a participant in this Neo Feeder course class.',
        'invalid_grade' => 'Grade value or letter was rejected by Neo Feeder. Ensure numeric score, letter, and index match the study program grade scale.',
        'duplicate_student_activity' => 'Student semester activity (AKM) for this period already exists in Neo Feeder.',
        'invalid_study_program' => 'Study Program UUID was not found in Neo Feeder. Run "Pull References (GetProdi)" to refresh UUID mappings.',
        'connection_failed' => 'Unable to reach the Neo Feeder Web Service endpoint (:detail). Check server connectivity and endpoint URL in Integration Settings.',
        'unknown' => 'Neo Feeder returned error :code: :detail. Review the raw response payload and fix the underlying record before retrying.',
    ],
];
