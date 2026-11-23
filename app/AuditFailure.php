<?php

namespace App;

use RuntimeException;

class AuditFailure extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Pencatatan audit gagal. Perubahan tidak dapat diteruskan.');
    }
}
