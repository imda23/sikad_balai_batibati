<?php

namespace App;

use Illuminate\Log\Logger;
use Illuminate\Log\LogManager;

class AuditLogManager extends LogManager
{
    protected function tap(mixed $name, Logger $logger): Logger
    {
        $logger = parent::tap($name, $logger);
        app(AuditLogProcessor::class)($logger);

        return $logger;
    }

    protected function createEmergencyLogger(): Logger
    {
        $logger = parent::createEmergencyLogger();
        app(AuditLogProcessor::class)($logger);

        return $logger;
    }
}
