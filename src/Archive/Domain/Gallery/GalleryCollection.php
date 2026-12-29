<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Gallery;

enum GalleryCollection: string
{
    case Artwork = 'artwork';
    case AiPortrait = 'ai_portrait';
}
