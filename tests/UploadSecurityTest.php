<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Slimani\MediaManager\Livewire\MediaBrowser;
use Slimani\MediaManager\Models\File;
use Slimani\MediaManager\Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('media-library.disk_name', 'public');
    Storage::fake('public');
});

it('never leaves a rejected executable upload on the media disk', function () {
    Livewire::test(MediaBrowser::class)
        ->callAction('upload', ['files' => [UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;')]]);

    expect(Storage::disk('public')->allFiles())->toBe([])
        ->and(File::count())->toBe(0);
});

it('does not touch an existing file with the same name as an upload', function () {
    Storage::disk('public')->put('logo.txt', 'app asset');

    Livewire::test(MediaBrowser::class)
        ->callAction('upload', ['files' => [UploadedFile::fake()->createWithContent('logo.txt', 'uploaded')]]);

    expect(Storage::disk('public')->get('logo.txt'))->toBe('app asset')
        ->and(File::sole()->getFirstMedia('default')->file_name)->toBe('logo.txt');
});

it('keeps the metadata of an accepted upload', function () {
    Livewire::test(MediaBrowser::class)
        ->callAction('upload', ['files' => [UploadedFile::fake()->image('photo.jpg', 40, 30)]]);

    $file = File::sole();

    expect($file->name)->toBe('photo')
        ->and($file->extension)->toBe('jpg')
        ->and($file->mime_type)->toBe('image/jpeg')
        ->and($file->size)->toBeGreaterThan(0)
        ->and($file->getFirstMedia('default')->disk)->toBe('public');
});
