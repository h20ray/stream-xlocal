/**
 * Pseudo-random generator with seed for deterministic generative patterns
 */
export function createPrng(seed: number = 42): () => number {
    let s = seed % 2147483647;

    if (s <= 0) {
        s += 2147483646;
    }

    return () => {
        s = (s * 16807) % 2147483647;

        return (s - 1) / 2147483646;
    };
}
