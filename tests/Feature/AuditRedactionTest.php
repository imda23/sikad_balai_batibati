<?php

namespace Tests\Feature;

use App\AuditFailure;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Monolog\Handler\TestHandler;
use Monolog\LogRecord;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuditRedactionTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.hmac_key' => 'base64:'.base64_encode(random_bytes(32)), 'audit.key_version' => 'synthetic-v1']);
    }

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    /** @return list<string> */
    protected function connectionsToTruncate(): array
    {
        return ['mysql'];
    }

    protected function tearDown(): void
    {
        try {
            if (isset($this->app)) {
                $this->beforeTruncatingDatabase();
                $this->truncateTablesForAllConnections();
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_nik_is_masked_hmac_versioned_and_not_stored_raw_even_with_quiet_save(): void
    {
        $nik = '0000001234567890';
        $audit = AuditLog::factory()->make(['data_sebelum' => ['nik' => null], 'data_sesudah' => ['nik' => $nik]]);

        $audit->saveQuietly();

        $value = $audit->fresh()->data_sesudah['nik'];
        $this->assertTrue(is_array($value), 'NIK must be represented as masked/versioned audit metadata.');
        $this->assertSame('000000******7890', $value['nilai']);
        $this->assertSame(hash_hmac('sha256', $nik, base64_decode(substr(config('audit.hmac_key'), 7))), $value['hmac']);
        $this->assertSame('synthetic-v1', $value['key_version']);
        $this->assertTrue($value['berubah']);
        $this->assertFalse(str_contains(DB::table('audit_logs')->value('data_sesudah'), $nik));
    }

    #[DataProvider('contacts')]
    public function test_contact_changes_are_compared_before_masking(string $field, string $before, string $after, string $masked): void
    {
        $this->travelTo('2026-11-15 08:12:00');
        $audit = AuditLog::factory()->create(['data_sebelum' => [$field => $before], 'data_sesudah' => [$field => $after],
            'alasan' => 'Koreksi '.$before.' menjadi '.$after]);

        $stored = $audit->fresh()->data_sesudah[$field];
        $this->assertTrue(is_array($stored));
        $this->assertSame($masked, $stored['nilai']);
        $this->assertTrue($stored['berubah']);
        $raw = json_encode($audit->fresh()->only(['data_sebelum', 'data_sesudah', 'alasan']), JSON_THROW_ON_ERROR);
        $this->assertFalse(str_contains($raw, $before), 'Before value must not leak.');
        $this->assertFalse(str_contains($raw, $after), 'After value must not leak.');
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function contacts(): array
    {
        return ['kader phone' => ['no_telepon', '000011112233', '000099992233', '****2233'],
            'PLKB phone' => ['no_hp', '000011112233', '000099992233', '****2233'],
            'chair phone' => ['no_hp_ketua', '000011112233', '000099992233', '****2233'],
            'short phone' => ['no_hp', '12', '123', '***'],
            'kader address' => ['alamat_lengkap_tambahan', 'Alamat Sintetis A', 'Alamat Sintetis B', '[alamat disamarkan]'],
            'PLKB address' => ['alamat', 'Alamat Sintetis A', 'Alamat Sintetis B', '[alamat disamarkan]'],
            'group address' => ['alamat_sekretariat', 'Alamat Sintetis A', 'Alamat Sintetis B', '[alamat disamarkan]']];
    }

    public function test_whitespace_is_null_omission_is_unchanged_and_equal_mask_does_not_hide_change(): void
    {
        $audit = AuditLog::factory()->create(['data_sebelum' => ['alamat' => '  ', 'no_hp' => '000011112233'],
            'data_sesudah' => ['alamat' => null]]);

        $after = $audit->fresh()->data_sesudah;
        $this->assertTrue(is_array($after['alamat']));
        $this->assertNull($after['alamat']['nilai']);
        $this->assertFalse($after['alamat']['berubah']);
        $this->assertSame('****2233', $after['no_hp']['nilai']);
        $this->assertFalse($after['no_hp']['berubah']);
    }

    public function test_passwords_tokens_unknown_metadata_and_sensitive_reason_are_not_persisted(): void
    {
        $secret = Str::random(40);
        $nik = '0000001234567890';
        $audit = AuditLog::factory()->create(['data_sesudah' => ['password' => $secret, 'remember_token' => $secret,
            'metadata' => ['token' => $secret, 'nik' => $nik], 'nik' => $nik, 'status_aktif' => true],
            'alasan' => 'Koreksi NIK '.$nik.' password='.$secret]);

        $raw = json_encode($audit->fresh()->toArray(), JSON_THROW_ON_ERROR);
        $this->assertFalse(str_contains($raw, $secret));
        $this->assertFalse(str_contains($raw, $nik));
        $this->assertArrayNotHasKey('password', $audit->data_sesudah);
        $this->assertArrayNotHasKey('metadata', $audit->data_sesudah);
        $this->assertTrue($audit->data_sesudah['status_aktif']);
    }

    #[DataProvider('invalidKeys')]
    public function test_missing_invalid_or_shared_key_refuses_the_insert(mixed $key, string $version): void
    {
        config(['audit.hmac_key' => $key === 'app' ? config('app.key') : $key, 'audit.key_version' => $version]);
        try {
            AuditLog::factory()->create(['data_sesudah' => ['nik' => '0000001234567890']]);
        } catch (AuditFailure $exception) {
            $this->assertNull($exception->getPrevious());
            $this->assertDatabaseCount('audit_logs', 0);

            return;
        }
        $this->fail('A NIK audit must fail closed without a separate valid audit key and version.');
    }

    /** @return array<string, array{mixed, string}> */
    public static function invalidKeys(): array
    {
        return ['missing' => [null, 'synthetic-v1'], 'invalid encoding' => ['base64:invalid!', 'synthetic-v1'],
            'too short' => ['base64:'.base64_encode('short'), 'synthetic-v1'], 'shared APP_KEY' => ['app', 'synthetic-v1'],
            'missing version' => ['base64:'.base64_encode(str_repeat('a', 32)), '']];
    }

    public function test_app_key_changes_do_not_change_audit_hmac_and_key_rotation_does(): void
    {
        $input = ['data_sesudah' => ['nik' => '0000001234567890']];
        $first = AuditLog::factory()->create($input);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $second = AuditLog::factory()->create($input);
        $this->assertTrue(is_array($first->data_sesudah['nik']));
        $this->assertSame($first->data_sesudah['nik']['hmac'], $second->data_sesudah['nik']['hmac']);
        config(['audit.hmac_key' => 'base64:'.base64_encode(random_bytes(32)), 'audit.key_version' => 'synthetic-v2']);
        $third = AuditLog::factory()->create($input);
        $this->assertFalse(hash_equals($first->data_sesudah['nik']['hmac'], $third->data_sesudah['nik']['hmac']));
        $this->assertSame('synthetic-v1', $first->fresh()->data_sesudah['nik']['key_version']);
    }

    public function test_logs_redact_sensitive_message_context_and_exception_without_disk_output(): void
    {
        $handler = new TestHandler;
        Log::channel('single')->getLogger()->setHandlers([$handler]);
        $nik = '0000001234567890';
        $secret = Str::random(40);

        Log::channel('single')->error('Koreksi NIK '.$nik.' password='.$secret, ['password' => $secret,
            'no_hp' => '000011112233', 'alamat' => 'Alamat Sintetis A', 'exception' => new \RuntimeException($secret)]);

        $records = $handler->getRecords();
        $this->assertCount(1, $records);
        $raw = json_encode(['message' => $records[0]->message, 'context' => $records[0]->context], JSON_THROW_ON_ERROR);
        foreach ([$nik, $secret, '000011112233', 'Alamat Sintetis A'] as $value) {
            $this->assertFalse(str_contains($raw, $value), 'Sensitive log input must not reach the handler.');
        }
    }

    public function test_creating_listener_cannot_bypass_final_insert_redaction(): void
    {
        AuditLog::creating(static function (AuditLog $audit): void {
            $audit->data_sesudah = ['nik' => '0000001234567890'];
        });
        $audit = AuditLog::factory()->create();
        $this->assertTrue(is_array($audit->fresh()->data_sesudah['nik']));
        $this->assertFalse(str_contains(DB::table('audit_logs')->value('data_sesudah'), '0000001234567890'));
    }

    public function test_log_event_listeners_receive_only_redacted_data(): void
    {
        $handler = new TestHandler;
        Log::channel('single')->getLogger()->setHandlers([$handler]);
        $received = null;
        Log::listen(static function (MessageLogged $event) use (&$received): void {
            $received = json_encode([$event->message, $event->context], JSON_THROW_ON_ERROR);
        });
        $secret = Str::random(40);
        Log::channel('single')->warning('password='.$secret, ['password' => $secret]);
        $this->assertNotNull($received);
        $this->assertFalse(str_contains($received, $secret));
    }

    public function test_nested_log_copies_cannot_escape_sibling_sensitive_context(): void
    {
        $handler = new TestHandler;
        Log::channel('single')->getLogger()->setHandlers([$handler]);
        $secret = Str::random(40);
        $values = ['alamat' => 'Rumah Sintetis A', 'no_hp' => '123', 'password' => $secret];
        Log::channel('single')->warning('Perubahan sintetis', $values + ['metadata' => ['copy' => array_values($values)]]);
        $raw = json_encode($handler->getRecords()[0]->context, JSON_THROW_ON_ERROR);
        foreach ($values as $value) {
            $this->assertFalse(str_contains($raw, $value), 'Nested copies of sensitive context must be redacted.');
        }
    }

    public function test_emergency_fallback_redacts_handlers_and_events(): void
    {
        config(['logging.channels.emergency.path' => 'php://memory']);
        $logger = Log::channel('missing_synthetic_channel');
        $handler = new TestHandler;
        $logger->getLogger()->setHandlers([$handler]);
        $received = null;
        $logger->listen(static function (MessageLogged $event) use (&$received): void {
            $received = json_encode([$event->message, $event->context], JSON_THROW_ON_ERROR);
        });
        $secret = Str::random(40);
        $logger->error('password='.$secret, ['password' => $secret]);
        $this->assertNotNull($received);
        $raw = json_encode([$handler->getRecords()[0]->message, $handler->getRecords()[0]->context], JSON_THROW_ON_ERROR);
        $this->assertFalse(str_contains($raw, $secret));
        $this->assertFalse(str_contains($received, $secret));
    }

    public function test_actor_snapshot_does_not_leak_nik_shaped_username(): void
    {
        $nik = '0000001234567890';
        $audit = AuditLog::factory()->create(['actor_username_snapshot' => $nik]);
        $this->assertFalse(str_contains(json_encode($audit->fresh()->toArray(), JSON_THROW_ON_ERROR), $nik));
    }

    public function test_log_extra_copies_share_sensitive_context_map(): void
    {
        $handler = new TestHandler;
        $logger = Log::channel('single')->getLogger();
        $logger->setHandlers([$handler]);
        $logger->pushProcessor(static fn (LogRecord $record): LogRecord => $record->with(extra: ['copy' => 'Rumah Sintetis A']));
        Log::channel('single')->warning('Perubahan sintetis', ['alamat' => 'Rumah Sintetis A']);
        $raw = json_encode($handler->getRecords()[0]->extra, JSON_THROW_ON_ERROR);
        $this->assertFalse(str_contains($raw, 'Rumah Sintetis A'));
    }

    public function test_removed_subject_marks_sensitive_before_value_as_changed(): void
    {
        $audit = AuditLog::factory()->create(['data_sebelum' => ['alamat' => 'Rumah Sintetis A'], 'data_sesudah' => null]);
        $this->assertTrue($audit->data_sebelum['alamat']['berubah']);
        $this->assertNull($audit->data_sesudah);
    }

    public function test_client_supplied_mask_and_hmac_cannot_bypass_validation(): void
    {
        $this->expectException(AuditFailure::class);
        AuditLog::factory()->create(['data_sesudah' => ['nik' => ['nilai' => 'forged', 'hmac' => 'forged', 'key_version' => 'synthetic-v1']]]);
    }

    /** @return array<string, array{string, string}> */
    public static function unsafeMetadata(): array
    {
        return ['action secret' => ['aksi', 'password=synthetic-secret'],
            'entity address' => ['nama_entitas', 'Rumah Sintetis A'],
            'ID secret' => ['id_entitas', 'token=synthetic-secret'],
            'actor secret' => ['actor_username_snapshot', 'password=synthetic-secret']];
    }

    #[DataProvider('unsafeMetadata')]
    public function test_final_insert_rejects_free_text_metadata_even_from_creating_listener(string $field, string $value): void
    {
        AuditLog::creating(static function (AuditLog $audit) use ($field, $value): void {
            $audit->setAttribute($field, $value);
        });
        $this->expectException(AuditFailure::class);
        AuditLog::factory()->create();
    }

    public function test_actor_snapshot_preserves_all_valid_username_prefixes(): void
    {
        foreach (['_admin', '.admin', '-admin'] as $username) {
            $audit = AuditLog::factory()->create(['actor_username_snapshot' => $username]);
            $this->assertSame($username, $audit->fresh()->actor_username_snapshot);
        }
    }
}
