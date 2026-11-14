<?php

namespace App;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Log\Events\MessageLogged;

class AuditEventDispatcher implements Dispatcher
{
    public function __construct(private Dispatcher $inner) {}

    public function listen(mixed $events, mixed $listener = null): void
    {
        $this->inner->listen($events, $listener);
    }

    public function hasListeners(mixed $eventName): bool
    {
        return $this->inner->hasListeners($eventName);
    }

    public function subscribe(mixed $subscriber): void
    {
        $this->inner->subscribe($subscriber);
    }

    public function until(mixed $event, mixed $payload = []): mixed
    {
        return $this->dispatch($event, $payload, true);
    }

    public function dispatch(mixed $event, mixed $payload = [], mixed $halt = false): mixed
    {
        if ($event instanceof MessageLogged) {
            $redactor = app(AuditRedactor::class);
            $event->message = $redactor->logMessage($event->message, $event->context);
            $event->context = $redactor->logContext($event->context);
        }

        return $this->inner->dispatch($event, $payload, $halt);
    }

    public function push(mixed $event, mixed $payload = []): void
    {
        $this->inner->push($event, $payload);
    }

    public function flush(mixed $event): void
    {
        $this->inner->flush($event);
    }

    public function forget(mixed $event): void
    {
        $this->inner->forget($event);
    }

    public function forgetPushed(): void
    {
        $this->inner->forgetPushed();
    }
}
