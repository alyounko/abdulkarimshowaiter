<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Domain\Article\Article;
use Src\Archive\Domain\EditorialEssay\EditorialEssay;
use Src\Archive\Domain\Poetry\PoetryLetter;
use Src\Archive\Domain\Publication\Publication;

interface ContentFilesWriter
{
    /**
     * @param  list<Article>  $articles
     * @param  list<EditorialEssay>  $editorialEssays
     * @param  list<PoetryLetter>  $poetryLetters
     * @param  list<Publication>  $publications
     */
    public function writeArchiveFiles(
        string $outputDirectory,
        array $articles,
        array $editorialEssays,
        array $poetryLetters,
        string $privacyPolicyBodyHtml,
        array $publications,
    ): void;
}
