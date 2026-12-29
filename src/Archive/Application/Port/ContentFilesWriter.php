<?php

declare(strict_types=1);

namespace Src\Archive\Application\Port;

use Src\Archive\Domain\Article\Article;
use Src\Archive\Domain\EditorialEssay\EditorialEssay;
use Src\Archive\Domain\Poetry\PoetryLetter;

interface ContentFilesWriter
{
    /**
     * @param  list<Article>  $articles
     * @param  list<EditorialEssay>  $editorialEssays
     * @param  list<PoetryLetter>  $poetryLetters
     */
    public function writeProseFiles(
        string $outputDirectory,
        array $articles,
        array $editorialEssays,
        array $poetryLetters,
        string $privacyPolicyBodyHtml,
    ): void;
}
