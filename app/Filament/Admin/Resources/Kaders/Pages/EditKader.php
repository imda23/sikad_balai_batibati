<?php

namespace App\Filament\Admin\Resources\Kaders\Pages;

use App\Filament\Admin\Resources\Kaders\KaderResource;
use App\KaderService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditKader extends EditRecord
{
    protected static string $resource = KaderResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(KaderService::class)->save($data, $record->getKey(), deriveDomicile: true);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label('Hapus')->using(function (Model $record): bool {
            app(KaderService::class)->delete($record->getKey());

            return true;
        })];
    }
}
