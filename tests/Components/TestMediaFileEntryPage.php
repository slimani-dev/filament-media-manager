<?php

namespace Slimani\MediaManager\Tests\Components;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;
use Slimani\MediaManager\Infolists\Components\MediaFileEntry;

class TestMediaFileEntryPage extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public int $fileId;

    public function boot(): void
    {
        // Filament renders partially after mounting an action; the tests need the whole component.
        \Livewire\store($this)->set('forceRender', true);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            MediaFileEntry::make('document')->state($this->fileId),
        ]);
    }

    public function render(): string
    {
        return '<div>{{ $this->infolist }}<x-filament-actions::modals /></div>';
    }
}
