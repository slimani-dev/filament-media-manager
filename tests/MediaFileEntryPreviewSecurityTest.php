<?php

use Livewire\Livewire;
use Slimani\MediaManager\Models\File;
use Slimani\MediaManager\Tests\Components\TestMediaFileEntryPage;
use Slimani\MediaManager\Tests\TestCase;

uses(TestCase::class);

function makePdf(string $name): File
{
    $file = File::create(['name' => $name, 'mime_type' => 'application/pdf', 'extension' => 'pdf']);
    $file->addMediaFromString('fake')->usingFileName("{$name}.pdf")->toMediaCollection('default');

    return $file;
}

it('previews a file of the entry', function () {
    $file = makePdf('contract');

    Livewire::test(TestMediaFileEntryPage::class, ['fileId' => $file->id])
        ->call('mountAction', 'preview', ['file' => $file->id], ['schemaComponent' => 'infolist.document'])
        ->assertSeeHtml('<iframe')
        ->assertSee('contract.pdf');
});

it('never previews a url sent by the browser', function () {
    $file = makePdf('contract');

    Livewire::test(TestMediaFileEntryPage::class, ['fileId' => $file->id])
        ->call('mountAction', 'preview', ['url' => 'javascript:alert(1)//x.pdf'], ['schemaComponent' => 'infolist.document'])
        ->assertNotFound();
});

it('does not preview a file that is not in the entry', function () {
    $file = makePdf('contract');
    $other = makePdf('secret');

    Livewire::test(TestMediaFileEntryPage::class, ['fileId' => $file->id])
        ->call('mountAction', 'preview', ['file' => $other->id], ['schemaComponent' => 'infolist.document'])
        ->assertNotFound();
});
