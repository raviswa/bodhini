<?php

namespace App\Exceptions;

/**
 * An admitted enquiry could not get a guardian account without staff help.
 */
class AdmissionParentProvisionException extends InvalidValueException
{
    public function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }
}
