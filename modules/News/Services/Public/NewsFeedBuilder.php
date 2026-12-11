<?php

namespace Modules\News\Services\Public;

use Carbon\CarbonInterface;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;
use XMLWriter;

/**
 * RSS 2.0 feed of a station's latest public posts.
 *
 * Each item carries the full body in content:encoded and the featured image
 * as both media:content and an image enclosure, which is what the mobile
 * app's xlc_news RSS parser reads.
 */
class NewsFeedBuilder
{
    public const ITEM_LIMIT = 30;

    public function __construct(private readonly NewsPostPresenter $presenter) {}

    public function build(RadioStation $station): string
    {
        $urls = $this->presenter->urls;
        $locale = NewsSeo::locale();
        $posts = PublicNewsQuery::for($station)
            ->with(['tags', 'author'])
            ->limit(self::ITEM_LIMIT)
            ->get();

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->setIndentString('  ');
        $xml->startDocument('1.0', 'UTF-8');

        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:content', 'http://purl.org/rss/1.0/modules/content/');
        $xml->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');
        $xml->writeAttribute('xmlns:media', 'http://search.yahoo.com/mrss/');
        $xml->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');

        $xml->startElement('channel');
        $xml->writeElement('title', __('news_public.rss.title', ['station' => $station->name], $locale));
        $xml->writeElement('link', $urls->absolute('index', $station));
        $xml->writeElement('description', __('news_public.rss.description', ['station' => $station->name], $locale));
        $xml->writeElement('language', $locale === 'id' ? 'id-ID' : 'en');
        $xml->writeElement('lastBuildDate', ($this->lastPublishedAt($posts->first()) ?? now())->toRfc2822String());

        $xml->startElement('atom:link');
        $xml->writeAttribute('href', $urls->absolute('rss', $station));
        $xml->writeAttribute('rel', 'self');
        $xml->writeAttribute('type', 'application/rss+xml');
        $xml->endElement();

        $logo = NewsSeo::resolveOgImage($station->logo_url);
        if ($logo !== '') {
            $xml->startElement('image');
            $xml->writeElement('url', $logo);
            $xml->writeElement('title', __('news_public.rss.title', ['station' => $station->name], $locale));
            $xml->writeElement('link', $urls->absolute('index', $station));
            $xml->endElement();
        }

        foreach ($posts as $post) {
            $this->writeItem($xml, $post, $station);
        }

        $xml->endElement(); // channel
        $xml->endElement(); // rss
        $xml->endDocument();

        return $xml->outputMemory();
    }

    private function writeItem(XMLWriter $xml, NewsPost $post, RadioStation $station): void
    {
        $link = $this->presenter->urls->absolute('show', $station, ['slug' => $post->slug]);

        $xml->startElement('item');
        $xml->writeElement('title', $post->title);
        $xml->writeElement('link', $link);

        $xml->startElement('guid');
        $xml->writeAttribute('isPermaLink', 'true');
        $xml->text($link);
        $xml->endElement();

        if ($published = NewsPostPresenter::publishedAt($post)) {
            $xml->writeElement('pubDate', $published->toRfc2822String());
        }

        if ($author = $post->displayAuthor()) {
            $xml->writeElement('dc:creator', $author);
        }

        foreach ($post->categories as $category) {
            $xml->writeElement('category', $category->name);
        }

        foreach ($post->tags as $tag) {
            $xml->writeElement('category', $tag->name);
        }

        $xml->writeElement('description', $this->presenter->excerpt($post, 300));

        $xml->startElement('content:encoded');
        $this->writeCdata($xml, $post->body);
        $xml->endElement();

        if ($image = $this->presenter->imageUrl($post)) {
            $type = $this->imageMimeType($image);

            $xml->startElement('media:content');
            $xml->writeAttribute('url', $image);
            $xml->writeAttribute('medium', 'image');
            $xml->writeAttribute('type', $type);
            $xml->endElement();

            $xml->startElement('enclosure');
            $xml->writeAttribute('url', $image);
            $xml->writeAttribute('type', $type);
            $xml->writeAttribute('length', '0');
            $xml->endElement();
        }

        $xml->endElement(); // item
    }

    private function lastPublishedAt(?NewsPost $post): ?CarbonInterface
    {
        return $post ? NewsPostPresenter::publishedAt($post) : null;
    }

    /**
     * Write $text as CDATA, splitting any "]]>" across two sections.
     */
    private function writeCdata(XMLWriter $xml, string $text): void
    {
        $parts = explode(']]>', $text);
        $last = count($parts) - 1;

        foreach ($parts as $index => $part) {
            $chunk = ($index > 0 ? '>' : '').$part.($index < $last ? ']]' : '');
            $xml->writeCdata($chunk);
        }
    }

    private function imageMimeType(string $url): string
    {
        $extension = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION));

        return match ($extension) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };
    }
}
