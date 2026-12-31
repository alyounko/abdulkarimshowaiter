<?php

declare(strict_types=1);

namespace Src\Archive\Application\Seo;

use Src\Archive\Application\ArchiveCatalog;

/**
 * Generates llmstxt.org-compliant /llms.txt and /llms-full.txt archival documents
 * for AI crawlers, LLM retrieval systems, and agentic browsers.
 */
final readonly class LlmsDocumentBuilder
{
    private string $baseUrl;

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function buildIndex(ArchiveCatalog $catalog): string
    {
        $home = $catalog->homePage();
        $books = $catalog->books();
        $diwans = $catalog->diwans();
        $essays = $catalog->editorialEssays();
        $articles = $catalog->articles();
        $poems = $catalog->poetryLetters();
        $interviews = $catalog->interviews();

        $lines = [
            '# د. عبد الكريم الشويطر — الأرشيف الأدبي والفني (Dr. Abdulkarim Al-Showaiter)',
            '',
            '> Official Arabic literary, medical, and fine-art archive of Dr. Abdulkarim Al-Showaiter (د. عبد الكريم الشويطر) — Yemeni physician, poet, author, and visual artist. All content is in Arabic (`ar`, RTL) and openly accessible for reading, citation, and PDF download.',
            '',
            '## Main Sections',
            sprintf('- [الرئيسية (Home)](%s/): Overview, biography preview, curated quotes, showcase hubs, and latest writings.', $this->url('/')),
            sprintf('- [نبذة والسيرة الذاتية (Biography)](%s): Full biography and career milestones.', $this->url('/about')),
            sprintf('- [الأعمال الأدبية (Literary Works Hub)](%s): Gateway to books, poetry diwans, articles, and Arabic poetry anthology.', $this->url('/literature')),
            sprintf('- [الكتب (Books)](%s): %d published books available for online reading and PDF download.', $this->url('/books'), count($books)),
            sprintf('- [الدواوين الشعرية (Poetry Diwans)](%s): %d poetry collections available for online reading and PDF download.', $this->url('/diwans'), count($diwans)),
            sprintf('- [المقالات (Articles)](%s): %d essays and literary/intellectual articles.', $this->url('/articles'), count($articles)),
            sprintf('- [مختارات من الشعر العربي (Arabic Poetry Anthology)](%s): %d alphabetical chapters curated by Dr. Al-Showaiter.', $this->url('/poems'), count($poems)),
            sprintf('- [الأعمال الفنية (Visual Artworks Gallery)](%s): %d original paintings.', $this->url('/artworks'), $home->artworksCount),
            sprintf('- [تحوّلات فنية (AI Portraits Gallery)](%s): Curated AI artistic portrait transformations.', $this->url('/ai-portraits')),
            sprintf('- [المقابلات المرئية (Video Interviews)](%s): %d televised and recorded interviews.', $this->url('/interviews'), count($interviews)),
            sprintf('- [تواصل معنا (Contact)](%s): Reader inquiry form.', $this->url('/contact')),
            sprintf('- [سياسة الخصوصية (Privacy Policy)](%s): Site privacy policy.', $this->url('/privacy')),
            '',
        ];

        if ($books !== []) {
            $lines[] = '## Books (الكتب)';
            foreach ($books as $book) {
                $sizeSuffix = $book->formattedPdfSize() !== null ? ' (PDF, '.$book->formattedPdfSize().')' : ' (PDF)';
                $lines[] = sprintf(
                    '- [%s](%s) — [Download PDF](%s)%s',
                    $book->title,
                    $this->url($book->readerPath()),
                    $this->url($book->downloadPath()),
                    $sizeSuffix,
                );
            }
            $lines[] = '';
        }

        if ($diwans !== []) {
            $lines[] = '## Poetry Diwans (الدواوين)';
            foreach ($diwans as $diwan) {
                $sizeSuffix = $diwan->formattedPdfSize() !== null ? ' (PDF, '.$diwan->formattedPdfSize().')' : ' (PDF)';
                $lines[] = sprintf(
                    '- [%s](%s) — [Download PDF](%s)%s',
                    $diwan->title,
                    $this->url($diwan->readerPath()),
                    $this->url($diwan->downloadPath()),
                    $sizeSuffix,
                );
            }
            $lines[] = '';
        }

        if ($essays !== []) {
            $lines[] = '## Critical & Editorial Essays (دراسات وتقديمات نقدية)';
            foreach ($essays as $essay) {
                $dateSuffix = $essay->publishedDate !== null ? ' ('.$essay->publishedDate.')' : '';
                $lines[] = sprintf('- [%s](%s)%s', $essay->title, $this->url($essay->url), $dateSuffix);
            }
            $lines[] = '';
        }

        if ($articles !== []) {
            $lines[] = '## Articles (المقالات)';
            foreach ($articles as $article) {
                $dateSuffix = $article->publishedDate !== null ? ' ('.$article->publishedDate.')' : '';
                $lines[] = sprintf('- [%s](%s)%s', $article->title, $this->url($article->url), $dateSuffix);
            }
            $lines[] = '';
        }

        $lines[] = '## Machine-Readable Discovery';
        $lines[] = sprintf('- [Full Plain-Text Archive Digest (llms-full.txt)](%s): Complete biography, quotes, publication catalog, article excerpts, and interview notes in one file.', $this->url('/llms-full.txt'));
        $lines[] = sprintf('- [XML Sitemap](%s): Canonical index of all public pages.', $this->url('/sitemap.xml'));
        $lines[] = sprintf('- [Arabic Search Endpoint](%s?q={query}): JSON search supporting diacritic- and hamza-insensitive Arabic queries.', $this->url('/api/search'));
        $lines[] = sprintf('- [Paginated Writings Feed](%s?page=1): JSON feed of all articles and editorial essays.', $this->url('/api/articles'));
        $lines[] = '';

        return implode("\n", $lines);
    }

    public function buildFull(ArchiveCatalog $catalog): string
    {
        $home = $catalog->homePage();
        $profile = $catalog->authorProfile();
        $books = $catalog->books();
        $diwans = $catalog->diwans();
        $essays = $catalog->editorialEssays();
        $articles = $catalog->articles();
        $poems = $catalog->poetryLetters();
        $interviews = $catalog->interviews();

        $lines = [
            '# د. عبد الكريم الشويطر — الأرشيف الكامل (Full Archive Digest)',
            '',
            sprintf('Canonical URL: %s', $this->url('/')),
            'Language: Arabic (ar)',
            '',
        ];

        if ($profile !== null) {
            $lines[] = '## Author Profile (السيرة الذاتية)';
            $lines[] = 'Name: '.$profile->fullName.' (Dr. Abdulkarim Al-Showaiter)';
            if ($profile->birthDate !== '') {
                $lines[] = 'Birth Date: '.$profile->birthDate;
            }
            if ($profile->heroSubtitle !== '') {
                $lines[] = 'Summary: '.$profile->heroSubtitle;
            }
            $lines[] = '';
            foreach ($profile->biographyParagraphs as $paragraph) {
                $lines[] = $paragraph;
                $lines[] = '';
            }

            if ($profile->curatedQuotes !== []) {
                $lines[] = '## Selected Quotes (مقولات مختارة)';
                foreach ($profile->curatedQuotes as $quote) {
                    $lines[] = '> '.$quote;
                    $lines[] = '';
                }
            }
        }

        if ($home->careerStats !== []) {
            $lines[] = '## Career Highlights';
            foreach ($home->careerStats as $stat) {
                $lines[] = sprintf('- %s: %d', $stat->label, $stat->value);
            }
            $lines[] = '';
        }

        if ($books !== [] || $diwans !== []) {
            $lines[] = '## Publications (الكتب والدواوين)';
            foreach (array_merge($books, $diwans) as $pub) {
                $kind = $pub->type->value === 'book' ? 'Book' : 'Diwan';
                $size = $pub->formattedPdfSize() ?? 'PDF';
                $lines[] = sprintf(
                    '- [%s] %s | Read: %s | Download (%s): %s',
                    $kind,
                    $pub->title,
                    $this->url($pub->readerPath()),
                    $size,
                    $this->url($pub->downloadPath()),
                );
            }
            $lines[] = '';
        }

        if ($essays !== []) {
            $lines[] = '## Critical & Editorial Essays';
            foreach ($essays as $essay) {
                $lines[] = sprintf('### %s', $essay->title);
                $lines[] = 'URL: '.$this->url($essay->url);
                if ($essay->publishedDate !== null) {
                    $lines[] = 'Date: '.$essay->publishedDate;
                }
                if ($essay->excerpt !== '') {
                    $lines[] = $essay->excerpt;
                }
                $lines[] = '';
            }
        }

        if ($articles !== []) {
            $lines[] = '## Articles (المقالات)';
            foreach ($articles as $article) {
                $dateSuffix = $article->publishedDate !== null ? ' | '.$article->publishedDate : '';
                $lines[] = sprintf('- %s (%s%s)', $article->title, $this->url($article->url), $dateSuffix);
            }
            $lines[] = '';
        }

        if ($poems !== []) {
            $lines[] = '## Arabic Poetry Anthology Chapters (مختارات من الشعر العربي)';
            foreach ($poems as $letter) {
                $lines[] = sprintf('- %s: %s', $letter->title, $this->url($letter->url));
            }
            $lines[] = '';
        }

        if ($interviews !== []) {
            $lines[] = '## Video Interviews (المقابلات المرئية)';
            foreach ($interviews as $interview) {
                $lines[] = sprintf('- %s — %s (%s)', $interview->title, $interview->description, $interview->watchUrl());
            }
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    private function url(string $path): string
    {
        return $this->baseUrl.'/'.ltrim($path, '/');
    }
}
