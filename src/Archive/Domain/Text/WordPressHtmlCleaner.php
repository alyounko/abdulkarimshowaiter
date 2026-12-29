<?php

declare(strict_types=1);

namespace Src\Archive\Domain\Text;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

final readonly class WordPressHtmlCleaner
{
    private const ROOT_ID = 'wp-cleaner-root';

    private const REMOVED_TAGS = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'img'];

    private const REMOVED_CLASSES = ['wp-block-buttons', 'wp-block-button', 'wp-block-spacer'];

    private const UNWRAPPED_TAGS = ['mark', 'font'];

    private const ARABIC_DASH_PATTERN = '/([\x{0600}-\x{06FF}\x{0750}-\x{077F}\x{FB50}-\x{FDFF}\x{FE70}-\x{FEFF}])-/u';

    public function clean(string $rawHtml, ProseCleaningMode $mode = ProseCleaningMode::Article): CleanedProseDocument
    {
        $withoutComments = preg_replace('/<!--[\s\S]*?-->/', '', $rawHtml) ?? $rawHtml;

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previousUseErrors = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="UTF-8"><div id="'.self::ROOT_ID.'">'.$withoutComments.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousUseErrors);

        $root = $dom->getElementById(self::ROOT_ID);
        if ($root === null) {
            return new CleanedProseDocument('', '', '', '', null);
        }

        $this->stripCommentsAndBoilerplate($root);
        $this->normalizeElementsAndAttributes($dom, $root);
        $this->collapseFormattingTags($dom, $root, 'strong');
        $this->collapseFormattingTags($dom, $root, 'em');
        $this->cleanupBreaksAndEmptyBlocks($root);

        $authorSignature = null;
        if ($mode === ProseCleaningMode::Article || $mode === ProseCleaningMode::EditorialEssay) {
            $authorSignature = $this->extractAndWrapAuthorSignature($dom, $root);
        }

        $this->wrapRtlDashes($dom, $root);

        $bodyHtml = $this->serializeChildren($dom, $root);
        ProseSafetyAssertion::assertCleanHtml($bodyHtml, 'CleanedProseDocument');

        $plainText = HtmlPlainTextExtractor::extract($bodyHtml);
        $excerpt = ExcerptGenerator::fromPlainText($plainText);
        $normalizedSearchText = ArabicTextNormalizer::normalize($plainText);

        return new CleanedProseDocument(
            bodyHtml: $bodyHtml,
            plainText: $plainText,
            excerpt: $excerpt,
            normalizedSearchText: $normalizedSearchText,
            authorSignature: $authorSignature,
        );
    }

    private function stripCommentsAndBoilerplate(DOMNode $parent): void
    {
        $children = iterator_to_array($parent->childNodes);

        foreach ($children as $child) {
            if ($child instanceof DOMComment) {
                $parent->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::REMOVED_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            $classes = $this->parseClasses($child->getAttribute('class'));
            if (array_intersect($classes, self::REMOVED_CLASSES) !== []) {
                $parent->removeChild($child);

                continue;
            }

            $this->stripCommentsAndBoilerplate($child);
        }
    }

    private function normalizeElementsAndAttributes(DOMDocument $dom, DOMNode $parent): void
    {
        $children = iterator_to_array($parent->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if ($tag === 'b') {
                $child = $this->renameElement($dom, $child, 'strong');
                $tag = 'strong';
            } elseif ($tag === 'i') {
                $child = $this->renameElement($dom, $child, 'em');
                $tag = 'em';
            }

            // Recurse first so inner nodes are clean before potential unwrapping
            $this->normalizeElementsAndAttributes($dom, $child);

            if (in_array($tag, self::UNWRAPPED_TAGS, true)) {
                $this->unwrapElement($child);

                continue;
            }

            if ($tag === 'div') {
                $classes = $this->parseClasses($child->getAttribute('class'));
                if (in_array('article-author', $classes, true)) {
                    $this->stripAllAttributes($child);
                    $child->setAttribute('class', 'article-author');
                } else {
                    $this->unwrapElement($child);
                }

                continue;
            }

            if ($tag === 'span') {
                $isRtlDashSpan = strtolower(trim($child->getAttribute('dir'))) === 'ltr' && trim($child->textContent) === '-';
                if ($isRtlDashSpan) {
                    $this->stripAllAttributes($child);
                    $child->setAttribute('dir', 'ltr');
                } else {
                    $this->unwrapElement($child);
                }

                continue;
            }

            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                if (! $this->isSafeHref($href)) {
                    $this->unwrapElement($child);

                    continue;
                }
                $this->stripAllAttributes($child);
                $child->setAttribute('href', $href);

                continue;
            }

            if ($tag === 'pre') {
                $classes = $this->parseClasses($child->getAttribute('class'));
                $isVerse = in_array('wp-block-verse', $classes, true) || in_array('poem-verse', $classes, true);
                $this->stripAllAttributes($child);
                if ($isVerse) {
                    $child->setAttribute('class', 'poem-verse');
                }

                continue;
            }

            if ($tag === 'p' || preg_match('/^h[1-6]$/', $tag) === 1) {
                $classes = $this->parseClasses($child->getAttribute('class'));
                $style = $child->getAttribute('style');
                $isCentered = in_array('has-text-align-center', $classes, true)
                    || in_array('text-center', $classes, true)
                    || preg_match('/text-align\s*:\s*center/i', $style) === 1;

                $this->stripAllAttributes($child);
                if ($isCentered) {
                    $child->setAttribute('class', 'text-center');
                }

                continue;
            }

            $this->stripAllAttributes($child);
        }
    }

    private function collapseFormattingTags(DOMDocument $dom, DOMNode $root, string $tagName): void
    {
        // Step 1: flatten any nested <$tagName> inside another <$tagName> iteratively
        $this->unwrapNestedTag($root, $tagName, false);

        // Step 2: remove strictly empty <$tagName> and merge adjacent <$tagName> siblings
        $this->mergeAdjacentTag($dom, $root, $tagName);
    }

    private function unwrapNestedTag(DOMNode $parent, string $tagName, bool $insideTag): void
    {
        $children = iterator_to_array($parent->childNodes);

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $isTarget = strtolower($child->tagName) === $tagName;

            if ($isTarget && $insideTag) {
                // Flatten descendants first, then unwrap this redundant nested element
                $this->unwrapNestedTag($child, $tagName, true);
                $this->unwrapElement($child);

                continue;
            }

            $this->unwrapNestedTag($child, $tagName, $insideTag || $isTarget);
        }
    }

    private function mergeAdjacentTag(DOMDocument $dom, DOMNode $parent, string $tagName): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $this->mergeAdjacentTag($dom, $child, $tagName);
            }
        }

        // First drop strictly empty tags (0 child nodes)
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) === $tagName && $child->childNodes->length === 0) {
                $parent->removeChild($child);
            }
        }

        // Merge consecutive <$tagName> siblings (including when separated only by whitespace text)
        $cursor = $parent->firstChild;
        while ($cursor !== null) {
            if ($cursor instanceof DOMElement && strtolower($cursor->tagName) === $tagName) {
                $next = $cursor->nextSibling;

                if ($next instanceof DOMElement && strtolower($next->tagName) === $tagName) {
                    while ($next->firstChild !== null) {
                        $cursor->appendChild($next->firstChild);
                    }
                    $parent->removeChild($next);

                    continue;
                }

                if (
                    $next instanceof DOMText
                    && $this->isOnlyWhitespace($next->data)
                    && $next->nextSibling instanceof DOMElement
                    && strtolower($next->nextSibling->tagName) === $tagName
                ) {
                    $following = $next->nextSibling;
                    $cursor->appendChild($dom->createTextNode(' '));
                    while ($following->firstChild !== null) {
                        $cursor->appendChild($following->firstChild);
                    }
                    $parent->removeChild($next);
                    $parent->removeChild($following);

                    continue;
                }
            }

            $cursor = $cursor->nextSibling;
        }

        // Unwrap any remaining whitespace-only <$tagName> into plain text space
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if (! $child instanceof DOMElement || strtolower($child->tagName) !== $tagName) {
                continue;
            }

            if ($this->hasOnlyWhitespaceAndNoElements($child)) {
                if ($child->textContent === '') {
                    $parent->removeChild($child);
                } else {
                    $parent->replaceChild($dom->createTextNode(' '), $child);
                }
            }
        }
    }

    private function cleanupBreaksAndEmptyBlocks(DOMElement $root): void
    {
        foreach (iterator_to_array($root->childNodes) as $child) {
            if ($child instanceof DOMText && $this->isOnlyWhitespace($child->data)) {
                $root->removeChild($child);

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if ($tag === 'p') {
                $this->trimEdgeBreaks($child);

                if ($this->isEffectivelyEmptyParagraph($child)) {
                    $root->removeChild($child);
                }
            }
        }

        // Trim leading and trailing orphan <br> at root level
        while ($root->firstChild instanceof DOMElement && strtolower($root->firstChild->tagName) === 'br') {
            $root->removeChild($root->firstChild);
        }

        while ($root->lastChild instanceof DOMElement && strtolower($root->lastChild->tagName) === 'br') {
            $root->removeChild($root->lastChild);
        }
    }

    private function trimEdgeBreaks(DOMElement $paragraph): void
    {
        // Trim leading whitespace/br (including inside leading <strong>)
        $changed = true;
        while ($changed) {
            $changed = false;

            while ($paragraph->firstChild instanceof DOMText && $this->isOnlyWhitespace($paragraph->firstChild->data)) {
                $paragraph->removeChild($paragraph->firstChild);
                $changed = true;
            }

            if ($paragraph->firstChild instanceof DOMElement && strtolower($paragraph->firstChild->tagName) === 'br') {
                $paragraph->removeChild($paragraph->firstChild);
                $changed = true;
            } elseif ($paragraph->firstChild instanceof DOMElement && in_array(strtolower($paragraph->firstChild->tagName), ['strong', 'em'], true)) {
                $inline = $paragraph->firstChild;
                while ($inline->firstChild instanceof DOMElement && strtolower($inline->firstChild->tagName) === 'br') {
                    $inline->removeChild($inline->firstChild);
                    $changed = true;
                }
            }
        }

        // Trim trailing whitespace/br (including inside trailing <strong>)
        $changed = true;
        while ($changed) {
            $changed = false;

            while ($paragraph->lastChild instanceof DOMText && $this->isOnlyWhitespace($paragraph->lastChild->data)) {
                $paragraph->removeChild($paragraph->lastChild);
                $changed = true;
            }

            if ($paragraph->lastChild instanceof DOMElement && strtolower($paragraph->lastChild->tagName) === 'br') {
                $paragraph->removeChild($paragraph->lastChild);
                $changed = true;
            } elseif ($paragraph->lastChild instanceof DOMElement && in_array(strtolower($paragraph->lastChild->tagName), ['strong', 'em'], true)) {
                $inline = $paragraph->lastChild;
                while ($inline->lastChild instanceof DOMElement && strtolower($inline->lastChild->tagName) === 'br') {
                    $inline->removeChild($inline->lastChild);
                    $changed = true;
                }
            }
        }
    }

    private function extractAndWrapAuthorSignature(DOMDocument $dom, DOMElement $root): ?string
    {
        $elements = [];
        foreach ($root->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $elements[] = $child;
            }
        }

        if ($elements === []) {
            return null;
        }

        $lastElement = $elements[count($elements) - 1];
        if (
            strtolower($lastElement->tagName) === 'div'
            && in_array('article-author', $this->parseClasses($lastElement->getAttribute('class')), true)
        ) {
            $existingLines = [];
            foreach ($lastElement->childNodes as $childNode) {
                if ($childNode instanceof DOMElement) {
                    $line = $this->normalizeInlineWhitespace($childNode->textContent);
                    if ($line !== '') {
                        $existingLines[] = $line;
                    }
                }
            }

            return $existingLines !== [] ? implode("\n", $existingLines) : null;
        }

        $collected = [];
        $index = count($elements) - 1;
        $hasAuthor = false;

        while ($index >= 0 && count($collected) < 2) {
            $candidate = $elements[$index];
            if (! $this->isCenteredParagraph($candidate)) {
                break;
            }

            $text = $this->normalizeInlineWhitespace($candidate->textContent);

            if ($this->isAuthorLine($text)) {
                array_unshift($collected, $candidate);
                $hasAuthor = true;
                $index--;

                continue;
            }

            if ($this->isSignatureDateLine($text)) {
                array_unshift($collected, $candidate);
                $index--;

                continue;
            }

            break;
        }

        if (! $hasAuthor) {
            return null;
        }

        $wrapper = $dom->createElement('div');
        $wrapper->setAttribute('class', 'article-author');
        $root->insertBefore($wrapper, $collected[0]);

        $lines = [];
        foreach ($collected as $node) {
            $lines[] = $this->normalizeInlineWhitespace($node->textContent);
            $wrapper->appendChild($node);
        }

        return implode("\n", $lines);
    }

    private function wrapRtlDashes(DOMDocument $dom, DOMNode $parent): void
    {
        if ($parent instanceof DOMElement && strtolower($parent->tagName) === 'span' && strtolower($parent->getAttribute('dir')) === 'ltr') {
            return;
        }

        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                $this->wrapRtlDashes($dom, $child);

                continue;
            }

            if (! $child instanceof DOMText) {
                continue;
            }

            $text = $child->data;
            $endsStrongWithDash = $parent instanceof DOMElement
                && strtolower($parent->tagName) === 'strong'
                && $child->nextSibling === null
                && str_ends_with($text, '-');

            $hasArabicDash = preg_match(self::ARABIC_DASH_PATTERN, $text) === 1;

            if (! $hasArabicDash && ! $endsStrongWithDash) {
                continue;
            }

            $fragment = $dom->createDocumentFragment();
            $segments = preg_split(
                self::ARABIC_DASH_PATTERN,
                $text,
                -1,
                PREG_SPLIT_DELIM_CAPTURE,
            );

            if ($segments === false) {
                continue;
            }

            $rebuilt = [];
            $count = count($segments);
            for ($i = 0; $i < $count; $i++) {
                if ($i % 2 === 1) {
                    $rebuilt[] = ['type' => 'text', 'value' => $segments[$i]];
                    $rebuilt[] = ['type' => 'dash', 'value' => '-'];
                } elseif ($segments[$i] !== '') {
                    $rebuilt[] = ['type' => 'text', 'value' => $segments[$i]];
                }
            }

            if ($endsStrongWithDash && $rebuilt !== []) {
                $lastIndex = count($rebuilt) - 1;
                if ($rebuilt[$lastIndex]['type'] === 'text' && str_ends_with($rebuilt[$lastIndex]['value'], '-')) {
                    $withoutTrailing = substr($rebuilt[$lastIndex]['value'], 0, -1);
                    if ($withoutTrailing === '') {
                        array_pop($rebuilt);
                    } else {
                        $rebuilt[$lastIndex]['value'] = $withoutTrailing;
                    }
                    $rebuilt[] = ['type' => 'dash', 'value' => '-'];
                }
            }

            foreach ($rebuilt as $part) {
                if ($part['type'] === 'dash') {
                    $span = $dom->createElement('span', '-');
                    $span->setAttribute('dir', 'ltr');
                    $fragment->appendChild($span);
                } else {
                    $fragment->appendChild($dom->createTextNode($part['value']));
                }
            }

            $parent->replaceChild($fragment, $child);
        }
    }

    private function serializeChildren(DOMDocument $dom, DOMElement $root): string
    {
        $html = '';
        foreach ($root->childNodes as $child) {
            $serialized = $dom->saveHTML($child);
            if ($serialized !== false) {
                $html .= $serialized;
            }
        }

        return trim($html);
    }

    private function renameElement(DOMDocument $dom, DOMElement $element, string $newTag): DOMElement
    {
        $replacement = $dom->createElement($newTag);

        while ($element->firstChild !== null) {
            $replacement->appendChild($element->firstChild);
        }

        if ($element->parentNode !== null) {
            $element->parentNode->replaceChild($replacement, $element);
        }

        return $replacement;
    }

    private function unwrapElement(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if ($parent === null) {
            return;
        }

        while ($element->firstChild !== null) {
            $parent->insertBefore($element->firstChild, $element);
        }

        $parent->removeChild($element);
    }

    private function stripAllAttributes(DOMElement $element): void
    {
        while ($element->attributes->length > 0) {
            $attr = $element->attributes->item(0);
            if ($attr === null) {
                break;
            }
            $element->removeAttribute($attr->name);
        }
    }

    /**
     * @return list<string>
     */
    private function parseClasses(string $classAttr): array
    {
        $parts = preg_split('/\s+/', trim($classAttr));
        if ($parts === false) {
            return [];
        }

        return array_values(array_filter($parts, static fn (string $value): bool => $value !== ''));
    }

    private function isOnlyWhitespace(string $value): bool
    {
        return preg_match('/^[\s\x{00A0}]*$/u', $value) === 1;
    }

    private function hasOnlyWhitespaceAndNoElements(DOMElement $element): bool
    {
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement) {
                return false;
            }
            if ($child instanceof DOMText && ! $this->isOnlyWhitespace($child->data)) {
                return false;
            }
        }

        return true;
    }

    private function isEffectivelyEmptyParagraph(DOMElement $paragraph): bool
    {
        if (! $this->isOnlyWhitespace($paragraph->textContent)) {
            return false;
        }

        foreach ($paragraph->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) !== 'br') {
                return false;
            }
        }

        return true;
    }

    private function isCenteredParagraph(DOMElement $element): bool
    {
        return strtolower($element->tagName) === 'p'
            && in_array('text-center', $this->parseClasses($element->getAttribute('class')), true);
    }

    private function isAuthorLine(string $text): bool
    {
        return mb_strlen($text, 'UTF-8') <= 80
            && (str_contains($text, 'الشويطر') || str_contains($text, 'عبدالكريم') || str_contains($text, 'عبد الكريم'));
    }

    private function isSignatureDateLine(string $text): bool
    {
        if (mb_strlen($text, 'UTF-8') > 60) {
            return false;
        }

        return preg_match('/^(?:م\s*)?\d{1,4}\s*[\/\-]\s*\d{1,2}\s*[\/\-]\s*\d{1,4}\s*م?$/u', $text) === 1
            || preg_match('/^الموافق\s+.+هـ$/u', $text) === 1;
    }

    private function isSafeHref(string $href): bool
    {
        if ($href === '' || $href === '#') {
            return false;
        }

        if (str_starts_with($href, '#')) {
            return true;
        }

        if (str_starts_with($href, '/')) {
            return ! str_starts_with($href, '//');
        }

        // Strip ASCII control characters and whitespace before scheme inspection to block obfuscated schemes.
        $normalized = preg_replace('/[\x00-\x20]+/', '', $href) ?? $href;

        return preg_match('/^(?:https?:\/\/|mailto:)/i', $normalized) === 1;
    }

    private function normalizeInlineWhitespace(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text);
    }
}
