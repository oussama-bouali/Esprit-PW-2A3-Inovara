(() => {
  const form = document.querySelector('[data-equipment-health-filters]');
  if (!form) return;

  let searchTimer;
  form.querySelectorAll('select').forEach((select) => {
    select.addEventListener('change', () => form.requestSubmit());
  });
  const search = form.querySelector('input[name="search"]');
  if (search) {
    search.addEventListener('input', () => {
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(() => form.requestSubmit(), 350);
    });
  }
})();
