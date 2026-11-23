<?php

namespace Tests\Feature;

use App\Models\Kader;
use App\Models\KelompokKegiatan;
use App\Models\Plkb;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoreIdentifierConstraintTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    #[DataProvider('invalidUsernames')]
    public function test_raw_insert_rejects_noncanonical_username(string $username, int $errorCode): void
    {
        $payload = User::factory()->raw(['username' => $username]);

        $this->assertDatabaseRejects(fn () => DB::table('users')->insert($payload), $errorCode);
        $this->assertDatabaseCount('users', 0);
    }

    #[DataProvider('invalidUsernames')]
    public function test_raw_update_rejects_noncanonical_username(string $username, int $errorCode): void
    {
        $user = User::factory()->create(['username' => 'synthetic_original']);

        $this->assertDatabaseRejects(fn () => DB::table('users')->where('id', $user->id)->update(['username' => $username]), $errorCode);
        $this->assertSame('synthetic_original', $user->fresh()->username);
    }

    /** @return array<string, array{string, int}> */
    public static function invalidUsernames(): array
    {
        return [
            'two characters' => ['ab', 3819],
            'empty' => ['', 3819],
            'uppercase stored value' => ['Synthetic', 3819],
            'edge spaces stored value' => [' synthetic ', 3819],
            'internal space' => ['syn thetic', 3819],
            'forbidden punctuation' => ['synthetic@', 3819],
            'thirty one characters' => [str_repeat('a', 31), 1406],
        ];
    }

    #[DataProvider('invalidDomainIdentifiers')]
    public function test_raw_insert_rejects_invalid_domain_identifier(string $modelClass, string $field, string $value): void
    {
        $payload = $modelClass::factory()->raw([$field => $value]);
        $table = (new $modelClass)->getTable();

        $this->assertDatabaseRejects(fn () => DB::table($table)->insert($payload), 3819);
        $this->assertDatabaseCount($table, 0);
    }

    #[DataProvider('invalidDomainIdentifiers')]
    public function test_raw_update_rejects_invalid_domain_identifier(string $modelClass, string $field, string $value): void
    {
        $model = $modelClass::factory()->create();
        $original = $model->getAttribute($field);

        $this->assertDatabaseRejects(fn () => DB::table($model->getTable())->where('id', $model->getKey())->update([$field => $value]), 3819);
        $this->assertSame($original, $model->fresh()->getAttribute($field));
    }

    /** @return array<string, array{class-string<Model>, string, string}> */
    public static function invalidDomainIdentifiers(): array
    {
        return [
            'kader short nik' => [Kader::class, 'nik', '000000000000001'],
            'kader alphabetic nik' => [Kader::class, 'nik', '000000000000000x'],
            'plkb short nik' => [Plkb::class, 'nik', '000000000000001'],
            'plkb alphabetic nik' => [Plkb::class, 'nik', '000000000000000x'],
            'empty nip' => [Plkb::class, 'nip', ''],
            'whitespace nip' => [Plkb::class, 'nip', " \t "],
            'empty siga' => [KelompokKegiatan::class, 'kode_kelompok', ''],
            'whitespace siga' => [KelompokKegiatan::class, 'kode_kelompok', " \t "],
        ];
    }

    #[DataProvider('validUsernames')]
    public function test_raw_insert_accepts_canonical_boundary_username(string $username): void
    {
        $payload = User::factory()->raw(['username' => $username]);

        DB::table('users')->insert($payload);

        $this->assertSame($username, DB::table('users')->value('username'));
    }

    /** @return array<string, array{string}> */
    public static function validUsernames(): array
    {
        return [
            'three characters and punctuation' => ['._-'],
            'thirty characters' => [str_repeat('a', 30)],
        ];
    }

    private function assertDatabaseRejects(Closure $operation, int $errorCode): void
    {
        try {
            $operation();
        } catch (QueryException $exception) {
            $this->assertSame($errorCode, $exception->errorInfo[1]);

            return;
        }

        $this->fail('The database accepted an invalid identifier.');
    }
}
