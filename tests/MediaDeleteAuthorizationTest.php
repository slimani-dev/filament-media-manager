<?php

namespace Slimani\MediaManager\Tests;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Slimani\MediaManager\Livewire\MediaBrowser;
use Slimani\MediaManager\Models\File;
use Slimani\MediaManager\Models\Folder;
use Slimani\MediaManager\Tests\Models\User;

uses(TestCase::class);

/**
 * Only lets users delete files they uploaded, and no folders.
 */
class OwnFilesOnlyPolicy
{
    public function delete(User $user, File|Folder $item): bool
    {
        return $item instanceof File && (int) $item->uploaded_by_user_id === (int) $user->getKey();
    }
}

/**
 * Lets users delete anything whose name does not start with "Protected".
 */
class UnprotectedOnlyPolicy
{
    public function delete(User $user, File|Folder $item): bool
    {
        return ! str_starts_with($item->name, 'Protected');
    }
}

beforeEach(function () {
    $this->user = User::create(['name' => 'Writer', 'email' => 'writer@example.com', 'password' => 'secret']);
    $this->actingAs($this->user);
});

it('deletes as before when the app registers no policy', function () {
    $file = File::create(['name' => 'Anyone', 'uploaded_by_user_id' => 999]);

    Livewire::test(MediaBrowser::class)->call('deleteFile', $file->id);

    expect(File::find($file->id))->toBeNull();
});

it('asks the registered policy before deleting a file', function () {
    Gate::policy(File::class, OwnFilesOnlyPolicy::class);
    $own = File::create(['name' => 'Mine', 'uploaded_by_user_id' => $this->user->id]);
    $other = File::create(['name' => 'Theirs', 'uploaded_by_user_id' => 999]);

    Livewire::test(MediaBrowser::class)
        ->call('deleteFile', $other->id)
        ->assertNotified()
        ->call('deleteFile', $own->id);

    expect(File::find($other->id))->not->toBeNull()
        ->and(File::find($own->id))->toBeNull();
});

it('skips the selected items the user may not delete', function () {
    Gate::policy(File::class, OwnFilesOnlyPolicy::class);
    Gate::policy(Folder::class, OwnFilesOnlyPolicy::class);
    $own = File::create(['name' => 'Mine', 'uploaded_by_user_id' => $this->user->id]);
    $other = File::create(['name' => 'Theirs', 'uploaded_by_user_id' => 999]);
    $folder = Folder::create(['name' => 'Shared']);

    Livewire::test(MediaBrowser::class)
        ->set('selectedItems', ["file-{$own->id}", "file-{$other->id}", "folder-{$folder->id}"])
        ->call('deleteSelectedItems');

    expect(File::find($own->id))->toBeNull()
        ->and(File::find($other->id))->not->toBeNull()
        ->and(Folder::find($folder->id))->not->toBeNull();
});

it('hides bulk delete when nothing selected can be deleted', function () {
    Gate::policy(File::class, OwnFilesOnlyPolicy::class);
    $other = File::create(['name' => 'Theirs', 'uploaded_by_user_id' => 999]);

    Livewire::test(MediaBrowser::class)
        ->set('selectedItems', ["file-{$other->id}"])
        ->assertActionHidden('bulkDelete');
});

it('keeps a folder and everything in it when a nested file may not be deleted', function () {
    Gate::policy(File::class, UnprotectedOnlyPolicy::class);
    Gate::policy(Folder::class, UnprotectedOnlyPolicy::class);
    $parent = Folder::create(['name' => 'Parent']);
    $child = Folder::create(['name' => 'Child', 'parent_id' => $parent->id]);
    $sibling = File::create(['name' => 'Sibling', 'folder_id' => $parent->id]);
    $protected = File::create(['name' => 'Protected file', 'folder_id' => $child->id]);
    $outside = File::create(['name' => 'Outside']);

    Livewire::test(MediaBrowser::class)
        ->set('selectedItems', ["folder-{$parent->id}", "file-{$outside->id}"])
        ->call('deleteSelectedItems')
        ->assertNotified(trans_choice('media-manager::media-manager.messages.delete_not_allowed', 1, ['count' => 1]));

    expect(Folder::find($parent->id))->not->toBeNull()
        ->and(Folder::find($child->id))->not->toBeNull()
        ->and(File::find($sibling->id))->not->toBeNull()
        ->and(File::find($protected->id))->not->toBeNull()
        ->and(File::find($outside->id))->toBeNull();
});

it('keeps a folder when a nested folder may not be deleted', function () {
    Gate::policy(Folder::class, UnprotectedOnlyPolicy::class);
    $parent = Folder::create(['name' => 'Parent']);
    $protected = Folder::create(['name' => 'Protected folder', 'parent_id' => $parent->id]);
    $file = File::create(['name' => 'Inside', 'folder_id' => $protected->id]);

    Livewire::test(MediaBrowser::class)
        ->set('selectedItems', ["folder-{$parent->id}"])
        ->call('deleteSelectedItems');

    expect(Folder::find($parent->id))->not->toBeNull()
        ->and(Folder::find($protected->id))->not->toBeNull()
        ->and(File::find($file->id))->not->toBeNull();
});

it('deletes a folder and its contents when the policies allow all of it', function () {
    Gate::policy(File::class, UnprotectedOnlyPolicy::class);
    Gate::policy(Folder::class, UnprotectedOnlyPolicy::class);
    $parent = Folder::create(['name' => 'Parent']);
    $child = Folder::create(['name' => 'Child', 'parent_id' => $parent->id]);
    $file = File::create(['name' => 'Inside', 'folder_id' => $child->id]);

    Livewire::test(MediaBrowser::class)
        ->set('selectedItems', ["folder-{$parent->id}"])
        ->call('deleteSelectedItems');

    expect(Folder::find($parent->id))->toBeNull()
        ->and(Folder::find($child->id))->toBeNull()
        ->and(File::find($file->id))->toBeNull();
});
