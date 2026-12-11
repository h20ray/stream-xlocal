/**
 * Clean HTML pasted from Word, Google Docs or WhatsApp Web before the editor
 * parses it: drop styles, classes, spans' formatting, Office tags and
 * comments, keep only links, images and paragraph alignment. The server
 * sanitizer (NewsHtmlSanitizer) runs again on save.
 */
const DROPPED_TAGS = ['style', 'script', 'meta', 'link', 'title', 'xml'];
const KEPT_ATTRIBUTES = ['href', 'src', 'alt', 'colspan', 'rowspan'];
const ALIGNMENT = /text-align\s*:\s*(center|right)/i;

export function cleanPastedHtml(html: string): string {
    if (typeof DOMParser === 'undefined') {
        return html;
    }

    const doc = new DOMParser().parseFromString(html, 'text/html');

    doc.querySelectorAll(DROPPED_TAGS.join(',')).forEach((node) =>
        node.remove(),
    );

    // Office namespaced tags such as <o:p> carry nothing readable.
    doc.body.querySelectorAll('*').forEach((element) => {
        if (element.tagName.includes(':')) {
            element.replaceWith(...Array.from(element.childNodes));
        }
    });

    const walker = doc.createTreeWalker(doc.body, NodeFilter.SHOW_COMMENT);
    const comments: Node[] = [];

    while (walker.nextNode()) {
        comments.push(walker.currentNode);
    }

    comments.forEach((comment) => comment.parentNode?.removeChild(comment));

    doc.body.querySelectorAll('*').forEach((element) => {
        const alignment = element.getAttribute('style')?.match(ALIGNMENT);

        for (const attribute of Array.from(element.attributes)) {
            if (!KEPT_ATTRIBUTES.includes(attribute.name.toLowerCase())) {
                element.removeAttribute(attribute.name);
            }
        }

        if (alignment && /^(P|H[1-6])$/.test(element.tagName)) {
            element.setAttribute(
                'style',
                `text-align: ${alignment[1].toLowerCase()}`,
            );
        }
    });

    return doc.body.innerHTML;
}
