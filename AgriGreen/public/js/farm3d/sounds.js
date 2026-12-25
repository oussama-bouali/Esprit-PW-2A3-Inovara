/**
 * AgriGreen 3D — short synthesised sound effects for the farm zones.
 * Uses the Web Audio API only: no audio files are needed.
 */
let ctx = null;
let master = null;
let noiseBuffer = null;
let currentSound = null;

function getContext() {
  if (typeof window === 'undefined') return null;
  const AudioCtx = window.AudioContext || window.webkitAudioContext;
  if (!AudioCtx) return null;
  if (!ctx) {
    ctx = new AudioCtx();
    master = ctx.createGain();
    master.gain.value = 0.7;
    master.connect(ctx.destination);
  }
  if (ctx.state === 'suspended') ctx.resume().catch(() => {});
  return ctx;
}

export function stopZoneSound() {
  if (!currentSound) return;
  const { bus, sources } = currentSound;
  currentSound = null;
  if (!ctx) return;
  try {
    const t = ctx.currentTime;
    bus.gain.cancelScheduledValues(t);
    bus.gain.setTargetAtTime(0, t, 0.03);
  } catch {}
  setTimeout(() => {
    sources.forEach((source) => {
      try { source.stop(); } catch {}
      try { source.disconnect(); } catch {}
    });
    try { bus.disconnect(); } catch {}
  }, 140);
}

function makeTools(bus, start, sources) {
  const track = (node) => sources.push(node);

  const tone = (freq, at, duration, opts = {}) => {
    const t0 = start + at;
    const osc = ctx.createOscillator();
    osc.type = opts.type || 'sine';
    osc.frequency.setValueAtTime(freq, t0);
    if (opts.endFreq) {
      osc.frequency.exponentialRampToValueAtTime(Math.max(1, opts.endFreq), t0 + duration);
    }
    const gain = ctx.createGain();
    const vol = Math.max(0.0001, opts.vol ?? 0.1);
    const attack = Math.min(opts.attack ?? 0.02, duration * 0.4);
    const release = opts.release ?? Math.min(0.35, duration * 0.4);
    gain.gain.setValueAtTime(0.0001, t0);
    gain.gain.exponentialRampToValueAtTime(vol, t0 + attack);
    gain.gain.setValueAtTime(vol, t0 + Math.max(attack, duration - release));
    gain.gain.exponentialRampToValueAtTime(0.0001, t0 + duration);
    if (opts.cutoff) {
      const filter = ctx.createBiquadFilter();
      filter.type = 'lowpass';
      filter.frequency.value = opts.cutoff;
      osc.connect(filter).connect(gain);
    } else {
      osc.connect(gain);
    }
    gain.connect(bus);
    osc.start(t0);
    osc.stop(t0 + duration + 0.05);
    track(osc);
    return osc;
  };

  const noise = (at, duration, opts = {}) => {
    if (!noiseBuffer || noiseBuffer.duration < duration + 0.2) {
      const length = Math.ceil(ctx.sampleRate * 6);
      noiseBuffer = ctx.createBuffer(1, length, ctx.sampleRate);
      const data = noiseBuffer.getChannelData(0);
      for (let i = 0; i < length; i++) data[i] = Math.random() * 2 - 1;
    }
    const t0 = start + at;
    const source = ctx.createBufferSource();
    source.buffer = noiseBuffer;
    const filter = ctx.createBiquadFilter();
    filter.type = opts.type || 'bandpass';
    filter.Q.value = opts.q ?? 1;
    filter.frequency.setValueAtTime(opts.freq ?? 800, t0);
    if (opts.endFreq) {
      filter.frequency.exponentialRampToValueAtTime(Math.max(20, opts.endFreq), t0 + duration);
    }
    const gain = ctx.createGain();
    const vol = Math.max(0.0001, opts.vol ?? 0.05);
    const attack = Math.min(opts.attack ?? 0.08, duration * 0.4);
    const release = opts.release ?? Math.min(0.4, duration * 0.4);
    gain.gain.setValueAtTime(0.0001, t0);
    gain.gain.exponentialRampToValueAtTime(vol, t0 + attack);
    gain.gain.setValueAtTime(vol, t0 + Math.max(attack, duration - release));
    gain.gain.exponentialRampToValueAtTime(0.0001, t0 + duration);
    source.connect(filter).connect(gain).connect(bus);
    source.start(t0);
    source.stop(t0 + duration + 0.05);
    track(source);
    return source;
  };

  return { tone, noise };
}

export function playZoneSound(zoneId) {
  if (!getContext()) return;
  stopZoneSound();

  const bus = ctx.createGain();
  bus.gain.value = 0.85;
  bus.connect(master);
  const start = ctx.currentTime + 0.02;
  const sources = [];
  const { tone, noise } = makeTools(bus, start, sources);
  currentSound = { bus, sources };

  const effects = {
    // Tractor starter click, then the diesel engine revs up and settles (~3.7 s).
    equipements() {
      noise(0, 0.14, { vol: 0.09, type: 'bandpass', freq: 1400, q: 0.8, attack: 0.005, release: 0.06 });
      tone(30, 0, 1.2, { type: 'sawtooth', vol: 0.2, endFreq: 92, attack: 0.16, release: 0.25, cutoff: 430 });
      tone(89, 1.05, 2.65, { type: 'sawtooth', vol: 0.15, endFreq: 74, attack: 0.12, release: 1.05, cutoff: 380 });
      tone(45, 0.1, 3.3, { type: 'triangle', vol: 0.12, endFreq: 37, attack: 0.25, release: 1.1 });
      noise(0.1, 3.3, { vol: 0.04, type: 'bandpass', freq: 110, endFreq: 230, q: 0.7, attack: 0.25, release: 1.15 });
      [0.35, 0.65, 0.95, 1.3, 1.65].forEach((t, i) => noise(t, 0.06, {
        vol: 0.025, type: 'bandpass', freq: 520 + i * 35, q: 1.2, attack: 0.005, release: 0.04,
      }));
    },

    // Running water with drops (~3.4 s).
    irrigation() {
      noise(0, 3.4, { vol: 0.075, type: 'bandpass', freq: 650, endFreq: 1050, q: 0.7, attack: 0.3, release: 0.9 });
      noise(0.25, 3.0, { vol: 0.03, type: 'highpass', freq: 1700, q: 0.5, attack: 0.35, release: 0.8 });
      [0.3, 0.62, 0.95, 1.28, 1.62, 1.95, 2.3, 2.66, 3.0].forEach((t, i) => {
        tone(1050 + (i % 3) * 160, t, 0.11, { vol: 0.05, endFreq: 480 + (i % 2) * 70, attack: 0.005, release: 0.085 });
      });
    },

    // Breeze through the crops and birdsong (~3.2 s).
    parcelles() {
      noise(0, 3.3, { vol: 0.05, type: 'lowpass', freq: 620, endFreq: 420, q: 0.4, attack: 0.5, release: 1.0 });
      noise(0.4, 2.5, { vol: 0.022, type: 'bandpass', freq: 2300, endFreq: 1700, q: 0.6, attack: 0.6, release: 0.8 });
      const chirp = (at, base) => {
        tone(base, at, 0.09, { vol: 0.045, endFreq: base * 1.35, attack: 0.01, release: 0.05 });
        tone(base * 1.18, at + 0.11, 0.12, { vol: 0.038, endFreq: base * 0.85, attack: 0.01, release: 0.07 });
      };
      chirp(0.45, 1900);
      chirp(0.75, 2100);
      chirp(1.55, 1750);
      chirp(2.4, 2000);
    },

    // Coins and a soft cash chime (~2.3 s).
    depenses() {
      noise(0, 0.12, { vol: 0.05, type: 'highpass', freq: 3000, q: 0.5, attack: 0.005, release: 0.09 });
      const coin = (at, freq, duration, vol) => {
        tone(freq, at, duration, { vol, attack: 0.004, release: duration * 0.85 });
        tone(freq * 1.5, at, duration * 0.65, { vol: vol * 0.45, attack: 0.004, release: duration * 0.55 });
      };
      coin(0.02, 1568, 0.55, 0.08);
      coin(0.14, 2093, 0.4, 0.05);
      coin(0.24, 1319, 0.65, 0.065);
      tone(523.25, 0.05, 2.2, { vol: 0.035, attack: 0.08, release: 1.8 });
      tone(783.99, 0.05, 1.9, { vol: 0.025, attack: 0.08, release: 1.5 });
    },

    // Compost whoosh and warm eco tones (~3.0 s).
    residus() {
      noise(0, 1.7, { vol: 0.055, type: 'bandpass', freq: 320, endFreq: 1400, q: 0.9, attack: 0.18, release: 0.75 });
      noise(0.55, 2.5, { vol: 0.035, type: 'lowpass', freq: 900, endFreq: 520, q: 0.5, attack: 0.35, release: 1.1 });
      [392, 523.25, 659.25].forEach((f, i) => tone(f, 0.25 + i * 0.18, 2.4 - i * 0.15, {
        vol: 0.05, attack: 0.02, release: 1.8,
      }));
    },

    // Soft garden chime (~2.5 s).
    conseils() {
      noise(0, 2.2, { vol: 0.02, type: 'bandpass', freq: 900, endFreq: 1400, q: 0.5, attack: 0.5, release: 1.2 });
      [523.25, 659.25, 783.99, 1046.5].forEach((f, i) => tone(f, 0.04 + i * 0.16, 2.6 - i * 0.2, {
        vol: 0.055, attack: 0.015, release: 2.0,
      }));
    },
  };

  (effects[zoneId] || effects.conseils)();
}
