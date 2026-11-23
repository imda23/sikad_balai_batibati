<?php

namespace App\Filament\Admin\Resources\Rts\Pages;

use App\Filament\Admin\Pages\DataWilayah;
use App\Filament\Admin\Resources\Rts\RtResource;
use App\LocalAreaService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditRt extends EditRecord
{
    protected static string $resource = RtResource::class;

    protected function getRedirectUrl(): string
    {
        return DataWilayah::getUrl(['desa' => $this->record->rw->desa_kelurahan_kode]);
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(LocalAreaService::class)->saveRt($data, $record->getKey());
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label('Hapus')->using(function (Model $record): bool {
            app(LocalAreaService::class)->delete($record);

            return true;
        })];
    }
}
