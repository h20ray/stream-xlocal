import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import {
    calculateWaveformAmplitude,
    useAudioSilenceDetector,
} from '../useAudioSilenceDetector';

describe('useAudioSilenceDetector', () => {
    let detector: ReturnType<typeof useAudioSilenceDetector>;

    beforeEach(() => {
        vi.useFakeTimers();
        detector = useAudioSilenceDetector();
        detector.stopMonitoring();
    });

    afterEach(() => {
        detector.stopMonitoring();
        vi.restoreAllMocks();
        vi.useRealTimers();
    });

    describe('calculateWaveformAmplitude', () => {
        it('returns 0 for empty array', () => {
            expect(calculateWaveformAmplitude(new Uint8Array(0))).toBe(0);
        });

        it('returns 0 for completely flat silence (all 128)', () => {
            const flatSilence = new Uint8Array([128, 128, 128, 128]);
            expect(calculateWaveformAmplitude(flatSilence)).toBe(0);
        });

        it('returns average deviation for active audio waveforms', () => {
            const activeWaveform = new Uint8Array([128, 150, 100, 128]);
            // deviations: |128-128|=0, |150-128|=22, |100-128|=28, |128-128|=0 -> avg = (0+22+28+0)/4 = 12.5
            expect(calculateWaveformAmplitude(activeWaveform)).toBe(12.5);
        });
    });

    describe('lifecycle', () => {
        it('initializes in stopped state and resets duration', () => {
            expect(detector.isMonitoring.value).toBe(false);
            expect(detector.silenceDuration.value).toBe(0);
        });

        it('stops monitoring cleanly on stopMonitoring call', () => {
            detector.stopMonitoring();
            expect(detector.isMonitoring.value).toBe(false);
            expect(detector.silenceDuration.value).toBe(0);
        });
    });
});
