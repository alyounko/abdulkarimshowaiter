<?php

declare(strict_types=1);

namespace Src\Archive\Domain\PrivacyPolicy;

use Src\Archive\Domain\Text\ProseSafetyAssertion;

final readonly class PrivacyPolicy
{
    public string $title;

    public string $subtitle;

    public string $description;

    public string $bodyHtml;

    public string $plainText;

    public function __construct(
        string $title,
        string $subtitle,
        string $description,
        string $bodyHtml,
        string $plainText,
    ) {
        $this->title = ProseSafetyAssertion::requireNonEmpty($title, 'PrivacyPolicy title');
        $this->subtitle = ProseSafetyAssertion::requireNonEmpty($subtitle, 'PrivacyPolicy subtitle');
        $this->description = ProseSafetyAssertion::requireNonEmpty($description, 'PrivacyPolicy description');

        $trimmedHtml = ProseSafetyAssertion::requireNonEmpty($bodyHtml, 'PrivacyPolicy bodyHtml');
        ProseSafetyAssertion::assertCleanHtml($trimmedHtml, 'PrivacyPolicy');

        $this->bodyHtml = $trimmedHtml;
        $this->plainText = ProseSafetyAssertion::requireNonEmpty($plainText, 'PrivacyPolicy plainText');
    }
}
