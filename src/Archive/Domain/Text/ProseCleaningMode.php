<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Text;

enum ProseCleaningMode: string
{
    case Article = 'article';
    case EditorialEssay = 'editorial_essay';
    case PoetryLetter = 'poetry_letter';
    case PrivacyPolicy = 'privacy_policy';
}
