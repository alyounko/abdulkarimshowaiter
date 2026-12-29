<?php

declare(strict_types=1);

namespace Src\Archive\Application;

use Src\Archive\Domain\EditorialEssay\EditorialEssayHub;

final readonly class EditorialEssayView
{
    public function __construct(
        public string $slug,
        public string $title,
        public string $bodyHtml,
        public string $excerpt,
        public EditorialEssayHub $contextualHub,
        public ?string $publishedDate,
    ) {}

    public function url(): string
    {
        return '/essays/'.$this->slug;
    }

    public function hubPath(): string
    {
        return match ($this->contextualHub) {
            EditorialEssayHub::Diwans => '/diwans',
            EditorialEssayHub::Artworks => '/artworks',
            EditorialEssayHub::Poems => '/poems',
            EditorialEssayHub::Literature => '/literature',
        };
    }

    public function hubLabel(): string
    {
        return match ($this->contextualHub) {
            EditorialEssayHub::Diwans => 'الدواوين',
            EditorialEssayHub::Artworks => 'الأعمال الفنية',
            EditorialEssayHub::Poems => 'مختارات من الشعر العربي',
            EditorialEssayHub::Literature => 'الأعمال الأدبية',
        };
    }
}
