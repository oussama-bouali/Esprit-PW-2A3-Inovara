'use strict';

/**
 * Farm Time Machine — engine + wiring tests (Node, no browser, no DB).
 * Run: node tests/test-farm-time-machine.cjs
 */
const fs = require('fs');
const path = require('path');
const E = require('../public/js/farm-time-machine-engine.js');

let passed = 0;
let failed = 0;
function check(label, fn) {
  try {
    fn();
    passed++;
  } catch (err) {
    failed++;
    console.error('FAIL: ' + label + ' — ' + (err && err.message ? err.message : err));
  }
}
function wrap(fn) {
  try {
    fn();
    return null;
  } catch (err) {
    return err;
  }
}
function assert(cond, msg) {
  if (!cond) throw new Error(msg || 'assertion failed');
}

const GOVERNORATES = {
  Ariana: [36.8665, 10.1647],
  Sfax: [34.7406, 10.7603],
  Tozeur: [33.9197, 8.1335],
};
const ORIGIN = { lat: 36.8992, lng: 10.1897 };

const winterPayload = {
  season_days: 90,
  start_date: '2026-10-03',
  end_date: '2026-12-31',
  today: '2026-12-31',
  seed: 12345,
  scope: 'own',
  parcels: [
    {
      id: 1,
      nom: 'Oliveraie Nord',
      owner: 'amina',
      superficie: 2.4,
      localisation: 'Raoued, Ariana',
      gov: 'Ariana',
      sol: 'Argilo-calcaire',
      lat: null,
      lng: null,
      crops: [{ id: 11, nom: 'Olivier', superficie: 2.0, plantation: '2020-03-01', recolte: null, variete: 'Chemlali' }],
      plans: [
        {
          id: 101,
          nom: 'Goutte Nord',
          methode: 'Goutte-à-goutte',
          frequence: 4,
          statut: 'actif',
          arrosages: [
            { date: '2026-12-01', quantite_eau: 12, duree_minutes: 60 },
            { date: '2026-11-10', quantite_eau: 10, duree_minutes: 45 },
          ],
        },
      ],
    },
    {
      id: 2,
      nom: 'Tomates Sud',
      owner: 'amina',
      superficie: 0.8,
      localisation: 'Sfax',
      gov: 'Sfax',
      sol: 'Sablonneux',
      lat: null,
      lng: null,
      crops: [{ id: 12, nom: 'Tomate', superficie: 0.6, plantation: null, recolte: null }],
      plans: [{ id: 102, nom: 'Aspersion', methode: 'Aspersion', frequence: 3, statut: 'actif', arrosages: [] }],
    },
  ],
  residues: {
    total_kg: 900,
    items: [{ date: '2026-11-20', kg: 400, type: 'olive', titre: 'Grignon' }],
  },
};

const summerPayload = {
  season_days: 90,
  start_date: '2026-06-01',
  end_date: '2026-08-29',
  today: '2026-08-29',
  seed: 42,
  scope: 'own',
  parcels: [
    {
      id: 5,
      nom: 'Tomates Sfax',
      owner: 'sami',
      superficie: 1.2,
      localisation: 'Sfax',
      gov: 'Sfax',
      sol: 'Sablonneux',
      lat: 34.7406,
      lng: 10.7603,
      crops: [{ id: 51, nom: 'Tomate', superficie: 1.0, plantation: '2026-05-01', recolte: '2026-08-20' }],
      plans: [{ id: 501, nom: 'Goutte', methode: 'Goutte-à-goutte', frequence: 2, statut: 'actif', arrosages: [] }],
    },
    {
      id: 6,
      nom: 'Oliviers secs',
      owner: 'sami',
      superficie: 3,
      localisation: 'Tozeur',
      gov: 'Tozeur',
      sol: 'Sablonneux',
      lat: 33.9197,
      lng: 8.1335,
      crops: [{ id: 61, nom: 'Olivier', superficie: 3, plantation: '2015-01-01', recolte: null }],
      plans: [],
    },
  ],
  residues: { total_kg: 500, items: [] },
};

const winter = E.createSeason(winterPayload, { origin: ORIGIN, governorates: GOVERNORATES });
const summer = E.createSeason(summerPayload, { origin: ORIGIN, governorates: GOVERNORATES });

check('Crop profile matching (accents + variants)', () => {
  assert(E.matchProfile('Blé tendre').key === 'ble', 'Blé → ble');
  assert(E.matchProfile('Olivier Chemlali').key === 'olivier', 'Olivier → olivier');
  assert(E.matchProfile('Pomme de terre').key === 'pdt', 'Pomme de terre → pdt');
  assert(E.matchProfile('Agrumes Maltaise').key === 'agrume', 'Agrumes → agrume');
  assert(E.matchProfile('Palmier dattier Deglet').key === 'palmier', 'Palmier → palmier');
  assert(E.matchProfile('Culture mystère').key === 'culture', 'fallback → culture');
});

check('Winter replay structure: 90 consecutive days ending today', () => {
  assert(winter.hasFarm === true, 'hasFarm');
  assert(winter.days.length === 90, '90 days');
  assert(winter.days[0].date === '2026-10-03', 'first date ' + winter.days[0].date);
  assert(winter.days[89].date === '2026-12-31', 'last date ' + winter.days[89].date);
  for (let i = 1; i < winter.days.length; i++) {
    const prev = E.parseIsoDate(winter.days[i - 1].date).getTime();
    const cur = E.parseIsoDate(winter.days[i].date).getTime();
    assert(cur - prev === 86400000, 'consecutive day at ' + i);
    assert(winter.days[i].index === i, 'index at ' + i);
  }
  assert(winter.chart.moisture.length === 90 && winter.chart.growth.length === 90 && winter.chart.carbon.length === 90, 'chart arrays');
});

check('Determinism: same payload replays identically', () => {
  const again = E.createSeason(winterPayload, { origin: ORIGIN, governorates: GOVERNORATES });
  assert(JSON.stringify(again.summary) === JSON.stringify(winter.summary), 'summary identical');
  for (let i = 0; i < 90; i++) {
    assert(again.days[i].weather.tempMax === winter.days[i].weather.tempMax, 'temp day ' + i);
    assert(again.days[i].totals.moistureAvg === winter.days[i].totals.moistureAvg, 'moisture day ' + i);
    assert(again.days[i].totals.carbonCum === winter.days[i].totals.carbonCum, 'carbon day ' + i);
    assert(again.days[i].parcels[0].growth === winter.days[i].parcels[0].growth, 'growth day ' + i);
  }
});

check('Weather is physically plausible and bilingual', () => {
  const allowed = Object.keys(E.WEATHER_LABELS);
  for (const day of winter.days) {
    const w = day.weather;
    assert(w.tempMin <= w.tempMean && w.tempMean <= w.tempMax, 'temps ordered on ' + day.date);
    assert(w.tempMax > -5 && w.tempMax < 55, 'tempMax range on ' + day.date);
    assert(w.rainMm >= 0 && w.rainMm < 200, 'rain range');
    assert(w.humidity >= 22 && w.humidity <= 96, 'humidity range');
    assert(w.et0 >= 0 && w.et0 < 20, 'et0 range');
    assert(allowed.indexOf(w.condition) >= 0, 'condition ' + w.condition);
    assert(typeof w.icon === 'string' && w.icon.length > 0, 'icon');
    assert(typeof w.labelFr === 'string' && typeof w.labelEn === 'string', 'labels');
    assert(typeof w.sirocco === 'boolean', 'sirocco flag');
  }
  assert(winter.summary.totalRainMm > 10, 'winter has rain: ' + winter.summary.totalRainMm);
  assert(winter.summary.rainyDays > 0, 'rainy days');
});

check('Moisture and crop growth stay inside bounds every day', () => {
  const stages = Object.keys(E.STAGE_LABELS);
  for (const season of [winter, summer]) {
    for (const day of season.days) {
      for (const p of day.parcels) {
        assert(p.moisture >= 4 && p.moisture <= 100, 'moisture bounds ' + p.moisture);
        assert(p.growth >= 0 && p.growth <= 1, 'growth bounds ' + p.growth);
        assert(p.growthPct >= 0 && p.growthPct <= 100, 'growthPct bounds');
        assert(stages.indexOf(p.stage) >= 0, 'stage ' + p.stage);
        for (const c of p.crops) {
          assert(c.growth >= 0 && c.growth <= 1, 'crop growth bounds');
          assert(stages.indexOf(c.stage) >= 0, 'crop stage ' + c.stage);
        }
      }
      assert(day.totals.moistureAvg >= 0 && day.totals.moistureAvg <= 100, 'avg moisture bounds');
    }
  }
});

check('Winter parcel coordinates: governorate fallback + spread', () => {
  const p1 = winter.parcels[0];
  const p2 = winter.parcels[1];
  assert(p1.coordSource === 'governorate' && p2.coordSource === 'governorate', 'gov source');
  assert(Math.abs(p1.lat - 36.8665) < 0.12 && Math.abs(p1.lng - 10.1647) < 0.12, 'Ariana anchor');
  assert(Math.abs(p2.lat - 34.7406) < 0.12 && Math.abs(p2.lng - 10.7603) < 0.12, 'Sfax anchor');
  assert(p1.areaHa === 2.4 && p2.areaHa === 0.8, 'areas');
  assert(winter.summary.areaHa === 3.2, 'total area');
  // Same governorate → distinct anchors, GPS preserved
  const dup = E.createSeason(
    {
      season_days: 90,
      today: '2026-12-31',
      seed: 1,
      parcels: [
        { id: 1, nom: 'A', superficie: 1, localisation: 'Ariana', gov: 'Ariana', crops: [], plans: [] },
        { id: 2, nom: 'B', superficie: 1, localisation: 'Ariana', gov: 'Ariana', crops: [], plans: [] },
        { id: 3, nom: 'C', superficie: 1, localisation: 'GPS', lat: 35.5, lng: 10.0, crops: [], plans: [] },
        { id: 4, nom: 'D', superficie: 1, localisation: 'Unknown', gov: null, crops: [], plans: [] },
      ],
    },
    { origin: ORIGIN, governorates: GOVERNORATES }
  );
  assert(dup.parcels[2].coordSource === 'gps' && dup.parcels[2].lat === 35.5 && dup.parcels[2].lng === 10, 'GPS kept');
  assert(dup.parcels[3].coordSource === 'origin', 'origin fallback');
  const dist1 = Math.hypot(dup.parcels[0].lat - dup.parcels[1].lat, dup.parcels[0].lng - dup.parcels[1].lng);
  assert(dist1 > 0.004, 'duplicate gov anchors spread: ' + dist1);
  assert(dup.bounds && dup.bounds.south <= dup.bounds.north && dup.bounds.west <= dup.bounds.east, 'bounds');
});

check('Recorded waterings land on their exact date with real volumes', () => {
  const dec1 = winter.days.find((d) => d.date === '2026-12-01');
  const nov10 = winter.days.find((d) => d.date === '2026-11-10');
  assert(dec1 && nov10, 'dates present');
  const ev1 = dec1.events.filter((e) => e.type === 'irrigation' && e.recorded === true);
  assert(ev1.length >= 1 && ev1[0].parcelId === 1 && Math.abs(ev1[0].m3 - 12) < 0.01, 'recorded 12 m3 on 2026-12-01');
  const ev2 = nov10.events.filter((e) => e.type === 'irrigation' && e.recorded === true);
  assert(ev2.length >= 1 && Math.abs(ev2[0].m3 - 10) < 0.01, 'recorded 10 m3 on 2026-11-10');
  assert(dec1.totals.waterToday >= 12, 'waterToday includes 12 m3');
  assert(Math.abs(winter.summary.recordedWaterM3 - 22) < 0.05, 'recorded total 22 m3: ' + winter.summary.recordedWaterM3);
  assert(winter.summary.recordedIrrigationEvents === 2, '2 recorded events');
});

check('Active plan fills in scheduled irrigation on dry days', () => {
  assert(winter.summary.simulatedIrrigationEvents >= 3, 'simulated events: ' + winter.summary.simulatedIrrigationEvents);
  let simVol = 0;
  for (const day of winter.days) {
    for (const ev of day.events) {
      if (ev.type === 'irrigation' && ev.recorded === false) {
        assert(ev.m3 > 0, 'simulated m3 > 0');
        assert(ev.minutes >= 15 && ev.minutes <= 300, 'simulated minutes range');
        simVol += ev.m3;
      }
    }
  }
  assert(Math.abs(simVol - winter.summary.simulatedWaterM3) < 1, 'simulated volume matches summary');
  assert(
    Math.abs(winter.summary.totalWaterM3 - (winter.summary.recordedWaterM3 + winter.summary.simulatedWaterM3)) < 0.2,
    'total = recorded + simulated'
  );
  assert(winter.days[89].totals.waterCum === winter.summary.totalWaterM3, 'cumulative water matches last day');
});

check('Summer: no-plan parcel suffers stress, planned parcel gets irrigation, harvest fires', () => {
  assert(summer.summary.simulatedIrrigationEvents > 0, 'summer simulated irrigation');
  assert(summer.summary.recordedIrrigationEvents === 0, 'no recorded summer irrigation');
  const types = new Set();
  summer.days.forEach((d) => d.events.forEach((e) => types.add(e.type)));
  assert(types.has('stress'), 'stress event present');
  assert(types.has('irrigation'), 'irrigation event present');
  assert(types.has('harvest'), 'harvest event present');
  const harvestDays = summer.days
    .filter((d) => d.events.some((e) => e.type === 'harvest' && e.cropId === 51))
    .map((d) => d.date);
  assert(harvestDays.length === 1 && harvestDays[0] === '2026-08-20', 'tomato harvested 2026-08-20: ' + harvestDays.join(','));
  assert(summer.summary.stressDays > 0, 'stress days counted');
  const noPlanStressed = summer.days.some((d) => d.parcels[1].stressed === true);
  assert(noPlanStressed, 'parcel without plan gets stressed in Tozeur summer');
  // Seasonal crop growth rises from start to pre-harvest
  const first = summer.days[0].parcels[0].growth;
  const preHarvest = summer.days.find((d) => d.date === '2026-08-19').parcels[0].growth;
  assert(preHarvest > first, 'growth progresses: ' + first + ' → ' + preHarvest);
  // Every event is bilingual
  summer.days.forEach((d) =>
    d.events.forEach((e) => {
      assert(typeof e.fr === 'string' && e.fr.length > 0, 'fr event');
      assert(typeof e.en === 'string' && e.en.length > 0, 'en event');
    })
  );
  assert(summer.summary.siroccoDays > 0, 'sirocco days in Tunisia summer');
  assert(summer.summary.maxTemp >= 36, 'summer heat');
});

check('Headline captions are always present and bilingual', () => {
  for (const season of [winter, summer]) {
    for (const day of season.days) {
      assert(day.headline && typeof day.headline.fr === 'string' && day.headline.fr.length > 0, 'headline fr ' + day.date);
      assert(typeof day.headline.en === 'string' && day.headline.en.length > 0, 'headline en ' + day.date);
      assert(typeof day.headline.icon === 'string' && day.headline.icon.length > 0, 'headline icon ' + day.date);
    }
  }
});

check('Carbon: residue dated bucketing + spread + monotonic cumulative + final totals', () => {
  let prev = 0;
  for (const day of winter.days) {
    assert(day.totals.carbonCum >= prev - 1e-9, 'carbon never decreases on ' + day.date);
    prev = day.totals.carbonCum;
  }
  const nov20Idx = winter.days.findIndex((d) => d.date === '2026-11-20');
  const nov20 = winter.days[nov20Idx];
  const before = winter.days[nov20Idx - 1];
  // 400 kg dated + 500 kg spread over 90 days (5.56 kg/day) → *0.68
  const expectedResidueCo2 = (400 + 500 / 90) * 0.68;
  assert(Math.abs(nov20.totals.residueCo2Today - expectedResidueCo2) < 0.6, 'dated residue boost: ' + nov20.totals.residueCo2Today);
  const residueStep = nov20.totals.residueCum - before.totals.residueCum;
  assert(Math.abs(residueStep - expectedResidueCo2) < 0.8, 'residue cumulative step');
  assert(Math.abs(winter.summary.residueCarbonKg - 900 * 0.68) < 1, 'total residue carbon 612: ' + winter.summary.residueCarbonKg);
  assert(winter.summary.uptakeCarbonKg > 0, 'crop uptake carbon > 0');
  assert(
    Math.abs(winter.summary.totalCarbonKg - (winter.summary.residueCarbonKg + winter.summary.uptakeCarbonKg)) < 1,
    'total = residue + uptake'
  );
  assert(winter.days[89].totals.carbonCum === winter.summary.totalCarbonKg, 'last day carbon = summary total');
  assert(winter.summary.treesEquivalent === Math.round(winter.summary.totalCarbonKg / 22), 'trees equivalent');
  assert(winter.summary.compostTons === Math.round((900 * 0.45 / 1000) * 100) / 100, 'compost tons');
  const carbonMilestones = winter.days.reduce((n, d) => n + d.events.filter((e) => e.type === 'carbon').length, 0);
  assert(carbonMilestones >= 1, 'carbon milestones emitted');
});

check('Residues outside the season window are spread evenly', () => {
  const spread = E.createSeason(
    {
      season_days: 90,
      today: '2026-12-31',
      seed: 7,
      parcels: [{ id: 1, nom: 'A', superficie: 1, gov: 'Ariana', crops: [], plans: [] }],
      residues: { total_kg: 1000, items: [{ date: '2025-01-01', kg: 1000 }] },
    },
    { origin: ORIGIN, governorates: GOVERNORATES }
  );
  assert(Math.abs(spread.summary.residueCarbonKg - 680) < 1, 'spread residue carbon 680: ' + spread.summary.residueCarbonKg);
  assert(spread.days[89].totals.residueCum === spread.summary.residueCarbonKg, 'spread lands in cumulative');
  assert(spread.summary.uptakeCarbonKg === 0, 'no crops → no uptake');
});

check('Empty farm returns an empty replay (no fabricated data)', () => {
  const emp = E.createSeason({ season_days: 90, today: '2026-12-31', seed: 3, parcels: [], residues: { total_kg: 0, items: [] } }, {});
  assert(emp.hasFarm === false, 'hasFarm false');
  assert(emp.days.length === 0 && emp.parcels.length === 0, 'no days');
  assert(emp.summary.parcels === 0 && emp.summary.totalCarbonKg === 0, 'zero summary');
  const nul = E.createSeason(null, {});
  assert(nul.hasFarm === false, 'null payload safe');
});

check('Perennial crops stay in perennial phenology stages', () => {
  const allowed = ['vegetative', 'flowering', 'fruiting', 'ripening'];
  for (const day of winter.days) {
    const stage = day.parcels[0].crops[0].stage;
    assert(allowed.indexOf(stage) >= 0, 'perennial stage ' + stage);
    assert(day.parcels[0].crops[0].growth >= 0.05 && day.parcels[0].crops[0].growth <= 1, 'perennial growth bounds');
  }
});

check('Wiring: views, assets, bridge and service are all present (additive only)', () => {
  const read = (rel) => fs.readFileSync(path.join(__dirname, '..', rel), 'utf8');
  const carteView = read('app/Views/front/pages/carte.php');
  ['data-agftm-root', 'data-agftm-toggle', 'data-agftm-hud', 'data-agftm-intro', 'data-agftm-empty', "'timeMachine' =>", 'data-agmap-payload'].forEach((needle) => {
    assert(carteView.indexOf(needle) >= 0, 'carte.php missing ' + needle);
  });
  const head = read('app/Views/workspace/head.php');
  assert(head.indexOf('farm-time-machine.css') >= 0, 'head.php css link');
  const frontScripts = read('app/Views/front/includes/scripts.php');
  const backScripts = read('app/Views/back/partials/scripts.php');
  [frontScripts, backScripts].forEach((src, i) => {
    assert(src.indexOf('farm-time-machine-engine.js') >= 0, 'scripts ' + i + ' engine');
    assert(src.indexOf('farm-time-machine.js') >= 0, 'scripts ' + i + ' ui');
    assert(src.indexOf('agrimap.js') >= 0, 'scripts ' + i + ' keeps agrimap.js');
  });
  const agrimap = read('public/js/agrimap.js');
  ['window.AgriGreenAgriMap', 'getOrigin', 'getGovernorates', 'resetModes', 'notify'].forEach((needle) => {
    assert(agrimap.indexOf(needle) >= 0, 'agrimap.js missing ' + needle);
  });
  const ui = read('public/js/farm-time-machine.js');
  ['AgriGreenAgriMap', 'FarmTimeMachineEngine', 'agftmPoly', 'agftmLabel', "hash === '#farm-time-machine'"].forEach((needle) => {
    assert(ui.indexOf(needle) >= 0, 'farm-time-machine.js missing ' + needle);
  });
  const css = read('public/css/farm-time-machine.css');
  ['.agftm-layer', '.agmap-page.is-timemachine', '.agftm-hud', '.agftm-intro', '.agftm-label', '@media (prefers-reduced-motion: reduce)'].forEach((needle) => {
    assert(css.indexOf(needle) >= 0, 'css missing ' + needle);
  });
  assert(read('app/bootstrap.php').indexOf('FarmTimeMachineService.php') >= 0, 'bootstrap service require');
  assert(read('app/Controllers/CarteController.php').indexOf('FarmTimeMachineService') >= 0, 'controller service wiring');
  assert(read('app/Views/workspace/overview.php').indexOf('#farm-time-machine') >= 0, 'overview entry link');
});

if (failed > 0) {
  console.error('Farm Time Machine engine tests: ' + passed + ' passed, ' + failed + ' failed.');
  process.exit(1);
}
console.log('Farm Time Machine engine tests: ' + passed + ' passed, ' + failed + ' failed.');
