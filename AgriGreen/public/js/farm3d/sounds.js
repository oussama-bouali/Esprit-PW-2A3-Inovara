/**
 * AgriGreen 3D — procedural Web Audio sound effects for each agricultural module.
 * Pure Web Audio API synthesis: works offline and under strict CSP without audio files.
 */
let ctx = null;
let master = null;
let compressor = null;
let whiteNoiseBuffer = null;
let pinkNoiseBuffer = null;
let currentSound = null;
let playToken = 0;

function getContext() {
  if (typeof window === 'undefined') return null;
  const AudioCtx = window.AudioContext || window.webkitAudioContext;
  if (!AudioCtx) return null;
  if (!ctx) {
    ctx = new AudioCtx();
    compressor = ctx.createDynamicsCompressor();
    compressor.threshold.value = -16;
    compressor.knee.value = 18;
    compressor.ratio.value = 4;
    compressor.attack.value = 0.004;
    compressor.release.value = 0.15;

    master = ctx.createGain();
    master.gain.value = 0.8;
    compressor.connect(master);
    master.connect(ctx.destination);
  }
  return ctx;
}

function getNoiseBuffer(kind = 'white') {
  const sampleRate = ctx.sampleRate;
  const length = Math.ceil(sampleRate * 6);

  if (kind === 'pink') {
    if (pinkNoiseBuffer && pinkNoiseBuffer.sampleRate === sampleRate) {
      return pinkNoiseBuffer;
    }
    pinkNoiseBuffer = ctx.createBuffer(1, length, sampleRate);
    const data = pinkNoiseBuffer.getChannelData(0);
    let b0 = 0;
    let b1 = 0;
    let b2 = 0;
    let b3 = 0;
    let b4 = 0;
    let b5 = 0;
    let b6 = 0;
    for (let i = 0; i < length; i++) {
      const white = Math.random() * 2 - 1;
      b0 = 0.99886 * b0 + white * 0.0555179;
      b1 = 0.99332 * b1 + white * 0.0750759;
      b2 = 0.96900 * b2 + white * 0.1538520;
      b3 = 0.86650 * b3 + white * 0.3104856;
      b4 = 0.55000 * b4 + white * 0.5329522;
      b5 = -0.7616 * b5 - white * 0.0168980;
      data[i] = (b0 + b1 + b2 + b3 + b4 + b5 + b6 + white * 0.5362) * 0.11;
      b6 = white * 0.115926;
    }
    return pinkNoiseBuffer;
  }

  if (whiteNoiseBuffer && whiteNoiseBuffer.sampleRate === sampleRate) {
    return whiteNoiseBuffer;
  }
  whiteNoiseBuffer = ctx.createBuffer(1, length, sampleRate);
  const data = whiteNoiseBuffer.getChannelData(0);
  for (let i = 0; i < length; i++) {
    data[i] = Math.random() * 2 - 1;
  }
  return whiteNoiseBuffer;
}

function createSaturationCurve(amount = 18) {
  const samples = 256;
  const curve = new Float32Array(samples);
  for (let i = 0; i < samples; i++) {
    const x = (i * 2) / samples - 1;
    curve[i] = ((3 + amount) * x * 20 * (Math.PI / 180)) / (Math.PI + amount * Math.abs(x));
  }
  return curve;
}

export function stopZoneSound() {
  playToken++;
  if (!currentSound) return;
  const { bus, nodes } = currentSound;
  currentSound = null;
  if (!ctx) return;
  try {
    const t = ctx.currentTime;
    bus.gain.cancelScheduledValues(t);
    bus.gain.setTargetAtTime(0, t, 0.03);
  } catch {}
  setTimeout(() => {
    nodes.forEach((node) => {
      if (typeof node.stop === 'function') {
        try { node.stop(); } catch {}
      }
      try { node.disconnect(); } catch {}
    });
    try { bus.disconnect(); } catch {}
  }, 140);
}

function makeTools(bus, start, nodes) {
  const track = (node) => {
    nodes.push(node);
    return node;
  };

  const applyEnvelope = (gainParam, t0, duration, vol, attackOpt, releaseOpt) => {
    const safeDur = Math.max(0.015, duration);
    const attack = Math.min(attackOpt ?? 0.015, safeDur * 0.45);
    const release = Math.min(releaseOpt ?? Math.min(0.3, safeDur * 0.45), safeDur * 0.55);
    const sustainEnd = Math.max(attack, safeDur - release);
    const peak = Math.max(0.0002, vol);

    gainParam.setValueAtTime(0.0001, t0);
    gainParam.exponentialRampToValueAtTime(peak, t0 + Math.max(0.002, attack));
    gainParam.setValueAtTime(peak, t0 + sustainEnd);
    gainParam.exponentialRampToValueAtTime(0.0001, t0 + safeDur);
  };

  const tone = (freq, at, duration, opts = {}) => {
    const t0 = start + at;
    const osc = track(ctx.createOscillator());
    osc.type = opts.type || 'sine';
    osc.frequency.setValueAtTime(Math.max(10, freq), t0);
    if (opts.endFreq) {
      osc.frequency.exponentialRampToValueAtTime(Math.max(10, opts.endFreq), t0 + duration);
    }

    const gain = track(ctx.createGain());
    applyEnvelope(gain.gain, t0, duration, opts.vol ?? 0.1, opts.attack, opts.release);

    let head = osc;
    if (opts.drive) {
      const shaper = track(ctx.createWaveShaper());
      shaper.curve = createSaturationCurve(opts.drive);
      shaper.oversample = '2x';
      head.connect(shaper);
      head = shaper;
    }

    if (opts.cutoff) {
      const filter = track(ctx.createBiquadFilter());
      filter.type = opts.filterType || 'lowpass';
      filter.Q.value = opts.q ?? 1;
      filter.frequency.setValueAtTime(opts.cutoff, t0);
      if (opts.endCutoff) {
        filter.frequency.exponentialRampToValueAtTime(Math.max(30, opts.endCutoff), t0 + duration);
      }
      head.connect(filter);
      head = filter;
    }

    head.connect(gain).connect(bus);
    osc.start(t0);
    osc.stop(t0 + duration + 0.06);
    return { osc, gain };
  };

  const noise = (at, duration, opts = {}) => {
    const t0 = start + at;
    const source = track(ctx.createBufferSource());
    source.buffer = getNoiseBuffer(opts.color || 'pink');
    source.loop = true;

    const filter = track(ctx.createBiquadFilter());
    filter.type = opts.type || 'bandpass';
    filter.Q.value = opts.q ?? 1;
    filter.frequency.setValueAtTime(opts.freq ?? 800, t0);
    if (opts.endFreq) {
      filter.frequency.exponentialRampToValueAtTime(Math.max(30, opts.endFreq), t0 + duration);
    }

    const gain = track(ctx.createGain());
    applyEnvelope(gain.gain, t0, duration, opts.vol ?? 0.06, opts.attack, opts.release);

    source.connect(filter).connect(gain).connect(bus);
    source.start(t0, Math.random() * 1.5);
    source.stop(t0 + duration + 0.06);
    return { source, filter, gain };
  };

  // Frequency-modulated tone for natural bird chirps and mechanical transients.
  const fmTone = (carrierFreq, modFreq, modDepth, at, duration, opts = {}) => {
    const t0 = start + at;
    const carrier = track(ctx.createOscillator());
    carrier.type = opts.type || 'sine';
    carrier.frequency.setValueAtTime(carrierFreq, t0);
    if (opts.endFreq) {
      carrier.frequency.exponentialRampToValueAtTime(Math.max(20, opts.endFreq), t0 + duration);
    }

    const mod = track(ctx.createOscillator());
    mod.type = 'sine';
    mod.frequency.setValueAtTime(modFreq, t0);

    const modGain = track(ctx.createGain());
    modGain.gain.setValueAtTime(modDepth, t0);

    const outGain = track(ctx.createGain());
    applyEnvelope(outGain.gain, t0, duration, opts.vol ?? 0.06, opts.attack, opts.release);

    mod.connect(modGain).connect(carrier.frequency);
    carrier.connect(outGain).connect(bus);

    mod.start(t0);
    carrier.start(t0);
    mod.stop(t0 + duration + 0.05);
    carrier.stop(t0 + duration + 0.05);
  };

  // Metallic chime/coin hit using realistic inharmonic partials.
  const metallicHit = (baseFreq, at, duration, vol = 0.08) => {
    const partials = [
      [1.0, 1.0, 1.0],
      [2.17, 0.55, 0.65],
      [3.43, 0.28, 0.42],
    ];
    partials.forEach(([ratio, amp, durScale]) => {
      tone(baseFreq * ratio, at, duration * durScale, {
        type: 'sine',
        vol: vol * amp,
        attack: 0.002,
        release: duration * durScale * 0.88,
      });
    });
  };

  return { tone, noise, fmTone, metallicHit, track };
}

function buildEffects(tools, start, bus) {
  const { tone, noise, fmTone, metallicHit, track } = tools;

  return {
    // 1. Équipements — Tractor ignition click, diesel starter cranking, engine catch & idle (~3.35 s).
    equipements() {
      // Key turn & starter solenoid snap.
      noise(0, 0.045, { color: 'white', type: 'bandpass', freq: 2100, q: 1.6, vol: 0.14, attack: 0.002, release: 0.03 });
      tone(175, 0, 0.055, { type: 'triangle', endFreq: 75, vol: 0.18, attack: 0.002, release: 0.04 });

      // Five rhythmic diesel starter compression strokes ("chug... chug... chug-chug-chug!").
      const crankTimes = [0.07, 0.27, 0.46, 0.63, 0.79];
      crankTimes.forEach((t, i) => {
        const dur = i >= 3 ? 0.14 : 0.17;
        // Starter motor gear whine rising slightly as flywheel spins up.
        tone(185 + i * 16, t, dur, {
          type: 'sawtooth',
          endFreq: 245 + i * 20,
          vol: 0.085,
          attack: 0.015,
          release: 0.06,
          cutoff: 920,
        });
        // Cylinder compression thump (audible mid-bass punch).
        tone(115 + i * 6, t + 0.01, dur, {
          type: 'triangle',
          endFreq: 58,
          vol: 0.22,
          attack: 0.012,
          release: dur * 0.7,
          drive: 12,
        });
        // Exhaust intake puff.
        noise(t + 0.02, 0.1, {
          color: 'pink',
          type: 'bandpass',
          freq: 360 + i * 28,
          q: 1.1,
          vol: 0.11,
          attack: 0.01,
          release: 0.07,
        });
      });

      // Diesel combustion catch, rev-up, and steady chugging tractor idle (0.94 s -> 3.35 s).
      const engineStart = start + 0.94;
      const engineDur = 2.41;

      const oscPrimary = track(ctx.createOscillator());
      oscPrimary.type = 'sawtooth';
      oscPrimary.frequency.setValueAtTime(56, engineStart);
      oscPrimary.frequency.exponentialRampToValueAtTime(118, engineStart + 0.36);
      oscPrimary.frequency.exponentialRampToValueAtTime(78, engineStart + 0.95);
      oscPrimary.frequency.setValueAtTime(76, engineStart + 1.45);
      oscPrimary.frequency.exponentialRampToValueAtTime(66, engineStart + engineDur);

      const oscHarmonic = track(ctx.createOscillator());
      oscHarmonic.type = 'triangle';
      oscHarmonic.frequency.setValueAtTime(112, engineStart);
      oscHarmonic.frequency.exponentialRampToValueAtTime(236, engineStart + 0.36);
      oscHarmonic.frequency.exponentialRampToValueAtTime(156, engineStart + 0.95);
      oscHarmonic.frequency.exponentialRampToValueAtTime(132, engineStart + engineDur);

      const shaper = track(ctx.createWaveShaper());
      shaper.curve = createSaturationCurve(26);
      shaper.oversample = '2x';

      const engineFilter = track(ctx.createBiquadFilter());
      engineFilter.type = 'lowpass';
      engineFilter.Q.value = 1.8;
      engineFilter.frequency.setValueAtTime(280, engineStart);
      engineFilter.frequency.exponentialRampToValueAtTime(980, engineStart + 0.34);
      engineFilter.frequency.exponentialRampToValueAtTime(460, engineStart + 1.05);
      engineFilter.frequency.exponentialRampToValueAtTime(320, engineStart + engineDur);

      // Cylinder-firing pulse LFO gives the unmistakable "pocka-pocka-pocka" diesel chug.
      const chugLfo = track(ctx.createOscillator());
      chugLfo.type = 'sine';
      chugLfo.frequency.setValueAtTime(12, engineStart);
      chugLfo.frequency.exponentialRampToValueAtTime(24, engineStart + 0.36);
      chugLfo.frequency.exponentialRampToValueAtTime(15.5, engineStart + 0.95);

      const chugDepth = track(ctx.createGain());
      chugDepth.gain.setValueAtTime(0.09, engineStart);
      chugDepth.gain.linearRampToValueAtTime(0.055, engineStart + 1.1);

      const engineGain = track(ctx.createGain());
      engineGain.gain.setValueAtTime(0.0001, engineStart);
      engineGain.gain.exponentialRampToValueAtTime(0.24, engineStart + 0.08);
      engineGain.gain.setValueAtTime(0.2, engineStart + 0.55);
      engineGain.gain.setValueAtTime(0.16, engineStart + 1.35);
      engineGain.gain.exponentialRampToValueAtTime(0.0001, engineStart + engineDur);

      const primaryGain = track(ctx.createGain());
      primaryGain.gain.value = 0.72;
      const harmonicGain = track(ctx.createGain());
      harmonicGain.gain.value = 0.45;

      oscPrimary.connect(primaryGain).connect(shaper);
      oscHarmonic.connect(harmonicGain).connect(shaper);
      shaper.connect(engineFilter).connect(engineGain).connect(bus);

      chugLfo.connect(chugDepth).connect(engineGain.gain);

      oscPrimary.start(engineStart);
      oscHarmonic.start(engineStart);
      chugLfo.start(engineStart);
      oscPrimary.stop(engineStart + engineDur + 0.06);
      oscHarmonic.stop(engineStart + engineDur + 0.06);
      chugLfo.stop(engineStart + engineDur + 0.06);

      // Exhaust rumble & diesel rattle noise layer during rev-up & idle.
      noise(0.94, 0.55, { color: 'pink', type: 'bandpass', freq: 240, endFreq: 540, q: 0.9, vol: 0.14, attack: 0.04, release: 0.25 });
      noise(1.35, 1.95, { color: 'pink', type: 'lowpass', freq: 380, endFreq: 240, q: 0.7, vol: 0.09, attack: 0.1, release: 0.95 });
    },

    // 2. Irrigation & Eau — Valve engage, rotating farm sprinkler bursts & upward water droplets (~3.1 s).
    irrigation() {
      // Brass valve click & quick pump prime.
      noise(0, 0.05, { color: 'white', type: 'bandpass', freq: 1850, q: 2.0, vol: 0.09, attack: 0.002, release: 0.03 });
      tone(105, 0.02, 0.22, { type: 'triangle', endFreq: 145, vol: 0.07, attack: 0.02, release: 0.12 });

      // Steady pressurized water stream.
      noise(0.06, 2.95, { color: 'pink', type: 'bandpass', freq: 820, endFreq: 1120, q: 0.65, vol: 0.11, attack: 0.2, release: 0.85 });
      noise(0.15, 2.8, { color: 'white', type: 'highpass', freq: 2600, q: 0.5, vol: 0.035, attack: 0.25, release: 0.85 });

      // Iconic rotary / impact sprinkler sweeps ("tss-chk... tss-chk...").
      [0.22, 0.64, 1.06, 1.48, 1.9, 2.34].forEach((t, i) => {
        noise(t, 0.14, {
          color: 'white',
          type: 'bandpass',
          freq: 2700 + (i % 2) * 450,
          endFreq: 1800,
          q: 1.4,
          vol: 0.075,
          attack: 0.008,
          release: 0.09,
        });
        tone(1650 + (i % 2) * 180, t, 0.025, { type: 'triangle', endFreq: 950, vol: 0.035, attack: 0.002, release: 0.02 });
      });

      // Real water droplets sweep UPWARD in pitch as bubbles pop.
      [0.36, 0.78, 1.18, 1.62, 2.08, 2.52].forEach((t, i) => {
        const f0 = 440 + (i % 3) * 90;
        tone(f0, t, 0.055, {
          type: 'sine',
          endFreq: f0 * 2.35,
          vol: 0.065,
          attack: 0.003,
          release: 0.04,
        });
      });
    },

    // 3. Parcelles & Cultures — Warm breeze over wheat/olives & natural songbirds (~3.05 s).
    parcelles() {
      // Two-layer swaying field breeze.
      noise(0, 3.0, { color: 'pink', type: 'lowpass', freq: 540, endFreq: 380, q: 0.5, vol: 0.11, attack: 0.4, release: 0.9 });
      noise(0.25, 2.6, { color: 'pink', type: 'bandpass', freq: 1550, endFreq: 1150, q: 0.9, vol: 0.045, attack: 0.5, release: 0.85 });

      // Realistic songbird phrases using rapid FM vibrato & short organic notes.
      const birdCall = (at, pitch) => {
        fmTone(pitch, 42, 160, at, 0.065, { endFreq: pitch * 1.24, vol: 0.055, attack: 0.008, release: 0.035 });
        fmTone(pitch * 1.15, 48, 190, at + 0.09, 0.085, { endFreq: pitch * 0.94, vol: 0.05, attack: 0.008, release: 0.05 });
      };
      birdCall(0.3, 2550);
      birdCall(0.95, 2850);
      fmTone(2400, 56, 220, 1.75, 0.13, { endFreq: 3050, vol: 0.05, attack: 0.01, release: 0.07 });
      birdCall(2.15, 2650);

      // Gentle warm acoustic chord underneath.
      [261.63, 329.63, 392.0].forEach((f, i) => {
        tone(f, 0.08 + i * 0.05, 2.2, { type: 'triangle', vol: 0.032, attack: 0.04, release: 1.7, cutoff: 900 });
      });
    },

    // 4. Dépenses & Budget — Brief classic "Ka-Ching!" cash register SFX (~1.15 s).
    depenses() {
      // "Ka-": crisp mechanical register latch + quick drawer slide.
      tone(165, 0, 0.055, { type: 'triangle', endFreq: 72, vol: 0.14, attack: 0.002, release: 0.04 });
      noise(0, 0.04, { color: 'white', type: 'bandpass', freq: 2700, q: 1.8, vol: 0.09, attack: 0.002, release: 0.03 });
      noise(0.035, 0.085, { color: 'white', type: 'bandpass', freq: 3400, endFreq: 1900, q: 1.2, vol: 0.075, attack: 0.005, release: 0.05 });

      // "-Ching!": bright metallic striker hit + shimmering two-tone cash register bell.
      metallicHit(1318.51, 0.09, 0.16, 0.08);
      tone(3951.07, 0.135, 0.045, { type: 'sine', vol: 0.045, attack: 0.001, release: 0.038 });
      metallicHit(1975.53, 0.135, 0.95, 0.11);
      metallicHit(2637.02, 0.145, 0.98, 0.095);
    },

    // 5. Résidus Agricoles — Straw/leaf crunch, compost turn & warm woody eco-marimba (~2.85 s).
    residus() {
      // Crisp organic straw / dry leaf crackles.
      const crackles = [
        [0.02, 0.055, 1900],
        [0.09, 0.045, 2600],
        [0.16, 0.065, 1550],
        [0.25, 0.05, 2900],
        [0.34, 0.06, 2100],
        [0.45, 0.05, 1750],
        [0.58, 0.055, 2400],
      ];
      crackles.forEach(([t, dur, freq]) => {
        noise(t, dur, { color: 'white', type: 'bandpass', freq, q: 1.8, vol: 0.085, attack: 0.004, release: dur * 0.75 });
      });

      // Compost scoop / biomass turn swoosh.
      noise(0.05, 1.15, { color: 'pink', type: 'bandpass', freq: 240, endFreq: 760, q: 0.85, vol: 0.11, attack: 0.12, release: 0.55 });
      noise(0.65, 1.4, { color: 'pink', type: 'lowpass', freq: 520, endFreq: 260, q: 0.6, vol: 0.065, attack: 0.15, release: 0.8 });

      // Earthy wooden marimba eco-cadence (D4 -> F#4 -> A4).
      [293.66, 369.99, 440.0].forEach((f, i) => {
        const at = 0.78 + i * 0.19;
        tone(f, at, 1.4 - i * 0.1, { type: 'sine', vol: 0.085, attack: 0.004, release: 1.1 });
        tone(f * 3.98, at, 0.09, { type: 'sine', vol: 0.032, attack: 0.002, release: 0.075 });
      });
    },

    // 6. Conseils Écologiques — Soft page/leaf brush & serene greenhouse kalimba chime (~2.65 s).
    conseils() {
      // Soft page-turn / greenhouse leaf rustle.
      noise(0, 0.24, { color: 'pink', type: 'bandpass', freq: 1100, endFreq: 2300, q: 1.1, vol: 0.075, attack: 0.025, release: 0.16 });
      noise(0.15, 2.3, { color: 'pink', type: 'lowpass', freq: 650, endFreq: 420, q: 0.5, vol: 0.035, attack: 0.4, release: 1.0 });

      // Warm kalimba / botanical harp arpeggio (C5 -> E5 -> G5 -> B5).
      [523.25, 659.25, 783.99, 987.77].forEach((f, i) => {
        const at = 0.14 + i * 0.16;
        tone(f, at, 2.1 - i * 0.15, { type: 'triangle', vol: 0.068, attack: 0.006, release: 1.7, cutoff: 2600 });
        tone(f * 2, at, 0.45, { type: 'sine', vol: 0.025, attack: 0.004, release: 0.38 });
      });
    },

    // 7. Boutique Agricole — Wooden crate tap, shopkeeper counter bell & market chime (~1.75 s).
    boutique() {
      // Wooden market crate set-down & woven basket rustle.
      tone(155, 0, 0.075, { type: 'triangle', endFreq: 82, vol: 0.12, attack: 0.003, release: 0.055 });
      noise(0.01, 0.14, { color: 'pink', type: 'bandpass', freq: 1450, endFreq: 900, q: 1.1, vol: 0.07, attack: 0.008, release: 0.09 });

      // Friendly brass counter bell ("ding-ding!") + cheerful market triad.
      metallicHit(1567.98, 0.08, 0.55, 0.085);
      metallicHit(2093.0, 0.21, 0.72, 0.09);
      [523.25, 659.25, 783.99].forEach((f, i) => {
        tone(f, 0.36 + i * 0.09, 1.15 - i * 0.1, { type: 'triangle', vol: 0.05, attack: 0.008, release: 0.85, cutoff: 2200 });
      });
    },

    // 8. Forum d'Entraide — Notice pin tap & call-and-response community chime (~2.15 s).
    forum() {
      // Cork notice-board pin tap & soft parchment brush.
      tone(310, 0, 0.05, { type: 'triangle', endFreq: 135, vol: 0.1, attack: 0.002, release: 0.038 });
      noise(0.01, 0.12, { color: 'pink', type: 'bandpass', freq: 1300, endFreq: 2100, q: 0.9, vol: 0.045, attack: 0.01, release: 0.08 });

      // "Question" motif (rising fifth: D4 -> A4).
      tone(293.66, 0.1, 0.42, { type: 'triangle', vol: 0.075, attack: 0.012, release: 0.28, cutoff: 1800 });
      tone(440.0, 0.26, 0.48, { type: 'triangle', vol: 0.075, attack: 0.012, release: 0.32, cutoff: 2000 });

      // "Reply / Community consensus" motif (warm answering harmony: F#4 -> A4 -> D5).
      [369.99, 440.0, 587.33].forEach((f, i) => {
        const at = 0.56 + i * 0.13;
        tone(f, at, 1.45 - i * 0.1, { type: 'triangle', vol: 0.068, attack: 0.012, release: 1.1, cutoff: 2200 });
        tone(f * 2, at, 0.35, { type: 'sine', vol: 0.02, attack: 0.006, release: 0.28 });
      });
    },

    // 9. Élevage & Animaux — Cow moo, sheep bleat & hens clucking (~3.0 s).
    elevage() {
      // Wooden pasture gate latch & straw rustle.
      tone(160, 0, 0.055, { type: 'triangle', endFreq: 85, vol: 0.1, attack: 0.002, release: 0.04 });
      noise(0.01, 0.14, { color: 'pink', type: 'bandpass', freq: 1400, endFreq: 950, q: 1.0, vol: 0.055, attack: 0.01, release: 0.09 });

      // Cow lowing ("Moooo"): warm vocal sawtooth + formant filter glide (0.08 -> 1.08 s).
      const mooStart = start + 0.08;
      const mooDur = 1.0;
      const mooOsc = track(ctx.createOscillator());
      mooOsc.type = 'sawtooth';
      mooOsc.frequency.setValueAtTime(142, mooStart);
      mooOsc.frequency.exponentialRampToValueAtTime(178, mooStart + 0.28);
      mooOsc.frequency.exponentialRampToValueAtTime(126, mooStart + mooDur);

      const mooSub = track(ctx.createOscillator());
      mooSub.type = 'triangle';
      mooSub.frequency.setValueAtTime(71, mooStart);
      mooSub.frequency.exponentialRampToValueAtTime(89, mooStart + 0.28);
      mooSub.frequency.exponentialRampToValueAtTime(63, mooStart + mooDur);

      const mooFormant = track(ctx.createBiquadFilter());
      mooFormant.type = 'lowpass';
      mooFormant.Q.value = 3.2;
      mooFormant.frequency.setValueAtTime(310, mooStart);
      mooFormant.frequency.exponentialRampToValueAtTime(520, mooStart + 0.32);
      mooFormant.frequency.exponentialRampToValueAtTime(280, mooStart + mooDur);

      const mooGain = track(ctx.createGain());
      mooGain.gain.setValueAtTime(0.0001, mooStart);
      mooGain.gain.exponentialRampToValueAtTime(0.18, mooStart + 0.12);
      mooGain.gain.setValueAtTime(0.16, mooStart + 0.72);
      mooGain.gain.exponentialRampToValueAtTime(0.0001, mooStart + mooDur);

      mooOsc.connect(mooFormant);
      mooSub.connect(mooFormant);
      mooFormant.connect(mooGain).connect(bus);
      mooOsc.start(mooStart);
      mooSub.start(mooStart);
      mooOsc.stop(mooStart + mooDur + 0.05);
      mooSub.stop(mooStart + mooDur + 0.05);

      // Sheep bleating ("Baa-aa-a"): vibrato-modulated nasal tone (1.18 -> 1.85 s).
      const baaStart = start + 1.18;
      const baaDur = 0.66;
      const baaOsc = track(ctx.createOscillator());
      baaOsc.type = 'sawtooth';
      baaOsc.frequency.setValueAtTime(315, baaStart);
      baaOsc.frequency.exponentialRampToValueAtTime(272, baaStart + baaDur);

      const baaVib = track(ctx.createOscillator());
      baaVib.type = 'sine';
      baaVib.frequency.setValueAtTime(17, baaStart);
      const baaVibDepth = track(ctx.createGain());
      baaVibDepth.gain.setValueAtTime(22, baaStart);
      baaVib.connect(baaVibDepth).connect(baaOsc.frequency);

      const baaFilter = track(ctx.createBiquadFilter());
      baaFilter.type = 'bandpass';
      baaFilter.Q.value = 1.9;
      baaFilter.frequency.setValueAtTime(980, baaStart);

      const baaGain = track(ctx.createGain());
      baaGain.gain.setValueAtTime(0.0001, baaStart);
      baaGain.gain.exponentialRampToValueAtTime(0.14, baaStart + 0.06);
      baaGain.gain.setValueAtTime(0.12, baaStart + 0.45);
      baaGain.gain.exponentialRampToValueAtTime(0.0001, baaStart + baaDur);

      baaOsc.connect(baaFilter).connect(baaGain).connect(bus);
      baaOsc.start(baaStart);
      baaVib.start(baaStart);
      baaOsc.stop(baaStart + baaDur + 0.05);
      baaVib.stop(baaStart + baaDur + 0.05);

      // Friendly hens clucking ("bok-bok-bok!").
      [1.94, 2.13, 2.34, 2.58].forEach((at, i) => {
        const base = 540 + (i % 2) * 75;
        fmTone(base, 36, 95, at, 0.095, {
          type: 'triangle',
          endFreq: base * 0.62,
          vol: 0.085,
          attack: 0.006,
          release: 0.065,
        });
      });
    },
  };
}

export function playZoneSound(zoneId) {
  const audioCtx = getContext();
  if (!audioCtx) return;
  stopZoneSound();
  const token = ++playToken;

  const startPlayback = () => {
    if (token !== playToken || !ctx || !compressor) return;
    const bus = ctx.createGain();
    bus.gain.value = 0.9;
    bus.connect(compressor);

    const start = ctx.currentTime + 0.02;
    const nodes = [];
    currentSound = { bus, nodes };

    const tools = makeTools(bus, start, nodes);
    const effects = buildEffects(tools, start, bus);
    (effects[zoneId] || effects.conseils)();
  };

  if (audioCtx.state === 'suspended') {
    audioCtx.resume().then(startPlayback).catch(() => {});
  } else {
    startPlayback();
  }
}
