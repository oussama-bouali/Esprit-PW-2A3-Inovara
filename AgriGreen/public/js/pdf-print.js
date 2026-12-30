(function () {
  'use strict';
  const printBtn = document.querySelector('[data-pdf-print]');
  const backBtn = document.querySelector('[data-pdf-back]');
  if (printBtn) {
    printBtn.addEventListener('click', () => window.print());
  }
  if (backBtn) {
    backBtn.addEventListener('click', () => {
      if (window.history.length > 1) window.history.back();
      else window.close();
    });
  }
  window.addEventListener('load', () => {
    setTimeout(() => {
      try { window.print(); } catch (_) {}
    }, 350);
  }, { once: true });
})();
