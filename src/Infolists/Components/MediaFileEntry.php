<?php

namespace Slimani\MediaManager\Infolists\Components;

use Filament\Infolists\Components\ImageEntry;
use Hugomyb\FilamentMediaAction\Actions\MediaAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Slimani\MediaManager\MediaManagerPlugin;
use Slimani\MediaManager\Models\File;

class MediaFileEntry extends ImageEntry
{
    protected string $view = 'media-manager::infolists.components.media-file-entry';

    protected string|\Closure|null $conversion = null;

    public function conversion(string|\Closure|null $name): static
    {
        $this->conversion = $name;

        return $this;
    }

    public function getConversion(): ?string
    {
        return $this->evaluate($this->conversion) ?? '';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->action(
            MediaAction::make('preview')
                ->slideOver()
                // The arguments come from the browser (or a link), so they only name one of this
                // entry's own files; the URL is always resolved on the server.
                ->media(function (array $arguments, MediaFileEntry $component): string {
                    $url = $component->getFileRecords()
                        ->first(fn (Model $file): bool => (string) $file->getKey() === (string) ($arguments['file'] ?? ''))
                        ?->getUrl();

                    abort_if(blank($url), 404);

                    return $url;
                }),
        );
    }

    public function getFileRecords(): Collection
    {
        $state = $this->getState();

        if (blank($state)) {
            return collect();
        }

        // If it's already a collection or array of models
        if ($state instanceof Collection) {
            return $state->filter(fn ($item) => $item instanceof File);
        }

        if ($state instanceof File) {
            return collect([$state]);
        }

        $ids = is_array($state) ? $state : [$state];

        // If the array contains models instead of IDs
        if (isset($ids[0]) && $ids[0] instanceof File) {
            return collect($ids);
        }

        // Ensure we only have numeric IDs
        $ids = array_filter($ids, fn ($id) => is_numeric($id));

        if (empty($ids)) {
            return collect();
        }

        /** @var MediaManagerPlugin $plugin */
        $plugin = filament('media-manager');
        $fileModel = $plugin->getFileModel();

        return $fileModel::whereIn('id', $ids)
            ->get()
            ->sortBy(fn ($file) => array_search((string) $file->id, array_map('strval', $ids)));
    }

    public function getFileRecord(): ?Model
    {
        return $this->getFileRecords()->first();
    }
}
