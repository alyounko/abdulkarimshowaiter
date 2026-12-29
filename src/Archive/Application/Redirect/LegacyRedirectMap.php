<?php

declare(strict_types=1);

namespace Src\Archive\Application\Redirect;

use Src\Archive\Domain\Redirect\LegacySlugNormalizer;

final readonly class LegacyRedirectMap
{
    /**
     * Explicit bidirectional historical slug typo pairs (e.g. post_id=1194 `بذة-عن-الفنان` vs title `نبذة-عن-الفنان`).
     *
     * @var array<string, string>
     */
    private const KNOWN_TYPO_ALIASES = [
        'بذة-عن-الفنان' => 'نبذة-عن-الفنان',
        'نبذة-عن-الفنان' => 'بذة-عن-الفنان',
        'بذة_عن_الفنان' => 'نبذة_عن_الفنان',
        'نبذة_عن_الفنان' => 'بذة_عن_الفنان',
    ];

    /**
     * @param  array<string, string>  $normalizedSlugTargets  Normalized legacy slug => canonical path
     * @param  array<string, string>  $normalizedPdfSlugs  Normalized legacy PDF path => canonical publication slug
     */
    public function __construct(
        public array $normalizedSlugTargets,
        public array $normalizedPdfSlugs,
    ) {}

    /**
     * @param  array<string, string>  $slugTargets  Raw legacy slug => canonical path
     * @param  array<string, string>  $publicationPdfSlugs  Raw legacy PDF path => canonical publication slug
     */
    public static function fromRaw(array $slugTargets, array $publicationPdfSlugs): self
    {
        $indexedSlugs = [];

        foreach ($slugTargets as $rawSlug => $canonicalTarget) {
            foreach (LegacySlugNormalizer::candidates($rawSlug) as $candidate) {
                $indexedSlugs[$candidate] ??= $canonicalTarget;

                if (isset(self::KNOWN_TYPO_ALIASES[$candidate])) {
                    $paired = self::KNOWN_TYPO_ALIASES[$candidate];
                    $indexedSlugs[$paired] ??= $canonicalTarget;
                }
            }
        }

        $indexedPdfs = [];

        foreach ($publicationPdfSlugs as $rawPdfPath => $publicationSlug) {
            $normalizedPath = LegacySlugNormalizer::normalizePdfPath($rawPdfPath);
            if ($normalizedPath !== null) {
                $indexedPdfs[$normalizedPath] ??= $publicationSlug;
            }
        }

        return new self(
            normalizedSlugTargets: $indexedSlugs,
            normalizedPdfSlugs: $indexedPdfs,
        );
    }

    /**
     * @param  list<string>  $candidates
     */
    public function findSlugTarget(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (isset($this->normalizedSlugTargets[$candidate])) {
                return $this->normalizedSlugTargets[$candidate];
            }

            if (isset(self::KNOWN_TYPO_ALIASES[$candidate])) {
                $paired = self::KNOWN_TYPO_ALIASES[$candidate];
                if (isset($this->normalizedSlugTargets[$paired])) {
                    return $this->normalizedSlugTargets[$paired];
                }
            }
        }

        return null;
    }

    public function findPublicationSlugByPdfPath(string $normalizedPdfPath): ?string
    {
        return $this->normalizedPdfSlugs[$normalizedPdfPath] ?? null;
    }
}
