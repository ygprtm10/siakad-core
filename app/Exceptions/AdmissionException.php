<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Domain exception thrown when an admission, payment, NIM generation, or enrollment invariant fails.
 */
class AdmissionException extends RuntimeException {}
