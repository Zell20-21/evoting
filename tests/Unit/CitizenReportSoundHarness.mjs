import assert from 'node:assert/strict';
import { initCitizenReportSound } from '../../resources/js/components/citizen-report-sound.js';

const timers = new Map();
let nextTimerId = 1;

globalThis.setTimeout = (callback) => {
    const id = nextTimerId++;
    timers.set(id, callback);
    return id;
};

globalThis.clearTimeout = (id) => {
    timers.delete(id);
};

class FakeAudioParam {
    constructor() {
        this.calls = [];
    }

    setValueAtTime(value, time) {
        this.calls.push({ method: 'setValueAtTime', value, time });
    }

    exponentialRampToValueAtTime(value, time) {
        this.calls.push({ method: 'exponentialRampToValueAtTime', value, time });
    }
}

class FakeAudioContext {
    static instances = [];

    constructor() {
        this.state = 'running';
        this.currentTime = 10;
        this.destination = {};
        this.oscillators = [];
        this.gains = [];
        this.closeCalls = 0;
        this.resumeCalls = 0;
        FakeAudioContext.instances.push(this);
    }

    createOscillator() {
        const oscillator = {
            frequency: new FakeAudioParam(),
            connectCalls: 0,
            startCalls: [],
            stopCalls: [],
            connect(target) {
                this.connectCalls++;
                this.connectedTo = target;
            },
            start(time) {
                this.startCalls.push(time);
            },
            stop(time) {
                this.stopCalls.push(time);
            },
        };
        this.oscillators.push(oscillator);
        return oscillator;
    }

    createGain() {
        const gain = {
            gain: new FakeAudioParam(),
            connectCalls: 0,
            connect(target) {
                this.connectCalls++;
                this.connectedTo = target;
            },
        };
        this.gains.push(gain);
        return gain;
    }

    close() {
        this.closeCalls++;
        this.state = 'closed';
        return Promise.resolve();
    }

    resume() {
        this.resumeCalls++;
        this.state = 'running';
        return Promise.resolve();
    }
}

const listeners = new Map();
const trigger = {
    dataset: {},
    addEventListener(type, callback) {
        const callbacks = listeners.get(type) || [];
        callbacks.push(callback);
        listeners.set(type, callbacks);
    },
    click() {
        (listeners.get('click') || []).forEach((callback) => callback());
    },
};

globalThis.window = { AudioContext: FakeAudioContext };
globalThis.document = {
    querySelector(selector) {
        return selector === '#fabCitizenReport' ? trigger : null;
    },
};

initCitizenReportSound();
initCitizenReportSound();
assert.equal(listeners.get('click').length, 1, 'Audio listener must initialize only once');

trigger.click();
const firstContext = FakeAudioContext.instances[0];
assert.equal(firstContext.oscillators.length, 2, 'One tap must schedule exactly two tones');
assert.deepEqual(
    firstContext.oscillators.map((oscillator) => oscillator.frequency.calls[0].value),
    [523.25, 783.99],
    'Chime frequencies must remain soft two-note feedback'
);
assert.equal(firstContext.oscillators[0].type, 'sine');
assert.equal(firstContext.oscillators[0].connectCalls, 1);
assert.equal(firstContext.gains[0].connectCalls, 1);
assert.equal(firstContext.gains[0].gain.calls.filter((call) => call.method === 'exponentialRampToValueAtTime').length, 2);
assert.equal(firstContext.oscillators[1].startCalls[0] > firstContext.oscillators[0].startCalls[0], true);
assert.equal(timers.size, 1, 'One cleanup timer must own the active chime');

trigger.click();
const secondContext = FakeAudioContext.instances[1];
assert.equal(firstContext.closeCalls, 1, 'A rapid repeated tap must stop the previous chime');
assert.equal(secondContext.oscillators.length, 2);
assert.equal(timers.size, 1, 'Repeated taps must not accumulate cleanup timers');

const cleanup = timers.values().next().value;
cleanup();
assert.equal(secondContext.state, 'closed', 'Cleanup must close the active AudioContext');

window.AudioContext = undefined;
window.webkitAudioContext = undefined;
assert.doesNotThrow(() => trigger.click(), 'Missing Web Audio support must not block the click');

class SuspendedAudioContext extends FakeAudioContext {
    constructor() {
        super();
        this.state = 'suspended';
    }
}

window.AudioContext = SuspendedAudioContext;
trigger.click();
const suspendedContext = FakeAudioContext.instances.at(-1);
assert.equal(suspendedContext.resumeCalls, 1, 'A suspended context must resume inside the user gesture');
assert.doesNotThrow(() => trigger.click(), 'Replacing a suspended chime must remain safe');

console.log('Citizen report sound harness passed: initialization, envelopes, cleanup, repeated taps, fallback, and suspended context.');
