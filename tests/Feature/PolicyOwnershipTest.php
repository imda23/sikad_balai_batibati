<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\Provinsi;
use App\Models\Rt;
use App\Models\Rw;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

use function Filament\get_authorization_response;

class PolicyOwnershipTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
    }

    #[DataProvider('ownedModels')]
    public function test_kader_reads_only_own_record_and_scope_excludes_other_records(string $model): void
    {
        $actor = $this->account('kader');
        $own = $model === Kader::class ? $actor->kader : $model::factory()->for($actor->kader, 'kader')->create();
        $other = $model::factory()->create();
        $this->actingAs($actor, 'web');

        $this->assertTrue(Gate::forUser($actor)->allows('view', $own));
        $this->assertFalse(get_authorization_response('view', $other)->allowed());
        $this->assertSame([$own->id], $model::query()->visibleTo($actor)->pluck('id')->all());
        $this->assertSame(2, $model::query()->count());
    }

    /** @return array<string, array{class-string<Model>}> */
    public static function ownedModels(): array
    {
        return ['identity' => [Kader::class], 'wilayah history' => [PenugasanKaderWilayah::class], 'poktan history' => [KeanggotaanPoktan::class]];
    }

    #[DataProvider('ownedModels')]
    public function test_ownership_scope_fails_closed_for_guest_inactive_and_disabled_flag(string $model): void
    {
        $actor = $this->account('kader');
        $model::factory()->create();

        $this->assertSame([], $model::query()->visibleTo(null)->pluck('id')->all());
        DB::table('users')->where('id', $actor->id)->update(['status_aktif' => false]);
        $this->assertSame([], $model::query()->visibleTo($actor)->pluck('id')->all());
        DB::table('users')->where('id', $actor->id)->update(['status_aktif' => true]);
        config(['balai.kader_panel_enabled' => false]);
        $this->assertSame([], $model::query()->visibleTo($actor)->pluck('id')->all());
    }

    #[DataProvider('ownedModels')]
    public function test_admin_scope_allows_all_records_without_a_global_scope(string $model): void
    {
        $admin = $this->account('admin');
        $records = $model::factory()->count(2)->create();
        config(['balai.kader_panel_enabled' => false]);

        $this->assertSame($records->modelKeys(), $model::query()->visibleTo($admin)->orderBy('id')->pluck('id')->all());
        $this->assertSame(2, $model::query()->count());
    }

    public function test_actor_memory_role_and_kader_id_cannot_expand_ownership(): void
    {
        $actor = $this->account('kader');
        $ownId = $actor->kader_id;
        $other = Kader::factory()->create();
        $actor->forceFill(['role' => 'admin', 'kader_id' => $other->id]);
        $this->actingAs($actor, 'web');

        $this->assertSame([$ownId], Kader::query()->visibleTo($actor)->pluck('id')->all());
        $this->assertFalse(get_authorization_response('view', $other)->allowed());
        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', AuditLog::class));
    }

    public function test_actor_id_mutation_and_deleted_account_cannot_authorize_or_query(): void
    {
        $actor = $this->account('kader');
        $admin = $this->account('admin');
        $originalId = $actor->id;
        $actor->forceFill(['id' => $admin->id]);

        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', Kader::class));
        $this->assertSame([], Kader::query()->visibleTo($actor)->pluck('id')->all());
        $actor->forceFill(['id' => $originalId]);
        DB::table('users')->where('id', $originalId)->delete();
        $this->assertFalse(Gate::forUser($actor)->allows('view', $actor->kader));
        $this->assertSame([], Kader::query()->visibleTo($actor)->pluck('id')->all());
    }

    #[DataProvider('ownedHistoryModels')]
    public function test_forged_history_owner_does_not_override_database_owner(string $model): void
    {
        $actor = $this->account('kader');
        $other = $model::factory()->create();
        $originalOwner = $other->kader_id;
        $other->forceFill(['kader_id' => $actor->kader_id]);
        $this->actingAs($actor, 'web');

        $this->assertFalse(get_authorization_response('view', $other)->allowed());
        $this->assertSame($originalOwner, $other->fresh()->kader_id);
    }

    /** @return array<string, array{class-string<Model>}> */
    public static function ownedHistoryModels(): array
    {
        return ['wilayah' => [PenugasanKaderWilayah::class], 'poktan' => [KeanggotaanPoktan::class]];
    }

    #[DataProvider('maintenanceModels')]
    public function test_admin_can_create_update_and_delete_unused_maintenance_record(string $model): void
    {
        $admin = $this->account('admin');
        $record = $model::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('create', $model));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $record));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $record));
    }

    /** @return array<string, array{class-string<Model>}> */
    public static function maintenanceModels(): array
    {
        return ['rw' => [Rw::class], 'rt' => [Rt::class], 'plkb' => [Plkb::class], 'kader' => [Kader::class], 'group' => [KelompokKegiatan::class]];
    }

    #[DataProvider('dependencies')]
    public function test_admin_cannot_delete_parent_with_any_protected_dependency(string $dependency): void
    {
        $admin = $this->account('admin');
        $parent = match ($dependency) {
            'rw rt' => Rt::factory()->create()->rw,
            'rw group' => $this->groupWithRw()->rw,
            'rt group' => $this->groupWithRt()->rt,
            'rw cancelled history' => PenugasanKaderWilayah::factory()->subPpkbd()->cancelled()->create()->rw,
            'plkb cancelled history' => PenugasanPlkb::factory()->cancelled()->create()->plkb,
            'kader cancelled history' => PenugasanKaderWilayah::factory()->cancelled()->create()->kader,
            'kader ended membership' => KeanggotaanPoktan::factory()->ended()->create()->kader,
            'group cancelled membership' => KeanggotaanPoktan::factory()->cancelled()->create()->kelompokKegiatan,
            'kader inactive account' => User::factory()->forKader()->create()->kader,
        };
        $this->actingAs($admin, 'web');

        $this->assertFalse(get_authorization_response('delete', $parent)->allowed());
        $this->assertModelExists($parent);
    }

    /** @return array<string, array{string}> */
    public static function dependencies(): array
    {
        $cases = [];
        foreach (['rw rt', 'rw group', 'rt group', 'rw cancelled history', 'plkb cancelled history', 'kader cancelled history', 'kader ended membership', 'group cancelled membership', 'kader inactive account'] as $dependency) {
            $cases[$dependency] = [$dependency];
        }

        return $cases;
    }

    public function test_user_permissions_distinguish_self_kader_and_other_admin(): void
    {
        $admin = $this->account('admin');
        $otherAdmin = $this->account('admin');
        $kader = $this->account('kader');
        $otherKader = $this->account('kader');

        $this->assertTrue(Gate::forUser($admin)->allows('view', $admin));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $kader));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $kader));
        $this->assertFalse(Gate::forUser($admin)->allows('update', $otherAdmin));
        $this->assertFalse(Gate::forUser($admin)->allows('view', $otherAdmin));
        $this->assertTrue(Gate::forUser($kader)->allows('view', $kader));
        $this->assertFalse(Gate::forUser($kader)->allows('view', $otherKader));
        $this->assertTrue(Gate::forUser($kader)->allows('changePassword', $kader));
        $this->assertFalse(Gate::forUser($admin)->allows('changePassword', $kader));
        $this->assertFalse(Gate::forUser($kader)->allows('update', $kader));
        $this->assertFalse(Gate::forUser($admin)->allows('changeRole', $kader));
    }

    public function test_admin_cannot_manage_a_user_that_became_admin_after_loading(): void
    {
        $admin = $this->account('admin');
        $target = $this->account('kader');
        DB::table('users')->where('id', $target->id)->update(['role' => 'admin', 'kader_id' => null]);
        $this->actingAs($admin, 'web');

        $this->assertFalse(get_authorization_response('update', $target)->allowed());
        $this->assertSame('kader', $target->role);
        $this->assertSame('admin', $target->fresh()->role);
    }

    public function test_kader_account_permission_requires_admin_and_an_unclaimed_identity(): void
    {
        $admin = $this->account('admin');
        $kader = $this->account('kader');
        $unclaimed = Kader::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('createKaderAccount', [User::class, $unclaimed]));
        $this->assertFalse(Gate::forUser($admin)->allows('createKaderAccount', [User::class, $kader->kader]));
        $this->assertFalse(Gate::forUser($kader)->allows('createKaderAccount', [User::class, $unclaimed]));
        $this->assertFalse(Gate::forUser($admin)->allows('create', User::class));
        $this->assertNull($unclaimed->fresh()->user);
    }

    public function test_stale_actor_role_and_status_are_rechecked_by_policies(): void
    {
        $actor = $this->account('kader');
        DB::table('users')->where('id', $actor->id)->update(['role' => 'admin', 'kader_id' => null]);

        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', AuditLog::class));
        DB::table('users')->where('id', $actor->id)->update(['status_aktif' => false]);
        $this->actingAs($actor, 'web');
        $this->assertFalse(get_authorization_response('viewAny', AuditLog::class)->allowed());
    }

    public function test_target_key_mutation_deleted_record_and_internal_methods_fail_closed(): void
    {
        $admin = $this->account('admin');
        $first = Kader::factory()->create();
        $other = Kader::factory()->create();
        $first->forceFill(['id' => $other->id]);
        $this->actingAs($admin, 'web');

        $this->assertFalse(get_authorization_response('view', $first)->allowed());
        DB::table('kader')->where('id', $other->id)->delete();
        $this->assertFalse(get_authorization_response('view', $other)->allowed());
        $this->assertFalse(get_authorization_response('recordQuery', $first)->allowed());
    }

    #[DataProvider('restrictedModels')]
    public function test_admin_does_not_receive_unrequested_bulk_restore_force_delete_or_reorder_rights(string $model): void
    {
        $admin = $this->account('admin');
        $this->actingAs($admin, 'web');

        foreach (['deleteAny', 'restoreAny', 'forceDeleteAny', 'reorder'] as $ability) {
            $this->assertFalse(get_authorization_response($ability, $model)->allowed());
        }
    }

    /** @return array<string, array{class-string<Model>}> */
    public static function restrictedModels(): array
    {
        return ['reference' => [Provinsi::class], 'maintenance' => [Plkb::class], 'kader' => [Kader::class], 'history' => [PenugasanKaderWilayah::class], 'user' => [User::class], 'audit' => [AuditLog::class]];
    }

    #[DataProvider('namedGateDenials')]
    public function test_named_gate_denial_is_not_converted_to_filament_permission(string $role, string $decision): void
    {
        $actor = $this->account($role);
        Gate::define('namedCheckpoint', static function (User $user, string $model) use ($decision): bool|Response|null {
            return match ($decision) {
                'false' => false,
                'response' => Response::deny('Synthetic denied operation.'),
                'null' => null,
            };
        });
        $this->actingAs($actor, 'web');

        $this->assertFalse(Gate::forUser($actor)->allows('namedCheckpoint', Kader::class));
        $this->assertFalse(get_authorization_response('namedCheckpoint', Kader::class)->allowed());
    }

    /** @return array<string, array{string, string}> */
    public static function namedGateDenials(): array
    {
        $cases = [];
        foreach (['admin', 'kader'] as $role) {
            foreach (['false', 'response', 'null'] as $decision) {
                $cases[$role.' '.$decision] = [$role, $decision];
            }
        }

        return $cases;
    }

    public function test_allowed_named_gate_runs_for_each_laravel_and_filament_check(): void
    {
        $actor = $this->account('admin');
        $calls = 0;
        Gate::define('namedPositiveCheckpoint', static function (User $user, string $model) use (&$calls): bool {
            $calls++;

            return $model === Kader::class;
        });
        $this->actingAs($actor, 'web');

        $this->assertTrue(Gate::forUser($actor)->allows('namedPositiveCheckpoint', Kader::class));
        $this->assertTrue(get_authorization_response('namedPositiveCheckpoint', Kader::class)->allowed());
        $this->assertSame(2, $calls);
    }

    public function test_named_gate_does_not_override_a_model_policy_denial(): void
    {
        $actor = $this->account('admin');
        $audit = AuditLog::factory()->create();
        $calls = 0;
        Gate::define('delete', static function (User $user, Model $model) use (&$calls): bool {
            $calls++;

            return true;
        });
        $this->actingAs($actor, 'web');

        $this->assertFalse(Gate::forUser($actor)->allows('delete', $audit));
        $this->assertFalse(get_authorization_response('delete', $audit)->allowed());
        $this->assertSame(0, $calls);
    }

    public function test_inactive_actor_does_not_run_a_registered_named_gate(): void
    {
        $actor = $this->account('admin');
        DB::table('users')->where('id', $actor->id)->update(['status_aktif' => false]);
        $calls = 0;
        Gate::define('inactiveNamedCheckpoint', static function (User $user) use (&$calls): bool {
            $calls++;

            return true;
        });
        $this->actingAs($actor, 'web');

        $this->assertFalse(get_authorization_response('inactiveNamedCheckpoint', Kader::class)->allowed());
        $this->assertSame(0, $calls);
    }

    public function test_named_gate_class_callback_denial_is_preserved(): void
    {
        $actor = $this->account('admin');
        Gate::define('classNamedCheckpoint', PolicyNamedGateFixture::class.'@check');
        $this->actingAs($actor, 'web');

        $this->assertFalse(Gate::forUser($actor)->allows('classNamedCheckpoint', Kader::class));
        $this->assertFalse(get_authorization_response('classNamedCheckpoint', Kader::class)->allowed());
    }

    private function account(string $role): User
    {
        config(['balai.kader_panel_enabled' => true]);
        $factory = User::factory();
        if ($role === 'kader') {
            $factory = $factory->forKader();
        }

        return $factory->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
    }

    private function groupWithRw(): KelompokKegiatan
    {
        $rw = Rw::factory()->create();

        return KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $rw->desa_kelurahan_kode, 'rw_id' => $rw->id]);
    }

    private function groupWithRt(): KelompokKegiatan
    {
        $rt = Rt::factory()->create();

        return KelompokKegiatan::factory()->create(['desa_kelurahan_kode' => $rt->rw->desa_kelurahan_kode, 'rw_id' => $rt->rw_id, 'rt_id' => $rt->id]);
    }
}

class PolicyNamedGateFixture
{
    public function check(User $user, string $model): Response
    {
        return Response::deny('Synthetic named gate denial.');
    }
}
