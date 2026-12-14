import { describe, expect, it } from 'vitest';
import {
    ANDORU_TEXT_EFFECT_CATEGORIES,
    ANDORU_TEXT_EFFECT_IDS,
    ANDORU_TEXT_EFFECTS,
    LEGACY_TEXT_EFFECT_FALLBACKS,
    normalizeAndoruTextEffectId,
    resolveAndoruTextEffect,
} from '../andoruTextFxCatalog';

describe('andoruTextFxCatalog', () => {
    it('contains exactly 22 curated effects with unique IDs across all categories', () => {
        expect(ANDORU_TEXT_EFFECTS).toHaveLength(22);
        expect(new Set(ANDORU_TEXT_EFFECT_IDS).size).toBe(22);

        const categories = new Set(
            ANDORU_TEXT_EFFECTS.map((fx) => fx.category),
        );

        for (const cat of ANDORU_TEXT_EFFECT_CATEGORIES) {
            expect(categories.has(cat)).toBe(true);
        }
    });

    it('resolves none, empty, and unknown IDs safely to null / none', () => {
        expect(resolveAndoruTextEffect(null)).toBeNull();
        expect(resolveAndoruTextEffect('')).toBeNull();
        expect(resolveAndoruTextEffect('none')).toBeNull();
        expect(resolveAndoruTextEffect('non_existent_fx')).toBeNull();

        expect(normalizeAndoruTextEffectId(null)).toBe('none');
        expect(normalizeAndoruTextEffectId('none')).toBe('none');
        expect(normalizeAndoruTextEffectId('non_existent_fx')).toBe('none');
    });

    it('maps every retired legacy effect ID to a valid curated effect', () => {
        const legacyIds = Object.keys(LEGACY_TEXT_EFFECT_FALLBACKS);
        expect(legacyIds).toHaveLength(53);

        for (const legacyId of legacyIds) {
            const resolved = resolveAndoruTextEffect(legacyId);
            expect(resolved).not.toBeNull();
            expect(ANDORU_TEXT_EFFECT_IDS).toContain(resolved!.id);
            expect(normalizeAndoruTextEffectId(legacyId)).toBe(resolved!.id);
        }
    });
});
