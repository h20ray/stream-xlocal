/**
 * Revoke an object URL only if it is actually a blob URL.
 *
 * Safe to call with null/undefined or non-blob URLs (data URLs, http URLs, etc.).
 */
export function revokeIfBlob(url: string | null | undefined): void {
    if (url?.startsWith('blob:')) {
        URL.revokeObjectURL(url);
    }
}
