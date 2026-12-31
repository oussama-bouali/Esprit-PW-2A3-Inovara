/**
 * Farm Time Machine — deterministic season replay engine (browser + Node).
 *
 * Rebuilds a 90-day "movie" of the farm from real data prepared by FarmTimeMachineService:
 *   parcels & crops (with planting/harvest dates), irrigation plans & recorded waterings,
 *   residue carbon avoided. Weather, soil moisture, crop growth and carbon uptake are
 *   simulated locally with a deterministic PRNG so the same farm always replays identically.
 *
 * No network, no writes, no DOM. Exposed as window.FarmTimeMachineEngine and module.exports.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) {
    module.exports = factory();
  } else {
    root.FarmTimeMachineEngine = factory();
  }
})(typeof globalThis !== 'undefined' ? globalThis : this, function () {
  'use strict';

  const SEASON_DAYS = 90;
  const CO2_PER_KG_RESIDUE = 0.68;
  const CO2_PER_OLIVE_TREE = 22;
  const CO2_UPTAKE_KG_PER_HA_DAY = 5.2;
  const DAY_MS = 86400000;

  const MONTH_TEMP_MEAN = [11.5, 12.3, 14.2, 17.0, 20.8, 24.8, 28.0, 28.2, 25.4, 21.2, 16.2, 12.5];
  const MONTH_RAIN_PROB = [0.40, 0.37, 0.33, 0.27, 0.17, 0.07, 0.02, 0.03, 0.14, 0.27, 0.35, 0.40];
  const MONTH_RAIN_MM = [5.5, 5, 5, 4.5, 3, 1.8, 0.6, 1, 3, 5, 6.5, 6.5];
  const MONTH_ET0 = [2.1, 2.7, 3.6, 4.6, 5.8, 6.9, 7.6, 7.1, 5.4, 4.0, 2.8, 2.2];

  const WEATHER_LABELS = {
    sunny: { fr: 'Ensoleillé', en: 'Sunny', icon: '☀️' },
    partly: { fr: 'Éclaircies', en: 'Partly cloudy', icon: '⛅' },
    cloudy: { fr: 'Nuageux', en: 'Cloudy', icon: '☁️' },
    rain: { fr: 'Pluie', en: 'Rain', icon: '🌧️' },
    storm: { fr: 'Orage', en: 'Storm', icon: '⛈️' },
  };

  const STAGE_LABELS = {
    preparation: { fr: 'En préparation', en: 'Preparing', icon: '🟫' },
    seedling: { fr: 'Jeune pousse', en: 'Seedling', icon: '🌱' },
    vegetative: { fr: 'Croissance végétative', en: 'Vegetative growth', icon: '🌿' },
    flowering: { fr: 'Floraison', en: 'Flowering', icon: '🌸' },
    fruiting: { fr: 'Fructification', en: 'Fruiting', icon: '🌼' },
    ripening: { fr: 'Maturation', en: 'Ripening', icon: '🌾' },
    harvested: { fr: 'Récolté', en: 'Harvested', icon: '🧺' },
  };

  const CROP_PROFILES = [
    { key: 'olivier', keys: ['oliv', 'olive', 'zaytoun', 'zitoun'], icon: '🫒', kc: 0.65, cycleDays: 365, perennial: true, fr: 'Olivier', en: 'Olive tree' },
    { key: 'agrume', keys: ['agrum', 'orang', 'citron', 'mandarin', 'pamplem', 'citrus', 'orange'], icon: '🍊', kc: 0.70, cycleDays: 365, perennial: true, fr: 'Agrume', en: 'Citrus' },
    { key: 'palmier', keys: ['palm', 'datt', 'deglet'], icon: '🌴', kc: 0.90, cycleDays: 365, perennial: true, fr: 'Palmier dattier', en: 'Date palm' },
    { key: 'amandier', keys: ['amand', 'almond', 'louz'], icon: '🌰', kc: 0.60, cycleDays: 365, perennial: true, fr: 'Amandier', en: 'Almond tree' },
    { key: 'figuier', keys: ['figu', 'fig', 'karmous'], icon: '🍈', kc: 0.60, cycleDays: 365, perennial: true, fr: 'Figuier', en: 'Fig tree' },
    { key: 'grenadier', keys: ['grenad', 'pomegran', 'roman'], icon: '🍎', kc: 0.65, cycleDays: 365, perennial: true, fr: 'Grenadier', en: 'Pomegranate' },
    { key: 'tomate', keys: ['tomat', 'tomato', 'tamatem'], icon: '🍅', kc: 1.05, cycleDays: 110, perennial: false, fr: 'Tomate', en: 'Tomato' },
    { key: 'piment', keys: ['piment', 'pepper', 'poivron', 'harissa', 'felfel'], icon: '🌶️', kc: 0.95, cycleDays: 120, perennial: false, fr: 'Piment', en: 'Pepper' },
    { key: 'laitue', keys: ['laitue', 'salade', 'lettuce', 'slaoui'], icon: '🥬', kc: 0.90, cycleDays: 70, perennial: false, fr: 'Laitue', en: 'Lettuce' },
    { key: 'ble', keys: ['ble', 'blé', 'wheat', 'frik'], icon: '🌾', kc: 0.85, cycleDays: 150, perennial: false, fr: 'Blé', en: 'Wheat' },
    { key: 'orge', keys: ['orge', 'barley', 'cha3ir'], icon: '🌾', kc: 0.80, cycleDays: 140, perennial: false, fr: 'Orge', en: 'Barley' },
    { key: 'pdt', keys: ['pomme de terre', 'pdt', 'potato', 'patate', 'batata'], icon: '🥔', kc: 0.95, cycleDays: 100, perennial: false, fr: 'Pomme de terre', en: 'Potato' },
    { key: 'oignon', keys: ['oignon', 'onion', 'ail', 'basal'], icon: '🧅', kc: 0.85, cycleDays: 130, perennial: false, fr: 'Oignon', en: 'Onion' },
    { key: 'melon', keys: ['pasteque', 'pastèque', 'melon', 'watermelon', 'dellaa'], icon: '🍉', kc: 0.95, cycleDays: 90, perennial: false, fr: 'Pastèque / Melon', en: 'Melon' },
    { key: 'fraise', keys: ['fraise', 'strawberry', 'touffah'], icon: '🍓', kc: 0.85, cycleDays: 120, perennial: false, fr: 'Fraise', en: 'Strawberry' },
    { key: 'legumineuse', keys: ['feve', 'fève', 'pois', 'lentille', 'haricot', 'lupin', 'fenugrec'], icon: '🫛', kc: 0.80, cycleDays: 120, perennial: false, fr: 'Légumineuse', en: 'Legume' },
  ];
  const DEFAULT_PROFILE = { key: 'culture', keys: [], icon: '🌱', kc: 0.80, cycleDays: 120, perennial: false, fr: 'Culture', en: 'Crop' };

  const SOIL_FACTORS = {
    argile: { retain: 0.90, init: 6 },
    argilo: { retain: 0.90, init: 6 },
    limon: { retain: 1.0, init: 3 },
    sabl: { retain: 1.16, init: -6 },
    alluv: { retain: 0.96, init: 1 },
  };

  function clamp(v, min, max) {
    return v < min ? min : v > max ? max : v;
  }

  function round(v, digits) {
    const f = Math.pow(10, digits === undefined ? 1 : digits);
    return Math.round(v * f) / f;
  }

  function frNum(v) {
    return String(v).replace('.', ',');
  }

  function fold(text) {
    return String(text == null ? '' : text)
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');
  }

  function hashStr(s) {
    let h = 2166136261;
    for (let i = 0; i < s.length; i++) {
      h ^= s.charCodeAt(i);
      h = Math.imul(h, 16777619);
    }
    return h >>> 0;
  }

  function mulberry32(a) {
    let t = a >>> 0;
    return function () {
      t = (t + 0x6d2b79f5) >>> 0;
      let r = Math.imul(t ^ (t >>> 15), 1 | t);
      r = (r + Math.imul(r ^ (r >>> 7), 61 | r)) ^ r;
      return ((r ^ (r >>> 14)) >>> 0) / 4294967296;
    };
  }

  function parseIsoDate(value) {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''));
    if (!m) {
      return null;
    }
    const y = Number(m[1]);
    const mo = Number(m[2]);
    const d = Number(m[3]);
    if (!y || !mo || !d) {
      return null;
    }
    return new Date(Date.UTC(y, mo - 1, d));
  }

  function isoOf(date) {
    return date.toISOString().slice(0, 10);
  }

  function dayOfYear(date) {
    const start = Date.UTC(date.getUTCFullYear(), 0, 1);
    return Math.floor((date.getTime() - start) / DAY_MS) + 1;
  }

  function matchProfile(name) {
    const folded = fold(name);
    if (folded) {
      for (const profile of CROP_PROFILES) {
        for (const key of profile.keys) {
          if (folded.includes(key)) {
            return profile;
          }
        }
      }
    }
    return DEFAULT_PROFILE;
  }

  function soilFactor(sol) {
    const folded = fold(sol);
    for (const key of Object.keys(SOIL_FACTORS)) {
      if (folded.includes(key)) {
        return SOIL_FACTORS[key];
      }
    }
    return { retain: 1.0, init: 0 };
  }

  function methodFlow(methode) {
    const folded = fold(methode);
    if (folded.includes('goutte')) return 50;
    if (folded.includes('aspersion') || folded.includes('sprinkler')) return 65;
    if (folded.includes('gravitaire') || folded.includes('inondation') || folded.includes('raie')) return 110;
    return 55;
  }

  function isPlanActive(statut) {
    const folded = fold(statut || 'actif');
    return !/inact|archiv|termin|pause/.test(folded);
  }

  function labelPair(map, key) {
    const entry = map[key] || { fr: key, en: key, icon: '' };
    return entry;
  }

  function logisticGrowth(p) {
    const k = 9;
    const f = (x) => 1 / (1 + Math.exp(-k * (x - 0.5)));
    return (f(p) - f(0)) / (f(1) - f(0));
  }

  function initCropTiming(crop, today) {
    const prof = crop.profile;
    if (prof.perennial) {
      return { perennial: true, prof: prof };
    }
    let start = parseIsoDate(crop.plantation);
    let end = parseIsoDate(crop.recolte);
    const len = prof.cycleDays;
    if (start && end && end.getTime() > start.getTime()) {
      // explicit cycle from farm records
    } else if (start) {
      end = new Date(start.getTime() + len * DAY_MS);
    } else if (end) {
      start = new Date(end.getTime() - len * DAY_MS);
    } else {
      const h = (hashStr('crop|' + crop.id + '|' + crop.nom) % 1000) / 1000;
      const progressAtToday = 0.55 + h * 0.35;
      end = new Date(today.getTime() + Math.round((1 - progressAtToday) * len) * DAY_MS);
      start = new Date(end.getTime() - len * DAY_MS);
    }
    return {
      perennial: false,
      prof: prof,
      startMs: start.getTime(),
      endMs: end.getTime(),
      cycleDays: Math.max(1, Math.round((end.getTime() - start.getTime()) / DAY_MS)),
    };
  }

  function cropGrowthAt(timing, date, stressFactor) {
    const prof = timing.prof;
    if (timing.perennial) {
      const doy = dayOfYear(date);
      const phase = 0.5 - 0.5 * Math.cos((2 * Math.PI * (doy - 70)) / 365);
      let stage;
      if (doy >= 75 && doy <= 140) stage = 'flowering';
      else if (doy > 140 && doy <= 225) stage = 'fruiting';
      else if (doy > 225 && doy <= 305) stage = 'ripening';
      else stage = 'vegetative';
      const growth = clamp((0.55 + 0.38 * phase) * stressFactor, 0.05, 1);
      return { growth: growth, stage: stage, progress: growth };
    }
    const ms = date.getTime();
    if (ms < timing.startMs) {
      return { growth: 0, stage: 'preparation', progress: 0 };
    }
    if (ms >= timing.endMs) {
      return { growth: clamp(0.96 * stressFactor, 0, 1), stage: 'harvested', progress: 1 };
    }
    const p = (ms - timing.startMs) / (timing.endMs - timing.startMs);
    let stage;
    if (p < 0.12) stage = 'seedling';
    else if (p < 0.4) stage = 'vegetative';
    else if (p < 0.6) stage = 'flowering';
    else if (p < 0.82) stage = 'fruiting';
    else stage = 'ripening';
    return { growth: clamp(logisticGrowth(p) * stressFactor, 0, 1), stage: stage, progress: p };
  }

  function createSeason(data, options) {
    const opts = options || {};
    const src = data || {};
    const rawParcels = Array.isArray(src.parcels) ? src.parcels : [];
    const seasonDays = clamp(Math.round(Number(src.season_days) || SEASON_DAYS), 7, 366);
    const todayIso = /^\d{4}-\d{2}-\d{2}$/.test(String(src.today || '')) ? String(src.today) : isoOf(new Date());
    const today = parseIsoDate(todayIso);
    const endIso = /^\d{4}-\d{2}-\d{2}$/.test(String(src.end_date || '')) ? String(src.end_date) : todayIso;
    const endDate = parseIsoDate(endIso);
    const startIso = /^\d{4}-\d{2}-\d{2}$/.test(String(src.start_date || ''))
      ? String(src.start_date)
      : isoOf(new Date(endDate.getTime() - (seasonDays - 1) * DAY_MS));
    const startDate = parseIsoDate(startIso);
    const seed = (Number(src.seed) || 7919) >>> 0;

    if (rawParcels.length === 0) {
      return {
        hasFarm: false,
        seasonDays: seasonDays,
        startDate: startIso,
        endDate: endIso,
        today: todayIso,
        seed: seed,
        scope: src.scope || 'own',
        parcels: [],
        days: [],
        chart: { moisture: [], growth: [], carbon: [] },
        bounds: null,
        summary: emptySummary(src),
      };
    }

    const governorates = opts.governorates || {};
    const origin = opts.origin || null;

    // --- Resolve parcel geography (GPS > governorate > map origin), deterministic spread ---
    const usedKeys = {};
    const parcels = rawParcels.map((raw, index) => {
      const id = Number(raw.id) || index + 1;
      const areaHa = round(Math.max(0.05, Number(raw.superficie) || 0.1), 2);
      let lat = raw.lat === null || raw.lat === undefined || raw.lat === '' ? NaN : Number(raw.lat);
      let lng = raw.lng === null || raw.lng === undefined || raw.lng === '' ? NaN : Number(raw.lng);
      let source = 'gps';
      const hasGps = Number.isFinite(lat) && Number.isFinite(lng) && lat >= 30 && lat <= 38 && lng >= 7 && lng <= 12;
      if (!hasGps) {
        let base = null;
        if (raw.gov && governorates[raw.gov]) {
          base = governorates[raw.gov];
          source = 'governorate';
        } else if (origin) {
          base = Array.isArray(origin) ? origin : [Number(origin.lat), Number(origin.lng)];
          source = 'origin';
        } else {
          base = [36.8065, 10.1815];
          source = 'default';
        }
        const angle = index * 2.399963229728653 + (id % 7) * 0.41;
        const spread = 0.02 + 0.012 * (index % 3);
        lat = Number(base[0]) + Math.cos(angle) * spread;
        lng = Number(base[1]) + Math.sin(angle) * spread * 1.12;
      }
      // Avoid exact stacking when several parcels fall back to the same anchor
      let guard = 0;
      let key = lat.toFixed(3) + ',' + lng.toFixed(3);
      while (usedKeys[key] && guard < 24) {
        guard++;
        const a = guard * 2.399963229728653;
        lat += Math.cos(a) * 0.006;
        lng += Math.sin(a) * 0.006;
        key = lat.toFixed(3) + ',' + lng.toFixed(3);
      }
      usedKeys[key] = true;

      const crops = (Array.isArray(raw.crops) ? raw.crops : []).map((c, ci) => ({
        id: Number(c.id) || ci + 1,
        nom: String(c.nom || 'Culture'),
        variete: String(c.variete || ''),
        plantation: c.plantation || null,
        recolte: c.recolte || null,
        statut: String(c.statut || 'production'),
        illustration: String(c.illustration || ''),
        areaHa: Math.max(0.01, Number(c.superficie) || areaHa),
        profile: matchProfile(c.nom),
      }));

      const arrosagesByDate = {};
      const plans = (Array.isArray(raw.plans) ? raw.plans : []).map((pl, pi) => {
        const arrosages = Array.isArray(pl.arrosages) ? pl.arrosages : [];
        for (const a of arrosages) {
          const d = String(a.date || '').slice(0, 10);
          if (!/^\d{4}-\d{2}-\d{2}$/.test(d)) continue;
          const bucket = arrosagesByDate[d] || (arrosagesByDate[d] = { m3: 0, minutes: 0, plans: [] });
          bucket.m3 += Math.max(0, Number(a.quantite_eau) || 0);
          bucket.minutes += Math.max(0, Number(a.duree_minutes) || 0);
          bucket.plans.push(String(pl.nom || ''));
        }
        return {
          id: Number(pl.id) || pi + 1,
          nom: String(pl.nom || 'Plan d’irrigation'),
          methode: String(pl.methode || ''),
          frequence: Math.max(0, Math.round(Number(pl.frequence) || 0)),
          statut: String(pl.statut || 'actif'),
          active: isPlanActive(pl.statut),
          offset: (Number(pl.id) || pi + 1) % Math.max(1, Math.round(Number(pl.frequence) || 1)),
          arrosagesCount: arrosages.length,
        };
      });

      const cropArea = crops.reduce((sum, c) => sum + c.areaHa, 0);
      return {
        id: id,
        nom: String(raw.nom || ('Parcelle ' + (index + 1))),
        owner: String(raw.owner || ''),
        areaHa: areaHa,
        vegAreaHa: Math.min(areaHa, cropArea),
        localisation: String(raw.localisation || ''),
        sol: String(raw.sol || ''),
        statut: String(raw.statut || 'production'),
        gov: raw.gov || null,
        lat: round(lat, 5),
        lng: round(lng, 5),
        coordSource: source,
        crops: crops,
        plans: plans,
        arrosagesByDate: arrosagesByDate,
      };
    });

    // --- Climate geography: farm centroid latitude drives southness (hotter/drier in the south) ---
    const avgLat = parcels.reduce((sum, p) => sum + p.lat, 0) / parcels.length;
    const southness = clamp((36.9 - avgLat) / 4.4, 0, 1);
    const soilDefault = soilFactor(parcels[0].sol);

    // --- Crop timing & per-parcel runtime state ---
    const parcelState = parcels.map((parcel) => {
      const sf = soilFactor(parcel.sol);
      const month = startDate.getUTCMonth();
      const initMoisture = clamp(52 + sf.init + (MONTH_RAIN_PROB[month] - 0.2) * 30, 25, 92);
      return {
        moisture: initMoisture,
        stressStreak: 0,
        stressDays: 0,
        wasStressed: false,
        waterCum: 0,
        recordedWaterCum: 0,
        simulatedWaterCum: 0,
        soil: sf,
        timings: parcel.crops.map((crop) => initCropTiming(crop, today)),
        prevStages: parcel.crops.map(() => null),
        everPlanted: parcel.crops.map(() => false),
        harvested: parcel.crops.map(() => false),
      };
    });

    // --- Residue carbon schedule (kg per day) ---
    const residues = src.residues || {};
    const residueItems = Array.isArray(residues.items) ? residues.items : [];
    const declaredTotalKg = Math.max(0, Number(residues.total_kg) || 0);
    const residueByDate = {};
    let datedInWindowKg = 0;
    let itemsTotalKg = 0;
    for (const item of residueItems) {
      const kg = Math.max(0, Number(item.kg) || 0);
      if (kg <= 0) continue;
      itemsTotalKg += kg;
      const d = String(item.date || '').slice(0, 10);
      if (/^\d{4}-\d{2}-\d{2}$/.test(d) && d >= startIso && d <= endIso) {
        residueByDate[d] = (residueByDate[d] || 0) + kg;
        datedInWindowKg += kg;
      }
    }
    const residueKgTotal = declaredTotalKg > 0 ? declaredTotalKg : itemsTotalKg;
    const spreadKg = Math.max(0, residueKgTotal - datedInWindowKg);
    const spreadKgPerDay = spreadKg / seasonDays;

    // --- Day loop ---
    const days = [];
    const chartMoisture = [];
    const chartGrowth = [];
    const chartCarbon = [];
    let waterCum = 0;
    let recordedWaterCum = 0;
    let simulatedWaterCum = 0;
    let rainCum = 0;
    let carbonCum = 0;
    let residueCum = 0;
    let uptakeCum = 0;
    let recordedWaterTotal = 0;
    let simulatedWaterTotal = 0;
    let irrigationEvents = 0;
    let recordedIrrigationEvents = 0;
    let simulatedIrrigationEvents = 0;
    let stressDaysTotal = 0;
    let siroccoDaysTotal = 0;
    let rainyDaysTotal = 0;
    let heatDaysTotal = 0;
    let nextMilestone = 250;
    let minTemp = Infinity;
    let maxTemp = -Infinity;
    let tempSum = 0;
    let lastMoistureAvg = 0;
    let lastGrowthAvg = 0;
    let peakGrowthPct = 0;

    for (let offset = 0; offset < seasonDays; offset++) {
      const date = new Date(startDate.getTime() + offset * DAY_MS);
      const iso = isoOf(date);
      const month = date.getUTCMonth();
      const rng = mulberry32((seed ^ hashStr('weather|' + iso)) >>> 0);

      // --- Weather (Tunisia monthly climate + latitude southness + deterministic noise) ---
      const rainProb = clamp(MONTH_RAIN_PROB[month] * (1 - 0.62 * southness), 0.005, 0.75);
      const isRain = rng() < rainProb;
      let rainMm = 0;
      if (isRain) {
        rainMm = round(MONTH_RAIN_MM[month] * (0.45 + rng() * 1.4) * (1 - 0.45 * southness), 1);
        if (rainMm < 0.4) rainMm = 0.4;
      }
      const storm = isRain && rainMm >= 4 && rng() < 0.18;
      const cloudRoll = rng();
      const cloud = isRain ? 0.85 : cloudRoll < 0.18 ? 0.62 : cloudRoll < 0.42 ? 0.32 : 0.08;
      let tempMean = MONTH_TEMP_MEAN[month] + southness * 4.2 + (rng() - 0.5) * 3.2;
      if (isRain) tempMean -= 2.2;
      if (cloud > 0.5) tempMean -= 0.5;
      const diurnal = 8.5 + (1 - cloud) * 4.5 + rng() * 1.5;
      let tempMax = tempMean + diurnal * 0.52;
      let tempMin = tempMean - diurnal * 0.48;
      const sirocco = !isRain && tempMax >= 37.5 && (month >= 4 && month <= 8 || rng() < 0.25);
      if (sirocco) {
        tempMax += 2.0;
        tempMean += 1.4;
      }
      const windKmh = round(6 + rng() * 12 + (isRain ? 8 : 0) + (storm ? 12 : 0) + (sirocco ? 10 : 0), 0);
      const humidity = Math.round(clamp(78 - southness * 22 - (tempMean - 12) * 1.4 + (isRain ? 14 : 0) + (rng() - 0.5) * 8, 22, 96));
      const et0 = round(
        MONTH_ET0[month] * (1 + 0.22 * southness) * (isRain ? 0.45 : cloud > 0.5 ? 0.8 : 1) * (0.94 + rng() * 0.12),
        2
      );
      tempMean = round(tempMean, 1);
      tempMax = round(tempMax, 1);
      tempMin = round(tempMin, 1);

      let condition = 'sunny';
      if (storm) condition = 'storm';
      else if (isRain) condition = 'rain';
      else if (cloud > 0.5) condition = 'cloudy';
      else if (cloud > 0.25) condition = 'partly';
      const wLabel = labelPair(WEATHER_LABELS, condition);
      const weather = {
        tempMin: tempMin,
        tempMax: tempMax,
        tempMean: tempMean,
        rainMm: rainMm,
        windKmh: windKmh,
        humidity: humidity,
        et0: et0,
        cloud: round(cloud, 2),
        condition: condition,
        icon: wLabel.icon,
        labelFr: wLabel.fr,
        labelEn: wLabel.en,
        sirocco: sirocco,
      };

      if (rainMm >= 1) rainyDaysTotal++;
      if (tempMax >= 38) heatDaysTotal++;
      if (sirocco) siroccoDaysTotal++;
      minTemp = Math.min(minTemp, tempMin);
      maxTemp = Math.max(maxTemp, tempMax);
      tempSum += tempMean;
      rainCum += rainMm;

      const events = [];
      if (sirocco) {
        events.push({ type: 'heat', icon: '🔥', fr: 'Vent de sirocco — chaleur sèche', en: 'Sirocco wind — dry heat' });
      }
      if (rainMm >= 1) {
        events.push({
          type: 'rain',
          icon: weather.icon,
          mm: rainMm,
          fr: (storm ? 'Orage · ' : 'Pluie · ') + frNum(rainMm) + ' mm',
          en: (storm ? 'Storm · ' : 'Rain · ') + rainMm + ' mm',
        });
      }

      // --- Parcels ---
      const dayParcels = [];
      let moistureSum = 0;
      let growthSum = 0;
      let parcelCountWithGrowth = 0;
      let waterToday = 0;
      let uptakeTodayKg = 0;
      let stressToday = 0;
      let irrigatedToday = 0;

      parcels.forEach((parcel, pi) => {
        const state = parcelState[pi];
        const sf = state.soil;
        let moisture = state.moisture;
        let waterTodayParcel = 0;
        let irrigated = false;
        let irrigationRecorded = false;

        // Rain infiltration
        if (rainMm > 0) {
          moisture += rainMm * 1.3;
        }

        // Recorded waterings (real arrosages records for this date)
        const recorded = parcel.arrosagesByDate[iso];
        if (recorded && recorded.m3 > 0) {
          const mm = recorded.m3 / (parcel.areaHa * 10);
          moisture += mm * 1.5;
          waterTodayParcel += recorded.m3;
          waterToday += recorded.m3;
          state.waterCum += recorded.m3;
          state.recordedWaterCum += recorded.m3;
          waterCum += recorded.m3;
          recordedWaterCum += recorded.m3;
          recordedWaterTotal += recorded.m3;
          irrigationEvents++;
          recordedIrrigationEvents++;
          irrigatedToday++;
          irrigated = true;
          irrigationRecorded = true;
          events.push({
            type: 'irrigation',
            recorded: true,
            parcelId: parcel.id,
            m3: round(recorded.m3, 1),
            minutes: Math.round(recorded.minutes),
            fr: 'Arrosage réel · ' + parcel.nom + ' (' + frNum(round(recorded.m3, 1)) + ' m³)',
            en: 'Recorded irrigation · ' + parcel.nom + ' (' + round(recorded.m3, 1) + ' m³)',
          });
        }

        // Simulated schedule from active plans (only when no recorded watering today and soil needs water)
        if (!recorded) {
          for (const plan of parcel.plans) {
            if (!plan.active || plan.frequence <= 0) continue;
            if ((offset + plan.offset) % plan.frequence !== 0) continue;
            if (moisture >= 78) continue;
            const needPct = clamp(84 - moisture, 4, 38);
            const mm = needPct / 1.5;
            const m3 = round(Math.max(0.5, mm * parcel.areaHa * 10), 1);
            const flow = methodFlow(plan.methode);
            const minutes = Math.round(clamp((m3 / (parcel.areaHa * flow)) * 60, 15, 300));
            moisture += needPct;
            waterTodayParcel += m3;
            waterToday += m3;
            state.waterCum += m3;
            state.simulatedWaterCum += m3;
            waterCum += m3;
            simulatedWaterCum += m3;
            simulatedWaterTotal += m3;
            irrigationEvents++;
            simulatedIrrigationEvents++;
            irrigatedToday++;
            irrigated = true;
            events.push({
              type: 'irrigation',
              recorded: false,
              parcelId: parcel.id,
              m3: m3,
              minutes: minutes,
              fr: 'Arrosage planifié · ' + parcel.nom + ' (' + plan.nom + ' · ' + frNum(m3) + ' m³)',
              en: 'Scheduled irrigation · ' + parcel.nom + ' (' + plan.nom + ' · ' + m3 + ' m³)',
            });
            break;
          }
        }

        // Crop growth & evapotranspiration
        const primaryCrop = parcel.crops[0] || null;
        const kc = primaryCrop ? primaryCrop.profile.kc : 0.7;
        let depletion = et0 * kc * 1.15 * sf.retain;
        if (sirocco) depletion *= 1.25;
        if (tempMax >= 36) depletion *= 1.15;
        moisture = clamp(moisture - depletion, 4, 100);

        const stressed = moisture < 35;
        if (stressed) {
          state.stressStreak = Math.min(state.stressStreak + 1, 10);
        } else {
          state.stressStreak = 0;
        }
        if (stressed) {
          stressDaysTotal++;
          stressToday++;
        }
        state.moisture = moisture;
        lastMoistureAvg = moisture;

        const stressFactor = 1 - Math.min(0.22, state.stressStreak * 0.028);
        let parcelGrowthSum = 0;
        let dominantGrowth = 0;
        let dominantStage = null;
        const cropStates = parcel.crops.map((crop, ci) => {
          const timing = state.timings[ci];
          const res = cropGrowthAt(timing, date, stressFactor);
          parcelGrowthSum += res.growth;
          if (ci === 0 || res.growth > dominantGrowth) {
            dominantGrowth = res.growth;
            dominantStage = res.stage;
          }
          const prevStage = state.prevStages[ci];
          if (!timing.perennial) {
            if (!state.everPlanted[ci] && res.progress > 0 && res.stage !== 'preparation') {
              state.everPlanted[ci] = true;
              if (offset > 0) {
                events.push({
                  type: 'planting',
                  parcelId: parcel.id,
                  cropId: crop.id,
                  fr: 'Semis / plantation · ' + crop.nom + ' (' + parcel.nom + ')',
                  en: 'Planting · ' + crop.nom + ' (' + parcel.nom + ')',
                });
              }
            }
            if (!state.harvested[ci] && res.stage === 'harvested') {
              state.harvested[ci] = true;
              events.push({
                type: 'harvest',
                parcelId: parcel.id,
                cropId: crop.id,
                icon: '🧺',
                fr: 'Récolte · ' + crop.nom + ' (' + parcel.nom + ')',
                en: 'Harvest · ' + crop.nom + ' (' + parcel.nom + ')',
              });
            }
          }
          if (prevStage && prevStage !== res.stage && (res.stage === 'flowering' || res.stage === 'fruiting' || res.stage === 'ripening') && !events.some((e) => e.type === 'harvest' && e.cropId === crop.id)) {
            const sl = labelPair(STAGE_LABELS, res.stage);
            events.push({
              type: 'stage',
              parcelId: parcel.id,
              cropId: crop.id,
              stage: res.stage,
              fr: crop.nom + ' — ' + sl.fr + ' (' + parcel.nom + ')',
              en: crop.nom + ' — ' + sl.en + ' (' + parcel.nom + ')',
            });
          }
          state.prevStages[ci] = res.stage;
          return {
            id: crop.id,
            nom: crop.nom,
            growth: round(res.growth, 3),
            growthPct: Math.round(res.growth * 100),
            stage: res.stage,
          };
        });

        const parcelGrowth = cropStates.length ? parcelGrowthSum / cropStates.length : 0;
        if (cropStates.length) {
          growthSum += parcelGrowth;
          parcelCountWithGrowth++;
        }
        if (stressToday > 0 && stressed && !state.wasStressed) {
          events.push({
            type: 'stress',
            parcelId: parcel.id,
            fr: 'Stress hydrique · ' + parcel.nom + ' (' + Math.round(moisture) + ' % d’humidité)',
            en: 'Water stress · ' + parcel.nom + ' (' + Math.round(moisture) + ' % moisture)',
          });
        }
        state.wasStressed = stressed;

        // Soil & biomass carbon uptake for vegetated area
        if (parcel.vegAreaHa > 0 && parcelGrowth > 0) {
          const moistureFactor = 0.55 + 0.45 * Math.min(1, moisture / 60);
          const stressPenalty = stressed ? 0.5 : 1;
          uptakeTodayKg +=
            CO2_UPTAKE_KG_PER_HA_DAY * parcel.vegAreaHa * parcelGrowth * moistureFactor * stressPenalty;
        }

        dayParcels.push({
          id: parcel.id,
          moisture: round(moisture, 1),
          stressed: stressed,
          irrigated: irrigated,
          irrigationRecorded: irrigationRecorded,
          waterToday: round(waterTodayParcel, 1),
          growth: round(parcelGrowth, 3),
          growthPct: Math.round(parcelGrowth * 100),
          stage: dominantStage || (parcel.crops.length ? 'preparation' : 'none'),
          crops: cropStates,
        });
        moistureSum += moisture;
      });

      // --- Carbon (residue avoided CO2 + simulated crop/soil uptake) ---
      const residueKgToday = (residueByDate[iso] || 0) + spreadKgPerDay;
      const residueCo2Today = residueKgToday * CO2_PER_KG_RESIDUE;
      const uptakeCo2Today = uptakeTodayKg;
      const carbonToday = residueCo2Today + uptakeCo2Today;
      residueCum += residueCo2Today;
      uptakeCum += uptakeCo2Today;
      carbonCum += carbonToday;

      while (carbonCum >= nextMilestone) {
        events.push({
          type: 'carbon',
          icon: '🌍',
          milestoneKg: nextMilestone,
          fr: 'Cap de ' + nextMilestone + ' kg CO₂e évités',
          en: nextMilestone + ' kg CO₂e saved milestone',
        });
        nextMilestone += 250;
      }

      const moistureAvg = parcelCountWithGrowth || parcels.length ? moistureSum / parcels.length : 0;
      const growthAvg = parcelCountWithGrowth ? growthSum / parcelCountWithGrowth : 0;
      const growthPct = Math.round(growthAvg * 100);
      if (growthPct > peakGrowthPct) peakGrowthPct = growthPct;
      lastGrowthAvg = growthAvg;

      const totals = {
        moistureAvg: round(moistureAvg, 1),
        growthAvg: round(growthAvg, 3),
        growthPct: growthPct,
        waterToday: round(waterToday, 1),
        waterCum: round(waterCum, 1),
        rainToday: rainMm,
        rainCum: round(rainCum, 1),
        carbonToday: round(carbonToday, 2),
        carbonCum: round(carbonCum, 1),
        residueCum: round(residueCum, 1),
        uptakeCum: round(uptakeCum, 1),
        residueCo2Today: round(residueCo2Today, 2),
        uptakeCo2Today: round(uptakeCo2Today, 2),
        tempMean: tempMean,
        treesEquivalent: Math.max(0, Math.round(carbonCum / CO2_PER_OLIVE_TREE)),
        stressedParcels: stressToday,
        irrigatedParcels: irrigatedToday,
      };

      // Headline caption (priority: harvest > planting > stress > heat > irrigation > rain > carbon)
      const pick = (type) => events.find((e) => e.type === type);
      const headlineEvent =
        pick('harvest') ||
        pick('planting') ||
        pick('stress') ||
        pick('heat') ||
        pick('irrigation') ||
        events.find((e) => e.type === 'rain' && e.mm >= 4) ||
        pick('stage') ||
        pick('carbon') ||
        null;
      const conditionLabel = labelPair(WEATHER_LABELS, condition);
      const headline = headlineEvent
        ? { icon: headlineEvent.icon || (headlineEvent.type === 'stress' ? '⚠️' : headlineEvent.type === 'irrigation' ? '🚿' : headlineEvent.type === 'planting' ? '🌱' : '✨'), fr: headlineEvent.fr, en: headlineEvent.en }
        : {
            icon: conditionLabel.icon,
            fr: conditionLabel.fr + ' · ' + tempMax + ' °C · vent ' + windKmh + ' km/h',
            en: conditionLabel.en + ' · ' + tempMax + ' °C · wind ' + windKmh + ' km/h',
          };

      days.push({
        index: offset,
        date: iso,
        dayOfYear: dayOfYear(date),
        weather: weather,
        parcels: dayParcels,
        totals: totals,
        events: events,
        headline: headline,
      });
      chartMoisture.push(totals.moistureAvg);
      chartGrowth.push(growthPct);
      chartCarbon.push(totals.carbonCum);
    }

    const residueKg = round(residueKgTotal, 1);
    const totalCarbonKg = round(carbonCum, 1);
    const firstMoisture = days[0] ? days[0].totals.moistureAvg : 0;
    const avgMoisture = days.length ? round(days.reduce((s, d) => s + d.totals.moistureAvg, 0) / days.length, 1) : 0;

    const summary = {
      parcels: parcels.length,
      crops: parcels.reduce((s, p) => s + p.crops.length, 0),
      plans: parcels.reduce((s, p) => s + p.plans.length, 0),
      recordedArrosages: parcels.reduce(
        (s, p) => s + Object.values(p.arrosagesByDate).length,
        0
      ),
      areaHa: round(parcels.reduce((s, p) => s + p.areaHa, 0), 2),
      totalRainMm: round(rainCum, 1),
      recordedWaterM3: round(recordedWaterTotal, 1),
      simulatedWaterM3: round(simulatedWaterTotal, 1),
      totalWaterM3: round(recordedWaterTotal + simulatedWaterTotal, 1),
      irrigationEvents: irrigationEvents,
      recordedIrrigationEvents: recordedIrrigationEvents,
      simulatedIrrigationEvents: simulatedIrrigationEvents,
      stressDays: stressDaysTotal,
      siroccoDays: siroccoDaysTotal,
      rainyDays: rainyDaysTotal,
      heatDays: heatDaysTotal,
      startMoisture: firstMoisture,
      finalMoisture: round(lastMoistureAvg, 1),
      avgMoisture: avgMoisture,
      finalGrowthPct: Math.round(lastGrowthAvg * 100),
      peakGrowthPct: peakGrowthPct,
      residueKg: residueKg,
      residueCarbonKg: round(residueCum, 1),
      uptakeCarbonKg: round(uptakeCum, 1),
      totalCarbonKg: totalCarbonKg,
      treesEquivalent: Math.max(0, Math.round(totalCarbonKg / CO2_PER_OLIVE_TREE)),
      compostTons: round((residueKg * 0.45) / 1000, 2),
      minTemp: Number.isFinite(minTemp) ? round(minTemp, 1) : 0,
      maxTemp: Number.isFinite(maxTemp) ? round(maxTemp, 1) : 0,
      avgTemp: days.length ? round(tempSum / days.length, 1) : 0,
    };

    let bounds = null;
    for (const p of parcels) {
      if (!bounds) {
        bounds = { south: p.lat, west: p.lng, north: p.lat, east: p.lng };
      } else {
        bounds.south = Math.min(bounds.south, p.lat);
        bounds.west = Math.min(bounds.west, p.lng);
        bounds.north = Math.max(bounds.north, p.lat);
        bounds.east = Math.max(bounds.east, p.lng);
      }
    }

    return {
      hasFarm: true,
      seasonDays: seasonDays,
      startDate: startIso,
      endDate: endIso,
      today: todayIso,
      seed: seed,
      scope: src.scope || 'own',
      parcels: parcels,
      days: days,
      chart: { moisture: chartMoisture, growth: chartGrowth, carbon: chartCarbon },
      bounds: bounds,
      summary: summary,
    };
  }

  function emptySummary(src) {
    const res = (src && src.residues) || {};
    const residueKg = Math.max(0, Number(res.total_kg) || 0);
    return {
      parcels: 0,
      crops: 0,
      plans: 0,
      recordedArrosages: 0,
      areaHa: 0,
      totalRainMm: 0,
      recordedWaterM3: 0,
      simulatedWaterM3: 0,
      totalWaterM3: 0,
      irrigationEvents: 0,
      recordedIrrigationEvents: 0,
      simulatedIrrigationEvents: 0,
      stressDays: 0,
      siroccoDays: 0,
      rainyDays: 0,
      heatDays: 0,
      startMoisture: 0,
      finalMoisture: 0,
      avgMoisture: 0,
      finalGrowthPct: 0,
      peakGrowthPct: 0,
      residueKg: round(residueKg, 1),
      residueCarbonKg: round(residueKg * CO2_PER_KG_RESIDUE, 1),
      uptakeCarbonKg: 0,
      totalCarbonKg: round(residueKg * CO2_PER_KG_RESIDUE, 1),
      treesEquivalent: Math.max(0, Math.round((residueKg * CO2_PER_KG_RESIDUE) / CO2_PER_OLIVE_TREE)),
      compostTons: round((residueKg * 0.45) / 1000, 2),
      minTemp: 0,
      maxTemp: 0,
      avgTemp: 0,
    };
  }

  return {
    SEASON_DAYS: SEASON_DAYS,
    CO2_PER_KG_RESIDUE: CO2_PER_KG_RESIDUE,
    CO2_PER_OLIVE_TREE: CO2_PER_OLIVE_TREE,
    CO2_UPTAKE_KG_PER_HA_DAY: CO2_UPTAKE_KG_PER_HA_DAY,
    WEATHER_LABELS: WEATHER_LABELS,
    STAGE_LABELS: STAGE_LABELS,
    CROP_PROFILES: CROP_PROFILES,
    createSeason: createSeason,
    matchProfile: matchProfile,
    parseIsoDate: parseIsoDate,
    isoOf: isoOf,
    hashStr: hashStr,
    mulberry32: mulberry32,
  };
});
