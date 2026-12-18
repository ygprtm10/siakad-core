<?php

namespace App\Models\Academic;

/**
 * Portal > Pegawai (Employee) model backed by the canonical academic_lecturers table
 * to preserve single-source-of-truth compatibility with academic advising, teaching
 * assignments, final projects, and Neo Feeder synchronization.
 */
class Employee extends Lecturer
{
    /**
     * The table associated with the model.
     */
    protected $table = 'academic_lecturers';
}
