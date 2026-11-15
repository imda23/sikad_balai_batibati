<?php

namespace App\Filament\Admin\Resources\Rws\Pages;

use App\Filament\Admin\Resources\Rws\RwResource;
use App\LocalAreaService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditRw extends EditRecord
{
    protected static string $resource = RwResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(LocalAreaService::class)->saveRw($data, $record->getKey());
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
