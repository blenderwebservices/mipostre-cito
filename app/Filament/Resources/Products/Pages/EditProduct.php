<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        $ids = Product::orderBy('id')->pluck('id')->values();
        $index = $ids->search($this->record->id);
        $total = $ids->count();
        $position = $index !== false ? $index + 1 : 1;

        $prevId = ($index !== false && $index > 0) ? $ids[$index - 1] : null;
        $nextId = ($index !== false && $index < $total - 1) ? $ids[$index + 1] : null;

        return [
            Action::make('saveOdoo')
                ->label('Guardar')
                ->iconButton()
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->color('primary')
                ->tooltip('Guardar cambios')
                ->action(fn () => $this->save()),
            Action::make('discardOdoo')
                ->label('Deshacer')
                ->iconButton()
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->tooltip('Deshacer cambios')
                ->action(function (): void {
                    $this->fillForm();

                    Notification::make()
                        ->title('Cambios deshechos')
                        ->body('Se restauraron los valores guardados del producto.')
                        ->info()
                        ->send();
                }),
            Action::make('recordPosition')
                ->label("{$position} / {$total}")
                ->color('gray')
                ->disabled(),
            Action::make('previousRecord')
                ->label('Anterior')
                ->icon(Heroicon::OutlinedChevronLeft)
                ->color('gray')
                ->disabled(! $prevId)
                ->url(fn (): ?string => $prevId ? ProductResource::getUrl('edit', ['record' => $prevId]) : null),
            Action::make('nextRecord')
                ->label('Siguiente')
                ->icon(Heroicon::OutlinedChevronRight)
                ->iconPosition('after')
                ->color('gray')
                ->disabled(! $nextId)
                ->url(fn (): ?string => $nextId ? ProductResource::getUrl('edit', ['record' => $nextId]) : null),
            DeleteAction::make(),
        ];
    }
}
