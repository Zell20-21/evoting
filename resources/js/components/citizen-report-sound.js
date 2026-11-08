let activeContext = null;
let cleanupTimer = null;

function stopActiveChime() {
    if (cleanupTimer) {
        clearTimeout(cleanupTimer);
        cleanupTimer = null;
    }

    if (activeContext && activeContext.state !== 'closed') {
        activeContext.close().catch(() => {});
    }

    activeContext = null;
}

export function playCitizenReportSound() {
    const AudioContextConstructor = window.AudioContext || window.webkitAudioContext;

    if (!AudioContextConstructor) {
        return false;
    }

    stopActiveChime();

    try {
        const context = new AudioContextConstructor();
        activeContext = context;

        const notes = [
            { frequency: 523.25, offset: 0, duration: 0.16, volume: 0.05 },
            { frequency: 783.99, offset: 0.085, duration: 0.19, volume: 0.04 },
        ];

        notes.forEach((note) => {
            const startAt = context.currentTime + 0.01 + note.offset;
            const oscillator = context.createOscillator();
            const gain = context.createGain();

            oscillator.type = 'sine';
            oscillator.frequency.setValueAtTime(note.frequency, startAt);
            gain.gain.setValueAtTime(0.0001, startAt);
            gain.gain.exponentialRampToValueAtTime(note.volume, startAt + 0.018);
            gain.gain.exponentialRampToValueAtTime(0.0001, startAt + note.duration);

            oscillator.connect(gain);
            gain.connect(context.destination);
            oscillator.start(startAt);
            oscillator.stop(startAt + note.duration + 0.02);
        });

        if (context.state === 'suspended') {
            context.resume().catch(() => stopActiveChime());
        }

        cleanupTimer = setTimeout(stopActiveChime, 500);
        return true;
    } catch {
        stopActiveChime();
        return false;
    }
}

export function initCitizenReportSound(root = document) {
    const trigger = root.querySelector('#fabCitizenReport');

    if (!trigger || trigger.dataset.citizenReportSoundInitialized === 'true') {
        return;
    }

    trigger.dataset.citizenReportSoundInitialized = 'true';
    trigger.addEventListener('click', () => {
        playCitizenReportSound();
    });
}
