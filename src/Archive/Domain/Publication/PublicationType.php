<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Publication;

enum PublicationType: string
{
    case Book = 'book';
    case Diwan = 'diwan';
}
