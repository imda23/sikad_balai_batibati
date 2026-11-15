<?php

namespace Tests\Feature;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use RuntimeException;
use Tests\TestCase;

class ObservabilityTest extends TestCase
{
    public function test_exception_reporting_keeps_diagnostics_without_message_request_or_custom_context(): void
    {
        $handler = new TestHandler;
        config(['logging.default' => 'single']);
        Log::channel('single')->getLogger()->setHandlers([$handler]);
        $events = [];
        Log::listen(static function (MessageLogged $event) use (&$events): void {
            $events[] = [$event->message, $event->context];
        });
        $exception = new class('Siti Sintetis synthetic@example.invalid kredensial-bebas-sintetis') extends RuntimeException
        {
            /** @return array<string, mixed> */
            public function context(): array
            {
                return ['data' => ['nama' => 'Nama Form Sintetis', 'tanggal_lahir' => '1990-01-02']];
            }
        };
        $this->app['request']->merge(['password' => 'Password Form Sintetis']);

        report($exception);

        $records = $handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('Application exception', $records[0]->message);
        $this->assertSame($exception::class, $records[0]->context['exception_type']);
        $this->assertSame($exception->getLine(), $records[0]->context['line']);
        $this->assertSame('tests/Feature/ObservabilityTest.php', $records[0]->context['file']);
        $this->assertCount(1, $events);
        $raw = json_encode([$records[0]->context, $events], JSON_THROW_ON_ERROR);
        foreach (['Siti Sintetis', 'synthetic@example.invalid', 'kredensial-bebas-sintetis', 'Nama Form Sintetis', '1990-01-02', 'Password Form Sintetis'] as $value) {
            $this->assertStringNotContainsString($value, $raw);
        }
    }

    public function test_error_feed_writes_only_errors_as_redacted_json(): void
    {
        $this->freezeTime();
        $base = tempnam(sys_get_temp_dir(), 'balai-errors-');
        $this->assertNotFalse($base);
        $path = $base.'-'.now()->format('Y-m-d').'.log';
        config([
            'logging.default' => 'stack',
            'logging.channels.stack.channels' => ['errors'],
            'logging.channels.errors.path' => $base.'.log',
            'logging.channels.emergency.path' => 'php://memory',
        ]);

        try {
            Log::warning('Ignored warning');
            Log::error('Synthetic error {nik}', [
                'nik' => '0000001234567890', 'password' => 'synthetic-secret',
                'no_hp' => '000011112233', 'alamat' => 'Rumah Sintetis A',
            ]);

            $this->assertFileExists($path);
            $raw = file_get_contents($path);
            $record = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('ERROR', $record['level_name']);
            $this->assertStringContainsString('Synthetic error', $record['message']);
            foreach (['Ignored warning', '0000001234567890', 'synthetic-secret', '000011112233', 'Rumah Sintetis A'] as $value) {
                $this->assertStringNotContainsString($value, $raw);
            }
        } finally {
            Log::channel('errors')->getLogger()->close();
            if (is_file($path)) {
                unlink($path);
            }
            unlink($base);
        }
    }

    public function test_uptime_probe_is_public_and_does_not_create_a_session(): void
    {
        $this->getJson('/up')->assertOk()->assertExactJson(['status' => 'up'])->assertCookieMissing(config('session.cookie'));
    }

    public function test_failed_uptime_probe_returns_generic_failure_and_reports_safely(): void
    {
        config(['app.debug' => false, 'logging.default' => 'single']);
        $handler = new TestHandler;
        Log::channel('single')->getLogger()->setHandlers([$handler]);
        Event::listen(DiagnosingHealth::class, static function (): void {
            throw new RuntimeException('Uptime Secret Sintetis');
        });

        $this->getJson('/up')->assertInternalServerError()->assertExactJson(['status' => 'down']);

        $this->assertCount(1, $handler->getRecords());
        $this->assertSame('Application exception', $handler->getRecords()[0]->message);
        $this->assertStringNotContainsString('Uptime Secret Sintetis', json_encode($handler->getRecords(), JSON_THROW_ON_ERROR));
    }
}
