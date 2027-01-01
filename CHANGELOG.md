# Changelog

All notable changes to `filament-media-manager` will be documented in this file.

## v0.17.5 - 2027-01-01

### Security
- **Folder deletion bypassed the delete policies of its contents**: When the app registers a policy for the file or folder model, deleting a folder only asked it about that folder, then deleted every file and subfolder inside, including ones the user may not delete. Everything in the folder is now checked first, and the folder is kept whole if any of it may not be deleted. Apps without such a policy are not affected. Reported by Ugur Celik ([@ucsurf](https://github.com/ucsurf)).

## v0.17.4 - 2026-12-31

### Security
- **Cross-site scripting and server-side requests through `MediaFileEntry` previews**: The preview action displayed whatever URL the browser (or a crafted link to a page containing the entry) passed to it, so a `javascript:` URL could run in the visitor's session, and the server could be made to request arbitrary URLs. The action now only accepts one of the entry's own files. If you published `media-file-entry.blade.php`, publish it again.
- **Uploads no longer touch the root of the media disk**: The upload action first stored files on the media disk under their original name. A rejected file such as `shell.php` stayed there, publicly reachable on a public disk, and an upload could overwrite and then remove an existing file with the same name. Uploads now stay in Livewire's temporary storage until the media library accepts them.
- **Conversion regeneration stays in scope**: Saving or removing a crop, or regenerating selected files, regenerated every file, including other tenants' files. Only the targeted files, or the current tenant's, are regenerated now.

### Fixed
- **Missing conversions**: Images whose `thumb` or `preview` was never generated show the original instead of a broken image (thanks @aymanalhattami, #22).
- **Disabled Blade Icons components**: Views no longer use `<x-heroicon-*>`, which failed with "Unable to locate a class or view for component" when an app disables them (#20).
- **Accepted file types**: Types containing special characters, such as `image/svg+xml`, are matched correctly.
- **Filament 5.12 compatibility**: `RepeatableEntry` with `table()` called an internal Filament method that has been renamed.

### Added
- **Arabic translations**: Crop controls, tag, filter and file actions are fully translated (thanks @aymanalhattami, #23).
- **Complete translations**: The crop controls, messages and deselect action are translated in all 20 languages.

## v0.17.3 - 2026-11-04

### Security
- **Remote code execution in `MediaBrowser`** ([GHSA-cvc9-9426-vrhg](https://github.com/slimani-dev/filament-media-manager/security/advisories/GHSA-cvc9-9426-vrhg)): The media browser kept an unused, serialized `onSelect` callback in a public Livewire property and passed it to `unserialize()` without restricting classes. Any user who could open the media browser could overwrite it and instantiate arbitrary objects on the server, leading to remote code execution. The property and the callback are removed. All versions from v0.1.0 to v0.17.2 are affected; upgrade immediately.
- **Locked picker configuration**: `isPicker`, `pickerId`, `statePath` and `acceptedFileTypes` can no longer be changed by the browser, so a client cannot widen the accepted file types or redirect the picked ids to another field.

### Deprecated
- The `onSelect` argument of `MediaBrowser::mount()` is ignored and will be removed in the next minor release. Listen for the `media-selection-synced` event instead.

## v0.17.2 - 2026-10-24

### Fixed
- **Filament 5.10 compatibility**: `MediaColumn` and `MediaImageEntry` crashed with "Declaration of …::getImageUrl(mixed $state = null) must be compatible with …::getImageUrl(?string $state = null, ?Model $relatedRecord = null)". Both now declare the new `$relatedRecord` parameter and still work on Filament 4.
- **MediaPicker validation**: `required()`, `minFiles()` / `maxFiles()` and rules added with `rule()` / `rules()` were silently ignored, because the picker dropped every validation rule. They now apply to the picked file ids. File rules (`image()`, `acceptedFileTypes()`, `maxSize()`…) still check only new uploads. Pickers marked `required()` now really require a file.

## v0.17.1 - 2026-10-20

### Fixed
- **Large folder performance**: The media browser pages folders and files in SQL instead of loading and sorting every item of the current folder in PHP, so a folder with 20,000 files renders in milliseconds instead of seconds. Locating a selected item computes its page from sorted IDs. Name sorting is now alphabetical (case-insensitive) rather than natural, and size or type sorting orders folders by name.

## v0.17.0 - 2026-10-02

### Added
- **Delete authorization**: When the app registers a policy for the file or folder model, the media browser asks its `delete` ability before every single, bulk and folder delete, skips (and reports) items the user may not delete, and hides the bulk delete action when nothing selected is deletable. Without a policy, behaviour is unchanged.
- **Translations**: `delete_not_allowed` message in all 20 supported languages.

## v0.16.2 - 2026-10-01

### Fixed
- **Filament 5.9 compatibility**: The media browser grid no longer fails with "MediaItem::make(): Argument #1 ($record) must be of type File|Folder, null given". Filament 5.9 builds repeatable entry items through `getDefaultChildSchemas()`, which now evaluates the per-item schema with the current item set.

## v0.15.0 - 2026-07-25

### Added
- **Opt-in multi-tenancy**: Media files, folders, tags, attachments, picker integrations, and recursive folder statistics can now be scoped to Filament's active tenant or a custom tenant resolver.

### Fixed
- **Tenant picker isolation**: MediaPicker now validates selected IDs on the server, preventing forged references to media from another tenant.

## v0.14.1 - 2026-07-11

### Fixed
- **Sort order persistence**: BelongsToMany relationships now store `sort_order` in the pivot table, enabling `->reorderable()` to actually persist file ordering (thanks @mutschler).

## v0.14.0 - 2026-07-09

### Added
- **Editable Caption & Alt Text**: Added ability to edit file caption and alt text directly from the media browser details panel.
- **Missing Translations**: Added `no_caption` and `no_alt_text` translation keys across all 20 supported languages.

## v0.13.1 - 2026-06-30

### Fixed
- Updated media URL generation to return clean URLs for public disks and temporary signed URLs for private disks, with support for `conversions_disk`.

## v0.13.0 - 2026-06-10

### Added
- **Model Customization**: Added support for custom model classes (`File`, `Folder`, `Tag`, `MediaAttachment`) via the `MediaManagerPlugin`.
- **Database Prefix Support**: Full support for database table prefixes by replacing hardcoded table names with dynamic ones in all raw SQL queries and relationships.

### Fixed
- Fixed 72 PHPStan errors to improve code quality and type safety.
- Resolved hardcoded table name issues in recursive CTE folder calculations.

### Changed
- Updated documentation to reflect model customization and prefix support.

## v0.12.1 - 2026-05-22

### Fixed
- Added missing `videoThumbnails()` and `withVideoThumbnails()` methods to `MediaManagerPlugin` to allow configuration of video thumbnail generation.

## v0.9.9 - 2026-03-19

### Fixed
- Resolved synchronization issues between the Media Browser and Rich Editor/Media Picker by implementing more robust JavaScript state management.
- Fixed an issue where original filenames were not preserved during upload in the Media Browser, causing them to use temporary hashes instead.

## v0.9.4 - 2026-03-18

### Added
- Support for restricting file types in `MediaManagerRichContentPlugin` using `acceptedFileTypes()`.

### Fixed
- Resolved an issue where non-accepted file types could still be selected in the `MediaBrowser` when using the rich editor integration.

## v0.7.0 - 2026-03-14

### Fixed
- Resolved migration publishing errors by merging multiple migration stubs into a single unified migration file.
- Fixed missing migration stub paths in `MediaManagerServiceProvider`.

### Changed
- **Breaking**: Refactored `InteractsWithMediaFiles` trait to be more generic. Model-specific relationships like `avatar` and `cv` have been removed from the trait and should now be defined directly in the model (e.g., `User` model).
- Reorganized documentation to prioritize "Plugin Registration" and "Prepare Model" sections.
- Improved `MediaPicker` examples in documentation to show relationship-based usage.

### Added
- Comprehensive testing suite covering components, relationships, and publishing workflows.
- Instruction for multi/polymorphic relationships in documentation.

### Added
- Expanded plugin customization support for navigation (group, label, icon, sort, registration condition).
- Support for custom header and footer widgets on the Media Manager page.
- Support for custom header and footer views on the Media Manager page.

### Changed
- Refactored plugin customization pattern to follow Filament best practices and avoid early page instantiation issues.
- Updated documentation to prioritize Tailwind CSS v4 and removed legacy v3 instructions.

## v0.2.5 - 2026-03-13

### Changed
- Refined feature ordering and credits in README.

## v0.2.4 - 2026-03-13

### Changed
- Reordered README sections to prioritize feature highlights.

## v0.2.3 - 2026-03-13

### Changed
- Finalized documentation and credits.

## v0.2.2 - 2026-03-13

### Changed
- Updated documentation with appropriate credits for `SelectTree` and `MediaAction`.

## v0.2.1 - 2026-03-13

### Changed
- Updated plugin features in README.

## v0.2.0 - 2026-03-13

### Added
- Integrated `codewithdennis/filament-select-tree` for hierarchical folder selection in the "Move" action.
- Added file count badges in the folder tree selection.
- Enabled branch node selection in the folder tree.

### Fixed
- Fixed asset loading for `filament-select-tree` to ensure styles and scripts are available in the Media Manager browser.
- Resolved "Call to a member function parent() on null" error in `SelectTree` when used within the component action context.

## v0.1.0 - 2026-03-13

- Initial release of the standalone Filament v5 Media Manager plugin.
