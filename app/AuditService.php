<?php

namespace App;

use App\Models\AuditLog;
use App\Models\Kader;
use App\Models\KeanggotaanPoktan;
use App\Models\KeanggotaanTpk;
use App\Models\KelompokKegiatan;
use App\Models\PenugasanKaderWilayah;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\Provinsi;
use App\Models\R1Pus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use SensitiveParameter;

class AuditService
{
    /** @param array<string, mixed>|null $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(Model $subject, string $action, #[SensitiveParameter] ?array $before, #[SensitiveParameter] ?array $after, #[SensitiveParameter] ?string $reason, ?User $actor = null, ?string $systemActor = null): AuditLog
    {
        try {
            $connection = $subject->getConnection();
            if (! $connection instanceof PinnedMySqlConnection || $connection->transactionLevel() < 1 || ! $connection->getPdo()->inTransaction() || ! $subject->exists || $subject->isDirty($subject->getKeyName())) {
                throw new AuditFailure;
            }
            if (! preg_match('/^[a-z][a-z0-9_.-]{0,99}$/D', $action)) {
                throw new AuditFailure;
            }
            $principal = auth('web')->user();
            $current = null;
            if ($actor !== null) {
                if ($systemActor !== null || ! $principal instanceof User || ! $actor->exists || $actor->isDirty($actor->getKeyName()) || $principal->isDirty($principal->getKeyName()) || $actor->getKey() !== $principal->getKey()) {
                    throw new AuditFailure;
                }
                $current = User::on($connection->getName())->whereKey($actor->getKey())->lockForUpdate()->first();
                if ($current === null || ! $current->status_aktif || ! in_array($current->role, ['admin', 'kader'], true)) {
                    throw new AuditFailure;
                }
                if ($current->role === 'kader') {
                    $ownPassword = $action === 'account.password_changed' && $subject instanceof User && $subject->getKey() === $current->getKey();
                    $ownReport = $action === 'r1_pus.submitted' && $subject instanceof R1Pus
                        && R1PusService::assignments($current, $connection->getName())->where('desa_kelurahan_kode', $subject->desa_kelurahan_kode)->exists();
                    if (! $ownPassword && ! $ownReport) {
                        throw new AuditFailure;
                    }
                }
            } elseif (! app()->runningInConsole() || $principal !== null || ! (
                ($subject instanceof User && $subject->role === 'admin' && in_array([$systemActor, $action], [['system:bootstrap', 'admin.initial_provisioned'], ['system:recovery', 'account.emergency_recovered']], true))
                || ($subject instanceof Provinsi && $systemActor === 'system:reference-import' && $action === 'wilayah.imported')
                || ($systemActor === 'system:import' && (($subject instanceof Plkb && in_array($action, ['plkb.created', 'plkb.updated'], true)) || ($subject instanceof PenugasanPlkb && $action === 'plkb.assignment_created')))
                || ($systemActor === 'system:import' && (($subject instanceof KelompokKegiatan && in_array($action, ['poktan.group_created', 'poktan.group_updated'], true)) || ($subject instanceof KeanggotaanPoktan && $action === 'poktan.membership_created')))
                || ($systemActor === 'system:import' && (($subject instanceof Kader && in_array($action, ['kader.created', 'kader.updated'], true)) || ($subject instanceof PenugasanKaderWilayah && $action === 'kader.assignment_created')))
            )) {
                throw new AuditFailure;
            }
            $audit = new AuditLog;
            $audit->setConnection($connection->getName());
            $context = array_replace($subject->getRawOriginal(), $subject->getAttributes());
            if ($subject instanceof PenugasanPlkb) {
                $identity = Plkb::on($connection->getName())->lockForUpdate()->findOrFail($subject->plkb_id);
                $context = array_replace($identity->only(['nik', 'no_hp', 'alamat']), $context);
            }
            if ($subject instanceof PenugasanKaderWilayah || $subject instanceof KeanggotaanPoktan || $subject instanceof KeanggotaanTpk) {
                $identity = Kader::on($connection->getName())->lockForUpdate()->findOrFail($subject->kader_id);
                $context = array_replace($identity->only(['nik', 'no_telepon', 'alamat_lengkap_tambahan']), $context);
            }
            if ($subject instanceof KeanggotaanPoktan) {
                $group = KelompokKegiatan::on($connection->getName())->lockForUpdate()->findOrFail($subject->kelompok_kegiatan_id);
                $context = array_replace($group->only(['no_hp_ketua', 'alamat_sekretariat']), $context);
            }
            $audit->fill([
                'user_id' => $current?->getKey(), 'actor_username_snapshot' => $current?->username ?? $systemActor,
                'aksi' => $action, 'nama_entitas' => $subject->getTable(), 'id_entitas' => (string) $subject->getKey(),
                'data_sebelum' => $before, 'data_sesudah' => $after, 'alasan' => $reason, 'created_at' => now(),
            ])->withRedactionContext($context);
            $pdo = $connection->getPdo();
            if (! $audit->save() || ! $audit->exists || $audit->getKey() === null || $connection->getPdo() !== $pdo || ! $pdo->inTransaction()) {
                throw new AuditFailure;
            }

            return $audit;
        } catch (\Throwable) {
            throw new AuditFailure;
        }
    }
}
