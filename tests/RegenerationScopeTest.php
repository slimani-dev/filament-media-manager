<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Slimani\MediaManager\Livewire\MediaBrowser;
use Slimani\MediaManager\Models\File;
use Slimani\MediaManager\Pages\MediaManager;
use Slimani\MediaManager\Tests\TestCase;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

uses(TestCase::class);

beforeEach(function () {
    // Offset media ids from file ids: the command wants media ids.
    File::create(['name' => 'No media']);

    [$this->first, $this->second] = collect(['a', 'b'])->map(function (string $name) {
        $file = File::create(['name' => $name, 'mime_type' => 'image/jpeg']);
        $file->addMedia(UploadedFile::fake()->image("{$name}.jpg", 50, 50))->toMediaCollection('default');

        return $file;
    })->all();

    $this->regenerated = [];
    Event::listen(ConversionHasBeenCompletedEvent::class, function ($event) {
        $this->regenerated[] = $event->media->model_id;
    });
});

it('only regenerates the cropped file', function () {
    Livewire::test(MediaBrowser::class)
        ->call('saveManualCrop', $this->first->id, 'thumb', ['x' => 0, 'y' => 0, 'width' => 20, 'height' => 20]);

    expect(array_unique($this->regenerated))->toEqual([$this->first->id]);
});

it('only regenerates the selected files', function () {
    Livewire::test(MediaManager::class)
        ->set('selectedFileIds', [$this->second->id])
        ->callAction('regenerate_conversions', ['only_missing' => false, 'force' => true]);

    expect(array_unique($this->regenerated))->toEqual([$this->second->id]);
});

it('regenerates every file without a selection', function () {
    Livewire::test(MediaManager::class)
        ->callAction('regenerate_conversions', ['only_missing' => false, 'force' => true]);

    expect(array_values(array_unique($this->regenerated)))->toEqual([$this->first->id, $this->second->id]);
});
