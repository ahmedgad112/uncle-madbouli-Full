const STORAGE_KEY = 'new-order-sound-enabled';

let audioContext: AudioContext | null = null;
let unlockBound = false;

type WindowWithWebkitAudio = Window & {
    webkitAudioContext?: typeof AudioContext;
};

function getAudioContext(): AudioContext | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const AudioContextClass =
        window.AudioContext ??
        (window as WindowWithWebkitAudio).webkitAudioContext;

    if (!AudioContextClass) {
        return null;
    }

    audioContext ??= new AudioContextClass();

    return audioContext;
}

async function resumeAudioContext(): Promise<boolean> {
    const context = getAudioContext();

    if (!context) {
        return false;
    }

    if (context.state === 'suspended') {
        try {
            await context.resume();
        } catch {
            return false;
        }
    }

    return context.state === 'running';
}

function bindUnlockListeners(): void {
    if (unlockBound || typeof window === 'undefined') {
        return;
    }

    unlockBound = true;

    const unlock = () => {
        void resumeAudioContext();
    };

    window.addEventListener('pointerdown', unlock, { passive: true });
    window.addEventListener('keydown', unlock);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            void resumeAudioContext();
        }
    });
}

export function isNewOrderSoundEnabled(): boolean {
    if (typeof window === 'undefined') {
        return true;
    }

    return window.localStorage.getItem(STORAGE_KEY) !== 'false';
}

export function setNewOrderSoundEnabled(enabled: boolean): void {
    if (typeof window === 'undefined') {
        return;
    }

    window.localStorage.setItem(STORAGE_KEY, enabled ? 'true' : 'false');
}

function playTone(
    context: AudioContext,
    frequency: number,
    startTime: number,
    duration: number,
    volume = 0.22,
): void {
    const oscillator = context.createOscillator();
    const gain = context.createGain();

    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(frequency, startTime);

    gain.gain.setValueAtTime(0.0001, startTime);
    gain.gain.exponentialRampToValueAtTime(volume, startTime + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, startTime + duration);

    oscillator.connect(gain);
    gain.connect(context.destination);

    oscillator.start(startTime);
    oscillator.stop(startTime + duration + 0.02);
}

export async function playNewOrderAlertSound(): Promise<boolean> {
    bindUnlockListeners();

    if (!isNewOrderSoundEnabled()) {
        return false;
    }

    const ready = await resumeAudioContext();
    const context = getAudioContext();

    if (!ready || !context) {
        return false;
    }

    const start = context.currentTime + 0.02;

    playTone(context, 880, start, 0.16, 0.24);
    playTone(context, 1175, start + 0.18, 0.18, 0.26);
    playTone(context, 880, start + 0.42, 0.16, 0.24);
    playTone(context, 1319, start + 0.62, 0.28, 0.28);
    playTone(context, 880, start + 1.05, 0.16, 0.24);
    playTone(context, 1175, start + 1.23, 0.22, 0.26);

    return true;
}

export function initializeNewOrderAlertSound(): void {
    bindUnlockListeners();
    void resumeAudioContext();
}
