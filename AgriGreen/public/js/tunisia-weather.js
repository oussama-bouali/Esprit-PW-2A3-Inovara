(function () {
  'use strict';
  const root = document.querySelector('[data-tn-weather]');
  if (!root) return;

  const select = root.querySelector('[data-tn-gov]');
  const tempEl = root.querySelector('[data-tn-temp]');
  const condEl = root.querySelector('[data-tn-cond]');
  const icoEl = root.querySelector('[data-tn-ico]');
  const humEl = root.querySelector('[data-tn-hum]');
  const windEl = root.querySelector('[data-tn-wind]');
  const rainEl = root.querySelector('[data-tn-rain]');
  const tipEl = root.querySelector('[data-tn-tip]');
  const daysEl = root.querySelector('[data-tn-days]');
  const isEn = () => document.documentElement.lang === 'en';

  const GOVS = {
    tunis:    { name: 'Tunis',     lat: 36.8065, lon: 10.1815 },
    nabeul:   { name: 'Nabeul',    lat: 36.4561, lon: 10.7376 },
    bizerte:  { name: 'Bizerte',   lat: 37.2744, lon: 9.8739  },
    beja:     { name: 'Béja',      lat: 36.7256, lon: 9.1817  },
    jendouba: { name: 'Jendouba',  lat: 36.5011, lon: 8.7802  },
    siliana:  { name: 'Siliana',   lat: 36.0849, lon: 9.3708  },
    sousse:   { name: 'Sousse',    lat: 35.8256, lon: 10.6369 },
    monastir: { name: 'Monastir',  lat: 35.7779, lon: 10.8262 },
    mahdia:   { name: 'Mahdia',    lat: 35.5047, lon: 11.0622 },
    kairouan: { name: 'Kairouan',  lat: 35.6781, lon: 10.0963 },
    kasserine:{ name: 'Kasserine', lat: 35.1676, lon: 8.8365  },
    sfax:     { name: 'Sfax',      lat: 34.7406, lon: 10.7603 },
    gafsa:    { name: 'Gafsa',     lat: 34.4250, lon: 8.7842  },
    gabes:    { name: 'Gabès',     lat: 33.8815, lon: 10.0982 },
    tozeur:   { name: 'Tozeur',    lat: 33.9197, lon: 8.1335  },
    medenine: { name: 'Médenine',  lat: 33.3549, lon: 10.5055 }
  };

  const wmoInfo = code => {
    const c = Number(code);
    const en = isEn();
    if (c === 0) return ['☀️', en ? 'Clear sky' : 'Ciel dégagé'];
    if (c <= 2) return ['🌤️', en ? 'Partly cloudy' : 'Partiellement nuageux'];
    if (c === 3) return ['☁️', en ? 'Overcast' : 'Couvert'];
    if (c === 45 || c === 48) return ['🌫️', en ? 'Foggy' : 'Brouillard'];
    if (c >= 51 && c <= 67) return ['🌦️', en ? 'Rain showers' : 'Pluie / Averses'];
    if (c >= 71 && c <= 77) return ['❄️', en ? 'Snow' : 'Neige'];
    if (c >= 80 && c <= 82) return ['🌧️', en ? 'Heavy showers' : 'Fortes averses'];
    if (c >= 95) return ['⛈️', en ? 'Thunderstorm' : 'Orage'];
    return ['🌤️', en ? 'Mild weather' : 'Temps clément'];
  };

  const buildAgroTip = (temp, wind, rainProb) => {
    const en = isEn();
    if (rainProb >= 50) {
      return en
        ? 'Rain likely soon — consider pausing scheduled irrigation to conserve water.'
        : 'Pluie probable — pensez à suspendre l’arrosage prévu pour économiser l’eau.';
    }
    if (temp >= 33) {
      return en
        ? 'High heat — irrigate at dawn or dusk to minimize evaporation and crop stress.'
        : 'Forte chaleur — irriguez tôt le matin ou en soirée pour limiter l’évaporation.';
    }
    if (wind >= 28) {
      return en
        ? 'Strong wind — avoid foliar treatments or spraying until winds calm down.'
        : 'Vent soutenu — évitez les traitements foliaires et pulvérisations aujourd’hui.';
    }
    if (temp <= 8) {
      return en
        ? 'Cool temperatures — protect young seedlings and check greenhouse ventilation.'
        : 'Températures fraîches — protégez les jeunes plants et surveillez les serres.';
    }
    return en
      ? 'Favorable conditions for field inspection, soil work, and routine irrigation.'
      : 'Conditions favorables pour les travaux aux champs, la taille et le suivi des parcelles.';
  };

  const STORAGE_KEY = 'ag_tn_weather_gov';
  let currentGov = 'tunis';
  try {
    const saved = localStorage.getItem(STORAGE_KEY);
    if (saved && GOVS[saved]) currentGov = saved;
  } catch (_) {}

  if (select) {
    if (select.options.length === 0) {
      Object.entries(GOVS).forEach(([key, g]) => {
        const opt = document.createElement('option');
        opt.value = key;
        opt.textContent = g.name;
        select.append(opt);
      });
    }
    select.value = currentGov;
    select.hidden = true;

    // Build sleek custom governorate pill + 2-column floating menu
    const picker = document.createElement('div');
    picker.className = 'ag-gov-picker';

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'ag-gov-trigger';
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.setAttribute('aria-expanded', 'false');
    btn.innerHTML = '<span class="ag-gov-pin" aria-hidden="true">📍</span>'
      + '<span class="ag-gov-label"></span>'
      + '<svg class="ag-gov-chev" viewBox="0 0 20 20" width="14" height="14" aria-hidden="true"><path d="M5.5 7.5 10 12l4.5-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    const labelSpan = btn.querySelector('.ag-gov-label');
    labelSpan.textContent = (GOVS[currentGov] || GOVS.tunis).name;

    const menu = document.createElement('div');
    menu.className = 'ag-gov-menu';
    menu.setAttribute('role', 'listbox');
    menu.hidden = true;

    const closeMenu = () => {
      menu.hidden = true;
      picker.classList.remove('is-open');
      btn.setAttribute('aria-expanded', 'false');
    };

    const renderOptions = () => {
      menu.replaceChildren();
      Object.entries(GOVS).forEach(([key, g]) => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'ag-gov-opt' + (key === currentGov ? ' is-selected' : '');
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', String(key === currentGov));
        item.textContent = g.name;
        item.addEventListener('click', () => {
          currentGov = key;
          select.value = key;
          labelSpan.textContent = g.name;
          try { localStorage.setItem(STORAGE_KEY, currentGov); } catch (_) {}
          renderOptions();
          closeMenu();
          fetchWeather(currentGov);
        });
        menu.append(item);
      });
    };

    renderOptions();

    btn.addEventListener('click', e => {
      e.stopPropagation();
      const willOpen = menu.hidden;
      menu.hidden = !willOpen;
      picker.classList.toggle('is-open', willOpen);
      btn.setAttribute('aria-expanded', String(willOpen));
    });

    document.addEventListener('click', e => {
      if (!picker.contains(e.target)) closeMenu();
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && !menu.hidden) closeMenu();
    });

    picker.append(btn, menu);
    select.insertAdjacentElement('afterend', picker);
  }

  const fetchWeather = async govKey => {
    const g = GOVS[govKey] || GOVS.tunis;
    const url = 'https://api.open-meteo.com/v1/forecast'
      + '?latitude=' + g.lat
      + '&longitude=' + g.lon
      + '&current=temperature_2m,relative_humidity_2m,wind_speed_10m,weather_code'
      + '&daily=weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max'
      + '&timezone=Africa%2FTunis&forecast_days=4';

    try {
      const res = await fetch(url);
      if (!res.ok) throw new Error('weather http ' + res.status);
      const data = await res.json();
      const cur = data.current || {};
      const daily = data.daily || {};

      const temp = Math.round(Number(cur.temperature_2m ?? 20));
      const hum = Math.round(Number(cur.relative_humidity_2m ?? 50));
      const wind = Math.round(Number(cur.wind_speed_10m ?? 10));
      const rainProb = Math.round(Number((daily.precipitation_probability_max && daily.precipitation_probability_max[0]) ?? 0));
      const [ico, label] = wmoInfo(cur.weather_code);

      if (icoEl) icoEl.textContent = ico;
      if (tempEl) tempEl.textContent = temp + '°C';
      if (condEl) condEl.textContent = label;
      if (humEl) humEl.textContent = hum + '%';
      if (windEl) windEl.textContent = wind + ' km/h';
      if (rainEl) rainEl.textContent = rainProb + '%';
      if (tipEl) tipEl.textContent = buildAgroTip(temp, wind, rainProb);

      if (daysEl && Array.isArray(daily.time)) {
        daysEl.replaceChildren();
        const fmt = new Intl.DateTimeFormat(isEn() ? 'en-GB' : 'fr-FR', { weekday: 'short' });
        for (let i = 1; i <= 3 && i < daily.time.length; i++) {
          const d = new Date(daily.time[i] + 'T12:00:00');
          const [dIco] = wmoInfo(daily.weather_code ? daily.weather_code[i] : 0);
          const hi = Math.round(Number(daily.temperature_2m_max ? daily.temperature_2m_max[i] : temp));
          const lo = Math.round(Number(daily.temperature_2m_min ? daily.temperature_2m_min[i] : temp - 6));
          const chip = document.createElement('div');
          chip.className = 'ag-weather-day';
          chip.innerHTML = '<span>' + fmt.format(d) + '</span><b>' + dIco + ' ' + hi + '°</b><small>' + lo + '°</small>';
          daysEl.append(chip);
        }
      }
    } catch (_) {
      if (condEl) condEl.textContent = isEn() ? 'Weather offline' : 'Météo hors ligne';
      if (tipEl) {
        tipEl.textContent = isEn()
          ? 'Live weather needs an internet connection. Your local farm tools remain fully available.'
          : 'La météo en direct nécessite une connexion internet. Vos outils locaux restent disponibles.';
      }
    }
  };

  fetchWeather(currentGov);
})();
