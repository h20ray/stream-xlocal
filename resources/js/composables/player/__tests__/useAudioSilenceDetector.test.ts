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
        detector.resetAudioNodesForTesting();
    });

    afterEach(() => {
        detector.resetAudioNodesForTesting();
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

    describe('monitoring with Web Audio mock', () => {
        let mockAudio: HTMLAudioElement;
        let mockAnalyser: any;
        let mockContext: any;
        const mockStation: any = { id: 1, name: 'Test Station', slug: 'test' };

        beforeEach(() => {
            mockAudio = {
                currentSrc: 'http://localhost/radio/test/live-stream',
                src: 'http://localhost/radio/test/live-stream',
                crossOrigin: 'anonymous',
                paused: false,
                muted: false,
                currentTime: 5,
            } as any;

            mockAnalyser = {
                fftSize: 64,
                frequencyBinCount: 32,
                smoothingTimeConstant: 0.2,
                connect: vi.fn(),
                getByteTimeDomainData: vi.fn((arr: Uint8Array) => {
                    // Default to silent array (all 128)
                    arr.fill(128);
                }),
            };

            mockContext = {
                state: 'suspended',
                resume: vi.fn().mockImplementation(async () => {
                    mockContext.state = 'running';
                }),
                createAnalyser: vi.fn(() => mockAnalyser),
                createMediaElementSource: vi.fn(() => ({
                    connect: vi.fn(),
                    disconnect: vi.fn(),
                })),
                destination: {},
            };

            class MockAudioContext {
                constructor() {
                    return mockContext;
                }
            }

            vi.stubGlobal('AudioContext', MockAudioContext);
            (window as any).AudioContext = MockAudioContext;
        });

        it('resumes suspended AudioContext and detects dead air after 12 seconds', async () => {
            const onSilence = vi.fn();

            detector.startMonitoring(mockAudio, mockStation, onSilence);
            expect(detector.isMonitoring.value).toBe(true);
            expect(mockContext.resume).toHaveBeenCalled();

            // Simulate 11 seconds of silence
            await vi.advanceTimersByTimeAsync(11000);
            expect(detector.silenceDuration.value).toBe(11);
            expect(onSilence).not.toHaveBeenCalled();

            // 12th second triggers onSilenceDetected callback
            await vi.advanceTimersByTimeAsync(1000);
            expect(detector.silenceDuration.value).toBe(12);
            expect(onSilence).toHaveBeenCalledWith(mockStation);
        });

        it('resets silence duration when active audio waveform is observed', async () => {
            const onSilence = vi.fn();

            detector.startMonitoring(mockAudio, mockStation, onSilence);

            // 5 seconds of silence
            await vi.advanceTimersByTimeAsync(5000);
            expect(detector.silenceDuration.value).toBe(5);

            // Waveform becomes active (music plays)
            mockAnalyser.getByteTimeDomainData.mockImplementation(
                (arr: Uint8Array) => {
                    arr.fill(160); // active amplitude
                },
            );

            await vi.advanceTimersByTimeAsync(1000);
            expect(detector.silenceDuration.value).toBe(0);

            // Another 10 seconds of active music -> never triggers
            await vi.advanceTimersByTimeAsync(10000);
            expect(detector.silenceDuration.value).toBe(0);
            expect(onSilence).not.toHaveBeenCalled();
        });

        it('does not count silence when audio is paused or muted', async () => {
            const onSilence = vi.fn();

            detector.startMonitoring(mockAudio, mockStation, onSilence);

            await vi.advanceTimersByTimeAsync(5000);
            expect(detector.silenceDuration.value).toBe(5);

            // User pauses
            Object.defineProperty(mockAudio, 'paused', {
                value: true,
                configurable: true,
            });
            await vi.advanceTimersByTimeAsync(10000);
            expect(detector.silenceDuration.value).toBe(0);
            expect(onSilence).not.toHaveBeenCalled();
        });
    });
});
