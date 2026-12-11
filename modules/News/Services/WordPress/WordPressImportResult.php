<?php

namespace Modules\News\Services\WordPress;

final class WordPressImportResult
{
    public int $postsCreated = 0;

    public int $postsUpdated = 0;

    public int $postsUnchanged = 0;

    public int $postsSkipped = 0;

    public int $categoriesImported = 0;

    public int $categoriesCreated = 0;

    public int $tagsImported = 0;

    public int $tagsCreated = 0;

    public int $tagsBelowMinCount = 0;

    public int $tagsDenied = 0;

    public int $featuredImagesMissing = 0;

    /**
     * @return list<array{0: string, 1: int}>
     */
    public function rows(): array
    {
        return [
            ['Posts created', $this->postsCreated],
            ['Posts updated', $this->postsUpdated],
            ['Posts unchanged', $this->postsUnchanged],
            ['Posts skipped', $this->postsSkipped],
            ['Posts without featured image', $this->featuredImagesMissing],
            ['Categories imported', $this->categoriesImported],
            ['Categories created', $this->categoriesCreated],
            ['Tags imported', $this->tagsImported],
            ['Tags created', $this->tagsCreated],
            ['Tags dropped (below min count)', $this->tagsBelowMinCount],
            ['Tags dropped (deny-list)', $this->tagsDenied],
        ];
    }
}
