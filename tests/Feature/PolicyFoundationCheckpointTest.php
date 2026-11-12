<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\KabupatenKota;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\Kecamatan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\Provinsi;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

use function Filament\get_authorization_response;

class PolicyFoundationCheckpointTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    #[DataProvider('coreModels')]
    public function test_each_core_model_has_an_explicit_policy(string $model): void
    {
        $this->assertNotNull(Gate::getPolicyFor($model));
    }

    /** @return array<string, array{class-string<Model>}> */
    public static function coreModels(): array
    {
        return [
            'provinsi' => [Provinsi::class], 'kabupaten' => [KabupatenKota::class],
            'kecamatan' => [Kecamatan::class], 'desa' => [DesaKelurahan::class],
            'rw' => [Rw::class], 'rt' => [Rt::class], 'plkb' => [Plkb::class],
            'penugasan plkb' => [PenugasanPlkb::class], 'kader' => [Kader::class],
            'penugasan kader' => [PenugasanKaderWilayah::class],
            'kelompok' => [KelompokKegiatan::class], 'keanggotaan' => [KeanggotaanPoktan::class],
            'user' => [User::class], 'audit' => [AuditLog::class],
        ];
    }

    #[DataProvider('deniedFilamentOperations')]
    public function test_filament_authorization_denies_forbidden_operations(string $role, string $model, string $ability, bool $record): void
    {
        $actor = $this->account($role);
        $subject = $record ? $model::factory()->create() : $model;
        config(['balai.kader_panel_enabled' => true]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($actor, 'web');

        $this->assertFalse(get_authorization_response($ability, $subject)->allowed());
    }

    /** @return array<string, array{string, class-string<Model>, string, bool}> */
    public static function deniedFilamentOperations(): array
    {
        return [
            'kader create identity' => ['kader', Kader::class, 'create', false],
            'kader list master identities' => ['kader', Kader::class, 'viewAny', false],
            'kader update identity' => ['kader', Kader::class, 'update', true],
            'kader delete identity' => ['kader', Kader::class, 'delete', true],
            'kader view plkb' => ['kader', Plkb::class, 'view', true],
            'kader audit list' => ['kader', AuditLog::class, 'viewAny', false],
            'admin create audit via UI' => ['admin', AuditLog::class, 'create', false],
            'admin update audit' => ['admin', AuditLog::class, 'update', true],
            'admin delete audit' => ['admin', AuditLog::class, 'delete', true],
            'admin create national reference' => ['admin', Provinsi::class, 'create', false],
            'admin update national reference' => ['admin', Provinsi::class, 'update', true],
            'admin delete national reference' => ['admin', Provinsi::class, 'delete', true],
            'admin generic create account' => ['admin', User::class, 'create', false],
            'admin update another admin' => ['admin', User::class, 'update', true],
            'admin delete account' => ['admin', User::class, 'delete', true],
            'admin delete assignment history' => ['admin', PenugasanPlkb::class, 'delete', true],
            'admin unknown ability' => ['admin', Kader::class, 'unregisteredAbility', true],
            'kader unknown ability' => ['kader', Kader::class, 'unregisteredAbility', true],
        ];
    }

    public function test_kader_cannot_read_another_identity(): void
    {
        $actor = $this->account('kader');
        $other = Kader::factory()->create();
        config(['balai.kader_panel_enabled' => true]);
        $this->actingAs($actor, 'web');

        $this->assertFalse(get_authorization_response('view', $other)->allowed());
        $this->assertSame($actor->kader_id, $actor->fresh()->kader_id);
    }

    public function test_kader_can_read_own_identity_when_flag_is_enabled(): void
    {
        $actor = $this->account('kader');
        config(['balai.kader_panel_enabled' => true]);
        $this->actingAs($actor, 'web');

        $this->assertTrue(get_authorization_response('view', $actor->kader)->allowed());
    }

    public function test_kader_cannot_read_own_identity_when_flag_is_disabled(): void
    {
        $actor = $this->account('kader');
        config(['balai.kader_panel_enabled' => false]);
        $this->actingAs($actor, 'web');

        $this->assertFalse(get_authorization_response('view', $actor->kader)->allowed());
    }

    public function test_inactive_admin_does_not_gain_model_read_access(): void
    {
        $actor = User::factory()->create(['status_aktif' => false]);
        $this->actingAs($actor, 'web');

        $this->assertFalse(get_authorization_response('viewAny', Kader::class)->allowed());
    }

    public function test_guest_does_not_gain_filament_model_access(): void
    {
        $this->assertFalse(get_authorization_response('viewAny', Kader::class)->allowed());
    }

    public function test_missing_model_policy_does_not_allow_unknown_operations(): void
    {
        $this->actingAs($this->account('admin'), 'web');

        $this->assertFalse(get_authorization_response('viewAny', PolicylessCheckpointModel::class)->allowed());
    }

    #[DataProvider('adminReadModels')]
    public function test_active_admin_has_explicit_gate_permission_to_read_master_data(string $model): void
    {
        $actor = $this->account('admin');

        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', $model));
    }

    /** @return array<string, array{class-string<Model>}> */
    public static function adminReadModels(): array
    {
        return ['kader' => [Kader::class], 'plkb' => [Plkb::class], 'kelompok' => [KelompokKegiatan::class], 'wilayah' => [Provinsi::class], 'audit' => [AuditLog::class]];
    }

    public function test_laravel_gate_already_denies_a_kader_update_without_policy(): void
    {
        $actor = $this->account('kader');
        config(['balai.kader_panel_enabled' => true]);

        $this->assertFalse(Gate::forUser($actor)->allows('update', $actor->kader));
    }

    private function account(string $role): User
    {
        $factory = User::factory();
        if ($role === 'kader') {
            $factory = $factory->forKader();
        }

        return $factory->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
    }
}

class PolicylessCheckpointModel extends Model {}
