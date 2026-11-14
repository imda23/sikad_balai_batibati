<?php

namespace App;

use Illuminate\Log\Logger;
use Monolog\LogRecord;

class AuditLogProcessor
{
    public function __invoke(Logger $logger): void
    {
        $events = $logger->getEventDispatcher();
        if ($events !== null && ! $events instanceof AuditEventDispatcher) {
            $logger->setEventDispatcher(new AuditEventDispatcher($events));
        }
        $logger->getLogger()->pushProcessor(static function (LogRecord $record): LogRecord {
            $redactor = app(AuditRedactor::class);

            $context = ['context' => $record->context, 'extra' => $record->extra];
            $safe = $redactor->logContext($context);

            return $record->with(
                message: $redactor->logMessage($record->message, $context),
                context: $safe['context'],
                extra: $safe['extra'],
            );
        });
    }
}
