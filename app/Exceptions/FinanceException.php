<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Domain exception thrown when Finance billing, split installment, payment, or clearance rules fail.
 */
class FinanceException extends RuntimeException {}
