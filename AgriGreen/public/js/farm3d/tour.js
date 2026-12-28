import {createFarmScene, isWebGLAvailable} from './scene.js';
import {createPalette} from './objects.js';
import {createFarmEnvironment} from './environment.js';
import {createAgriculturalZones} from './zones.js';
import {createCameraRig} from './camera.js';

// The public tour uses sample crops only. No account or dashboard requests.
let start;
export function visit(dialog, zoneId) {
  if (!isWebGLAvailable()) throw new Error('WebGL 2 required');
  start ??= buildTour(dialog);
  start(zoneId);
}

function buildTour(dialog) {
  const view = createFarmScene(dialog.querySelector('.tour-stage'));
  const palette = createPalette();
  const land = createFarmEnvironment(view.scene, palette);
  const farm = createAgriculturalZones(view.scene, palette);
  const camera = createCameraRig(view.camera, view.renderer.domElement);
  const controls = dialog.querySelector('.tour-controls');
  const status = dialog.querySelector('p');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const en = dialog.dataset.lang === 'en';
  const names = en ? ['Overview','Fields','Irrigation','Budget','Equipment','Residues','Advice','Market','Forum','Livestock'] : ['Vue globale','Parcelles','Irrigation','Budget','Matériel','Résidus','Conseils','Boutique','Forum','Élevage'];
  farm.updateFromData({
    parcelles: Array.from({length:6}, (_,id)=>({id})),
    cultures: ['Blé','Tomate','Olive','Piment','Tomate','Blé'].map((nom,parcelle_id)=>({nom,parcelle_id})),
    irrigation: {kpis:{active_plans:1}},
    elevage: {total_heads:24, total_lots:3, attention_heads:0},
  });
  const play = dialog.querySelector('[data-play]');
  let timer, index = 0;
  const stop = ()=>{
    clearInterval(timer);
    timer = null;
    play.textContent = en ? 'Guided tour' : 'Visite guidée';
  };
  play.onclick = ()=>{
    if (timer) return stop();
    play.textContent = 'Pause';
    select(index%farm.zones.length+1);
    timer = setInterval(()=>{
      if (document.hidden) return;
      if (index===farm.zones.length) {
        stop();
        select(0);
      } else select(index+1);
    },5500);
  };
  function select(next) {
    index = next;
    const zone = farm.zones[index-1];
    if (zone) camera.focusZone(zone);
    else camera.resetOverview();
    status.textContent = en ? (zone ? names[index] : 'Drag to rotate or choose a zone.')
      : zone?.subtitle || 'Glissez pour tourner la vue ou choisissez une zone.';
    Array.from(controls.children).forEach((button,i)=>button.setAttribute('aria-pressed',String(i===index)));
  }
  names.forEach((name,i)=>{
    const button = document.createElement('button');
    button.textContent = name;
    button.onclick = ()=>{ stop(); select(i); };
    controls.append(button);
  });
  view.bindLight(dialog.querySelector('[data-light]'));
  let frame, previous, elapsed = 0;
  function render(time) {
    const dt = Math.min(.05,(time-previous)/1000);
    previous = time;
    camera.update(dt);
    const duskFactor = view.updateAtmosphere ? view.updateAtmosphere(dt) : 0;
    if (!reduced.matches) {
      elapsed += dt;
      land.update(elapsed, duskFactor);
      farm.animate(elapsed);
    }
    view.renderer.render(view.scene,view.camera);
    view.checkPerformance(time);
    frame = requestAnimationFrame(render);
  }
  dialog.onclose = ()=>{
    stop();
    cancelAnimationFrame(frame);
    window.removeEventListener('resize',view.resize);
  };
  return id=>{
    view.resize();
    select(farm.zones.findIndex(z=>z.id===id)+1);
    window.addEventListener('resize',view.resize);
    previous = performance.now();
    frame = requestAnimationFrame(render);
  };
}
