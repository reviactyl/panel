<?php

namespace App\Filament\Resources\Nests\Eggs\Pages;

use App\Exceptions\Model\DataValidationException;
use App\Exceptions\Service\InvalidFileUploadException;
use App\Filament\Resources\Nests\EggResource;
use App\Filament\Resources\Nests\NestResource;
use App\Models\Egg;
use App\Models\Nest;
use App\Services\Eggs\Sharing\EggExporterService;
use App\Services\Eggs\Sharing\EggUpdateImporterService;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class EditEgg extends EditRecord
{
    use HandlesEggImageUpload;

    protected static string $resource = EggResource::class;

    protected ?int $redirectNestId = null;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var Egg $egg */
        $egg = $this->record;
        $this->redirectNestId = $egg->nest_id;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('export')
                ->label(trans('admin/eggs.actions.export'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function () {
                    /** @var Egg $record */
                    $record = $this->record;
                    $json = app(EggExporterService::class)->handle($record->id);
                    $filename = trim(preg_replace('/\W/', '-', kebab_case($record->name)), '-');

                    return response()->streamDownload(function () use ($json) {
                        echo $json;
                    }, 'egg-'.$filename.'.json');
                }),
            Actions\Action::make('import')
                ->label(trans('admin/nests.actions.import'))
                ->icon('heroicon-o-arrow-up-tray')
                ->authorize(fn (): bool => EggResource::canEdit($this->getRecord()))
                ->schema([
                    FileUpload::make('file')
                        ->label(trans('admin/nests.import.file_label'))
                        ->extraAttributes([
                            'data-compatible-file-picker' => 'json',
                            'data-file-picker-select-error' => trans('generic.file-picker-select-error'),
                            'data-file-picker-read-error' => trans('generic.file-picker-read-error'),
                            'data-file-picker-fallback' => trans('generic.file-picker-fallback'),
                        ])
                        ->acceptedFileTypes(['application/json'])
                        ->required()
                        ->storeFiles(false),
                ])
                ->action(function (array $data): void {
                    /** @var TemporaryUploadedFile $file */
                    $file = $data['file'];
                    /** @var Egg $egg */
                    $egg = $this->getRecord();
                    try {
                        app(EggUpdateImporterService::class)->handle($egg, new UploadedFile(
                            $file->getRealPath(), $file->getClientOriginalName(), $file->getMimeType(), null, true
                        ));
                    } catch (InvalidFileUploadException|DataValidationException|\JsonException|ValidationException $exception) {
                        throw ValidationException::withMessages([
                            $this->getMountedActionSchema()->getStatePath().'.file' => $exception->getMessage(),
                        ]);
                    }

                    $this->clearEggImageUpload();
                    $this->fillForm();
                    Notification::make()->title(trans('admin/nests.eggs.notices.updated_via_import'))->success()->send();
                }),
            Actions\DeleteAction::make()
                ->successRedirectUrl(function (): string {
                    $nestId = $this->redirectNestId ?? Nest::query()->orderBy('id')->value('id');

                    if ($nestId !== null) {
                        return NestResource::getUrl('edit', ['record' => $nestId]);
                    }

                    return NestResource::getUrl('create');
                })
                ->before(function (Egg $record, Actions\DeleteAction $action): void {
                    $this->redirectNestId = $record->nest_id;

                    if ($record->servers()->count() > 0) {
                        Notification::make()
                            ->title(trans('admin/eggs.notices.cannot_delete'))
                            ->body(trans('admin/eggs.notices.cannot_delete_body', ['count' => $record->servers()->count()]))
                            ->danger()
                            ->send();

                        $action->cancel();
                    }

                    if (Egg::query()->where('config_from', $record->id)->exists()) {
                        Notification::make()
                            ->title(trans('admin/eggs.notices.cannot_delete'))
                            ->body(trans('exceptions.nest.egg.has_children'))
                            ->danger()
                            ->send();

                        $action->cancel();
                    }
                }),
        ];
    }
}
