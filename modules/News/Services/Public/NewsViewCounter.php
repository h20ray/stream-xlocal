<?php

namespace Modules\News\Services\Public;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Modules\News\Models\NewsPost;

/**
 * Counts article reads: once per post per browser session (or, for the
 * sessionless JSON API, per reader for VIEW_WINDOW_SECONDS), ignoring bots and link-preview crawlers. Uses a base query increment so the post's
 * updated_at ("last modified" in the newsroom) is not touched.
 */
class NewsViewCounter
{
    /**
     * How long a sessionless client (native app) counts as one reader.
     */
    public const VIEW_WINDOW_SECONDS = 1800;

    /**
     * Optional anonymous per-install id an app may send. Without it, readers
     * are told apart by IP + user agent, which merges every app user behind
     * one carrier NAT IP (they all send the same Dart user agent).
     */
    public const INSTALL_ID_HEADER = 'X-Install-Id';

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
        } elseif (! Cache::add('news:viewed:'.$post->id.':'.sha1($this->readerKey($request)), true, self::VIEW_WINDOW_SECONDS)) {
            return;
        }

        NewsPost::query()->whereKey($post->id)->toBase()->increment('view_count');
    }

    private function readerKey(Request $request): string
    {
        $installId = (string) $request->header(self::INSTALL_ID_HEADER, '');

        if (preg_match('/^[A-Za-z0-9-]{8,64}$/', $installId) === 1) {
            return 'install|'.$installId;
        }

        return $request->ip().'|'.$request->userAgent();
    }

    private function isBot(?string $userAgent): bool
    {
        return $userAgent === null || $userAgent === '' || preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }
}
