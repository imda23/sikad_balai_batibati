<?php

namespace App\Filament\Admin\Widgets;

use App\AccountAuthorization;
use App\Models\KelompokKegiatan;
use App\PoktanService;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\HtmlString;

class GroupChart extends ChartWidget
{
    protected string $view = 'filament.admin.group-chart';

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Jumlah kelompok aktif per jenis';

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return AccountAuthorization::isAdmin(auth()->user());
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        abort_unless(self::canView(), 403);
        $counts = KelompokKegiatan::where('status_aktif', true)->selectRaw('jenis_kelompok, COUNT(*) AS total')->groupBy('jenis_kelompok')->pluck('total', 'jenis_kelompok');

        return ['labels' => PoktanService::KINDS, 'datasets' => [['label' => 'Kelompok aktif', 'data' => array_map(fn (string $kind): int => (int) ($counts[$kind] ?? 0), PoktanService::KINDS), 'backgroundColor' => '#2369AF']]];
    }

    public function getChartAssistiveContent(): HtmlString
    {
        abort_unless(self::canView(), 403);

        $data = $this->getCachedData();
        $rows = '';
        foreach ($data['labels'] as $index => $kind) {
            $rows .= '<tr><th scope="row">'.e($kind).'</th><td>'.e($data['datasets'][0]['data'][$index]).'</td></tr>';
        }

        return new HtmlString('<table><caption>Jumlah kelompok aktif per jenis</caption><thead><tr><th>Jenis</th><th>Jumlah</th></tr></thead><tbody>'.$rows.'</tbody></table>');
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
