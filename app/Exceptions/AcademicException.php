<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Domain exception raised when academic validation, KRS, attendance, grading, or EDOM rules fail.
 */
class AcademicException extends RuntimeException {}
