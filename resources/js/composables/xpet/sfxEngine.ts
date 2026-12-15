export interface ToneOptions {
    freq: number;
    endFreq?: number;
    type?: OscillatorType;
    startOffset?: number;
    duration: number;
    gain: number;
    filterFreq?: number;
}

export interface ArpeggioOptions {
    step?: number;
    duration?: number;
    finalDuration?: number;
    gain?: number;
    type?: OscillatorType | ((index: number, len: number) => OscillatorType);
    finalCount?: number;
}

let audioCtx: AudioContext | null = null;

export function getAudioContext(isMuted: boolean): AudioContext | null {
    if (typeof window === 'undefined' || isMuted) {
        return null;
    }

    const AudioCtx =
        window.AudioContext ||
        (
            window as unknown as {
                webkitAudioContext?: typeof AudioContext;
            }
        ).webkitAudioContext;

    if (!AudioCtx) {
        return null;
    }

    if (!audioCtx || audioCtx.state === 'closed') {
        try {
            audioCtx = new AudioCtx();
        } catch {
            return null;
        }
    }

    if (audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {
            // Browser blocked autoplay before user gesture
        });
    }

    return audioCtx;
}

export function scheduleTone(ctx: AudioContext, opts: ToneOptions): void {
    try {
        const now = ctx.currentTime + (opts.startOffset ?? 0);
        const osc = ctx.createOscillator();
        const gainNode = ctx.createGain();
        let filter: BiquadFilterNode | null = null;

        osc.type = opts.type ?? 'sine';
        osc.frequency.setValueAtTime(opts.freq, now);

        if (opts.endFreq !== undefined) {
            osc.frequency.exponentialRampToValueAtTime(
                Math.max(20, opts.endFreq),
                now + opts.duration,
            );
        }

        gainNode.gain.setValueAtTime(0.0001, now);
        gainNode.gain.linearRampToValueAtTime(opts.gain, now + 0.012);
        gainNode.gain.exponentialRampToValueAtTime(0.0001, now + opts.duration);

        if (opts.filterFreq) {
            filter = ctx.createBiquadFilter();
            filter.type = 'lowpass';
            filter.frequency.setValueAtTime(opts.filterFreq, now);
            osc.connect(filter);
            filter.connect(gainNode);
        } else {
            osc.connect(gainNode);
        }

        gainNode.connect(ctx.destination);
        osc.onended = () => {
            try {
                osc.disconnect();
                filter?.disconnect();
                gainNode.disconnect();
            } catch {
                // ignore already-disconnected nodes
            }
        };
        osc.start(now);
        osc.stop(now + opts.duration + 0.02);
    } catch {
        // ignore Web Audio errors (e.g. closed context or invalid timing)
    }
}

export function playArpeggio(
    ctx: AudioContext,
    notes: number[],
    opts: ArpeggioOptions = {},
): void {
    const step = opts.step ?? 0.07;
    const duration = opts.duration ?? 0.2;
    const finalDuration = opts.finalDuration ?? duration;
    const gain = opts.gain ?? 0.17;
    const finalCount = opts.finalCount ?? 1;

    notes.forEach((freq, i) => {
        const isFinal = i >= notes.length - finalCount;
        const type =
            typeof opts.type === 'function'
                ? opts.type(i, notes.length)
                : (opts.type ?? 'triangle');

        scheduleTone(ctx, {
            freq,
            type,
            startOffset: i * step,
            duration: isFinal ? finalDuration : duration,
            gain,
        });
    });
}
