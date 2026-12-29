<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Content;

use League\CommonMark\GithubFlavoredMarkdownConverter;
use Src\Archive\Application\Exception\ContentSourceException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

final readonly class FrontmatterParser
{
    private GithubFlavoredMarkdownConverter $markdownConverter;

    public function __construct()
    {
        $this->markdownConverter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'allow',
            'allow_unsafe_links' => false,
        ]);
    }

    public function parse(string $rawContent, bool $isMarkdown, string $sourceName): FrontmatterDocument
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", $rawContent);
        $normalized = ltrim($normalized, "\xEF\xBB\xBF");

        if (preg_match('/\A---\n(.*?)\n---(?:\n|\z)(.*)\z/s', $normalized, $matches) !== 1) {
            throw new ContentSourceException(
                sprintf('Expected YAML frontmatter delimited by --- in %s.', $sourceName),
            );
        }

        try {
            $parsed = Yaml::parse($matches[1]);
        } catch (ParseException $exception) {
            throw new ContentSourceException(
                sprintf('Failed to parse YAML frontmatter in %s: %s', $sourceName, $exception->getMessage()),
                previous: $exception,
            );
        }

        if (! is_array($parsed)) {
            throw new ContentSourceException(
                sprintf('Expected a YAML mapping in frontmatter of %s.', $sourceName),
            );
        }

        $rawBody = trim($matches[2]);
        $bodyHtml = $isMarkdown
            ? trim($this->markdownConverter->convert($rawBody)->getContent())
            : $rawBody;

        return new FrontmatterDocument(
            frontmatter: $parsed,
            bodyHtml: $bodyHtml,
        );
    }
}
