import { describe, expect, it } from 'vitest';
import { replaceTokens } from '../useDateFormatter';

describe('replaceTokens', () => {
    it('does not re-replace letters inside substituted month names', () => {
        expect(
            replaceTokens('j F Y', {
                j: '11',
                F: 'December',
                m: '12',
                Y: '2026',
            }),
        ).toBe('11 December 2026');
        expect(
            replaceTokens('d M Y', { d: '05', M: 'May', m: '05', Y: '2026' }),
        ).toBe('05 May 2026');
    });

    it('keeps separators and unknown letters as they are', () => {
        expect(replaceTokens('H:i', { H: '09', i: '30' })).toBe('09:30');
        expect(replaceTokens('Y-m-d T', { Y: '2026', m: '12', d: '11' })).toBe(
            '2026-12-11 T',
        );
    });
});
