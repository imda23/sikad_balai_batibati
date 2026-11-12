<?php

namespace App;

use RuntimeException;

final class InitialAdminProvisioningFailure extends RuntimeException
{
    public function __construct(public readonly bool $mayHaveCommitted)
    {
        parent::__construct($mayHaveCommitted
            ? 'Initial Admin may have committed; use the reviewed recovery procedure.'
            : 'Initial Admin provisioning failed safely.');
    }
}
