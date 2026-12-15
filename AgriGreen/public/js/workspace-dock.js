/* Transition 60fps Topbar <-> Sidebar flottante dans l'espace connecté agriculteur (même animation que l'Accueil). */
(function () {
  'use strict';
  const header = document.getElementById('ws-header');
  const dock = document.getElementById('ws-sidebar');
  if (!header || !dock) return;

  const ring = dock.querySelector('[data-ws-scroll-ring]');
  const ringCirc = 128.8;
  let sidebarActive = false;
  let ticking = false;

  const update = () => {
    ticking = false;
    const y = window.scrollY;
    if (ring) {
      const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
      const ratio = Math.min(1, Math.max(0, y / maxScroll));
      ring.style.strokeDashoffset = (ringCirc * (1 - ratio)).toFixed(2);
    }
    if (window.innerWidth >= 1024) {
      if (!sidebarActive && y > 150) {
        sidebarActive = true;
        header.classList.add('is-hidden-top');
        dock.classList.add('is-visible');
        dock.setAttribute('aria-hidden', 'false');
      } else if (sidebarActive && y < 100) {
        sidebarActive = false;
        dock.classList.remove('is-visible');
        dock.setAttribute('aria-hidden', 'true');
        header.classList.remove('is-hidden-top');
      }
    } else if (sidebarActive) {
      sidebarActive = false;
      dock.classList.remove('is-visible');
      dock.setAttribute('aria-hidden', 'true');
      header.classList.remove('is-hidden-top');
    }
  };

  const onScroll = () => {
    if (!ticking) {
      ticking = true;
      window.requestAnimationFrame(update);
    }
  };

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll, { passive: true });
  update();
})();
