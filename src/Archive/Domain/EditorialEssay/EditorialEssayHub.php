<?php

declare(strict_types=1);

namespace Src\Archive\Domain\EditorialEssay;

enum EditorialEssayHub: string
{
    case Diwans = 'diwans';
    case Artworks = 'artworks';
    case Poems = 'poems';
    case Literature = 'literature';
}
