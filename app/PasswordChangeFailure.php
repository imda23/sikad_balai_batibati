<?php

namespace App;

use RuntimeException;

final class PasswordChangeFailure extends RuntimeException
{
    public function __construct(public readonly bool $mayHaveCommitted)
    {
        parent::__construct($mayHaveCommitted
            ? 'Password may have committed; a new login is required.'
            : 'Password change failed safely.');
    }
}
