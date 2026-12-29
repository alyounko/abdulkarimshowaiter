<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Application\Port\ArchiveCacheInvalidator;
use Src\Archive\Application\Port\ArchiveContentWriter;
use Src\Archive\Application\Port\ContentSourceReader;
use Src\Archive\Domain\Gallery\GalleryCollection;

final readonly class ArchiveContentSync
{
    public function __construct(
        private ContentSourceReader $reader,
        private ArchiveContentWriter $writer,
        private ArchiveCacheInvalidator $cacheInvalidator,
        private string $defaultContentDirectory,
    ) {}

    public function sync(?string $directory = null): ContentSyncReport
    {
        $resolvedDirectory = $directory !== null && trim($directory) !== ''
            ? $directory
            : $this->defaultContentDirectory;

        // Read and validate every source file before mutating persistence or cache.
        $bundle = $this->reader->readArchiveContent($resolvedDirectory);
        $publications = $this->reader->readPublications($resolvedDirectory);
        $artworks = $this->reader->readGalleryItems($resolvedDirectory, GalleryCollection::Artwork);
        $aiPortraits = $this->reader->readGalleryItems($resolvedDirectory, GalleryCollection::AiPortrait);
        $interviews = $this->reader->readInterviews($resolvedDirectory);

        $this->writer->upsertArchiveContent($bundle);

        if ($publications !== null) {
            $this->writer->upsertPublications($publications);
        }

        if ($artworks !== null) {
            $this->writer->replaceGalleryCollection(GalleryCollection::Artwork, $artworks);
        }

        if ($aiPortraits !== null) {
            $this->writer->replaceGalleryCollection(GalleryCollection::AiPortrait, $aiPortraits);
        }

        $interviewsSynced = 0;
        if ($interviews !== null) {
            $this->writer->syncInterviews($interviews);
            $interviewsSynced = count($interviews);
        }

        $this->cacheInvalidator->invalidate();

        return new ContentSyncReport(
            authorProfileSynced: true,
            privacyPolicySynced: true,
            sourceDirectory: $resolvedDirectory,
            articlesSynced: $bundle->articles !== null ? count($bundle->articles) : 0,
            editorialEssaysSynced: $bundle->editorialEssays !== null ? count($bundle->editorialEssays) : 0,
            poetryLettersSynced: $bundle->poetryLetters !== null ? count($bundle->poetryLetters) : 0,
            publicationsSynced: $publications !== null ? count($publications) : 0,
            artworksSynced: $artworks !== null ? count($artworks) : 0,
            aiPortraitsSynced: $aiPortraits !== null ? count($aiPortraits) : 0,
            interviewsSynced: $interviewsSynced,
        );
    }
}
