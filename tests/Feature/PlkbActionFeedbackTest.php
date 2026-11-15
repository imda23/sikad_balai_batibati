<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\PenugasanPlkbs\Pages\ListPenugasanPlkbs;
use App\Models\AuditLog;
use App\Models\DesaKelurahan;
use App\Models\PenugasanPlkb;
use App\Models\Plkb;
use App\Models\User;
use App\PlkbService;
use App\SessionOnlyGuard;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class PlkbActionFeedbackTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();
        config(['audit.hmac_key' => 'base64:'.base64_encode(str_repeat('s', 32)), 'audit.key_version' => 'synthetic-v1']);
    }

    protected function beforeTruncatingDatabase(): void
    {
        $this->assertTrue($this->app->environment('testing'));
        $this->assertSame('db_sikad_balai_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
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

    private function signIn(): DesaKelurahan
    {
        $user = User::factory()->create(['status_aktif' => true, 'wajib_ganti_password' => false]);
        $this->actingAs($user);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->withSession([SessionOnlyGuard::ACTIVITY_KEY => now()->getTimestamp(), 'password_hash_web' => auth()->guard('web')->hashPasswordForCookie($user->password)]);
        $village = DesaKelurahan::factory()->create();
        config(['balai.kecamatan_kode' => $village->kecamatan_kode]);

        return $village;
    }

    public function test_ending_before_start_displays_an_error_on_the_dialog_date_field(): void
    {
        $village = $this->signIn();
        $plkb = Plkb::factory()->create();
        $assignment = PenugasanPlkb::factory()->create(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode]);
        Livewire::test(ListPenugasanPlkbs::class)->callAction(TestAction::make('end')->table($assignment), ['tanggal_berakhir' => '2024-12-31', 'alasan_berakhir' => 'Selesai'])->assertHasActionErrors(['tanggal_berakhir']);
        $this->assertNull($assignment->fresh()->tanggal_berakhir);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_stale_cancellation_dialog_displays_a_readable_conflict_notification(): void
    {
        $village = $this->signIn();
        $plkb = Plkb::factory()->create();
        $assignment = PenugasanPlkb::factory()->create(['plkb_id' => $plkb->id, 'desa_kelurahan_kode' => $village->kode]);
        $page = Livewire::test(ListPenugasanPlkbs::class)->mountAction(TestAction::make('cancel')->table($assignment));
        app(PlkbService::class)->cancel($assignment->id, 'Entri keliru');
        $page->setActionData(['alasan_pembatalan' => 'Ulang'])->call('callMountedAction')->assertNotified('Penugasan sudah dibatalkan.');
        $this->assertSame(1, AuditLog::count());
        $this->assertSame('Entri keliru', $assignment->fresh()->alasan_pembatalan);
    }
}
