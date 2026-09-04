/**
 * Normalizes SVG strings by ensuring required XML namespaces and explicit width/height
 * dimensions so that HTMLImageElement and HTML5 Canvas engines accurately determine
 * intrinsic naturalWidth and naturalHeight.
 */

const SVG_TAG_RE = /<svg\b([^>]*)>/i;
const XMLNS_RE = /\bxmlns\s*=\s*["'][^"']+["']/i;
const WIDTH_RE = /\bwidth\s*=\s*["']([^"']+)["']/i;
const HEIGHT_RE = /\bheight\s*=\s*["']([^"']+)["']/i;
const VIEWBOX_RE =
    /\bviewBox\s*=\s*["']\s*([-\d.]+)[,\s]+([-\d.]+)[,\s]+([-\d.]+)[,\s]+([-\d.]+)\s*["']/i;

const DEFAULT_DIMENSION = 512;

function isValidPixelDimension(value: string | undefined): boolean {
    if (!value) {
        return false;
    }

    const trimmed = value.trim();

    if (
        trimmed.endsWith('%') ||
        trimmed.endsWith('vw') ||
        trimmed.endsWith('vh') ||
        trimmed === 'auto'
    ) {
        return false;
    }

    const num = parseFloat(trimmed);

    return !Number.isNaN(num) && num > 0;
}

export function normalizeSvgString(svgText: string): string {
    const match = svgText.match(SVG_TAG_RE);

    if (!match) {
        return svgText;
    }

    const fullTag = match[0];
    const rawAttributes = match[1];

    const isSelfClosing = rawAttributes.trimEnd().endsWith('/');
    let attributes = isSelfClosing
        ? rawAttributes.trimEnd().slice(0, -1)
        : rawAttributes;

    // 1. Ensure xmlns="http://www.w3.org/2000/svg"
    if (!XMLNS_RE.test(attributes)) {
        attributes += ' xmlns="http://www.w3.org/2000/svg"';
    }

    // 2. Ensure explicit width and height exist so canvas can measure naturalWidth/naturalHeight
    const viewBoxMatch = attributes.match(VIEWBOX_RE);
    let fallbackWidth = DEFAULT_DIMENSION;
    let fallbackHeight = DEFAULT_DIMENSION;

    if (viewBoxMatch) {
        const parsedW = parseFloat(viewBoxMatch[3]);
        const parsedH = parseFloat(viewBoxMatch[4]);

        if (!Number.isNaN(parsedW) && parsedW > 0) {
            fallbackWidth = parsedW;
        }

        if (!Number.isNaN(parsedH) && parsedH > 0) {
            fallbackHeight = parsedH;
        }
    }

    const widthMatch = attributes.match(WIDTH_RE);
    const heightMatch = attributes.match(HEIGHT_RE);

    const hasValidWidth = widthMatch
        ? isValidPixelDimension(widthMatch[1])
        : false;
    const hasValidHeight = heightMatch
        ? isValidPixelDimension(heightMatch[1])
        : false;

    if (widthMatch && !hasValidWidth) {
        attributes = attributes.replace(
            widthMatch[0],
            `width="${fallbackWidth}"`,
        );
    } else if (!widthMatch) {
        attributes += ` width="${fallbackWidth}"`;
    }

    if (heightMatch && !hasValidHeight) {
        attributes = attributes.replace(
            heightMatch[0],
            `height="${fallbackHeight}"`,
        );
    } else if (!heightMatch) {
        attributes += ` height="${fallbackHeight}"`;
    }

    const closing = isSelfClosing ? ' />' : '>';

    return svgText.replace(fullTag, `<svg${attributes}${closing}`);
}

/**
 * Converts a normalized SVG string to an encoded Data URL
 */
export function svgStringToDataUrl(svgText: string): string {
    return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svgText)}`;
}
