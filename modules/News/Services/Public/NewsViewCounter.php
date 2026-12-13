<?php

namespace Modules\News\Services\Public;

use Illuminate\Http\Request;
use Modules\News\Models\NewsPost;

/**
 * Counts article reads: once per post per browser session, ignoring bots and
 * link-preview crawlers. Uses a base query increment so the post's
 * updated_at ("last modified" in the newsroom) is not touched.
 */
class NewsViewCounter
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|headless|lighthouse|curl|wget|python|http-client/i';

    public function record(Request $request, NewsPost $post): void
    {
        if ($this->isBot($request->userAgent())) {
            return;
        }

        $sessionKey = 'news_viewed.'.$post->id;

        if ($request->hasSession()) {
            if ($request->session()->has($sessionKey)) {
                return;
            }

            $request->session()->put($sessionKey, true);
        }

        NewsPost::query()->whereKey($post->id)->toBase()->increment('view_count');
    }

    private function isBot(?string $userAgent): bool
    {
        return $userAgent === null || $userAgent === '' || preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }
}
