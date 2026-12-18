document.addEventListener('DOMContentLoaded', () => {
  const toggles = document.querySelectorAll('.cea-nosotros [data-toggle-target]');

  toggles.forEach((btn) => {
    const selector = btn.getAttribute('data-toggle-target');
    const panel = selector ? document.querySelector(selector) : null;
    if (!panel) return;

    btn.addEventListener('click', () => {
      const isExpanded = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', String(!isExpanded));
      panel.classList.toggle('is-collapsed', isExpanded);
      btn.textContent = isExpanded ? 'Leer criterio' : 'Ocultar criterio';
    });
  });
});