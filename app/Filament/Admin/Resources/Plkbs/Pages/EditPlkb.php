<?php

namespace App\Filament\Admin\Resources\Plkbs\Pages;

use App\Filament\Admin\Resources\Plkbs\PlkbResource;
use App\PlkbService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class EditPlkb extends EditRecord
{
    protected static string $resource = PlkbResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return app(PlkbService::class)->save($data, $record->getKey());
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())->mapWithKeys(fn (array $messages, string $field): array => ["data.$field" => $messages])->all());
        }
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label('Hapus')->using(function (Model $record): bool {
            app(PlkbService::class)->delete($record->getKey());

            return true;
        })];
    }
}
