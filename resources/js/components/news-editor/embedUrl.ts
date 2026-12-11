/**
 * Turn a pasted YouTube / Instagram / X (Twitter) link into the iframe URL
 * WordPress would embed. Every host returned here is in
 * config('news.embed_hosts'), so the server sanitizer keeps the iframe.
 */
export type EmbedInfo = {
    src: string;
    provider: 'youtube' | 'instagram' | 'x';
    width: number;
    height: number;
};

const YOUTUBE_ID = /^[A-Za-z0-9_-]{6,20}$/;

function youtubeId(url: URL): string | null {
    const host = url.hostname.replace(/^(www\.|m\.)/, '');

    if (host === 'youtu.be') {
        return url.pathname.slice(1).split('/')[0] || null;
    }

    if (host !== 'youtube.com' && host !== 'youtube-nocookie.com') {
        return null;
    }

    if (url.pathname === '/watch') {
        return url.searchParams.get('v');
    }

    const match = url.pathname.match(/^\/(?:shorts|live|embed)\/([^/?#]+)/);

    return match ? match[1] : null;
}

export function embedFromUrl(raw: string): EmbedInfo | null {
    const text = raw.trim();

    if (!/^https?:\/\/\S+$/i.test(text)) {
        return null;
    }

    let url: URL;

    try {
        url = new URL(text);
    } catch {
        return null;
    }

    const id = youtubeId(url);

    if (id && YOUTUBE_ID.test(id)) {
        return {
            src: `https://www.youtube.com/embed/${id}`,
            provider: 'youtube',
            width: 560,
            height: 315,
        };
    }

    const host = url.hostname.replace(/^www\./, '');

    if (host === 'instagram.com') {
        const match = url.pathname.match(/^\/(p|reel|tv)\/([A-Za-z0-9_-]+)/);

        if (match) {
            return {
                src: `https://www.instagram.com/${match[1]}/${match[2]}/embed`,
                provider: 'instagram',
                width: 400,
                height: 560,
            };
        }
    }

    if (host === 'twitter.com' || host === 'x.com') {
        const match = url.pathname.match(/^\/[^/]+\/status\/(\d+)/);

        if (match) {
            return {
                src: `https://platform.twitter.com/embed/Tweet.html?id=${match[1]}`,
                provider: 'x',
                width: 550,
                height: 500,
            };
        }
    }

    return null;
}
