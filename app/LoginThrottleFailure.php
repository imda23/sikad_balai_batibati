<?php

namespace App;

use RuntimeException;

final class LoginThrottleFailure extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Login tidak dapat diproses. Silakan coba lagi.');
    }
}
