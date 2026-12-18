document.addEventListener('DOMContentLoaded', () => {
  const root = document.querySelector('.cea-care');
  if (!root) return;

  // 1. Scroll suave para los pills y enlaces internos hacia pilares C.A.R.E.
  root.querySelectorAll('a[href^="#"]').forEach((link) => {
    link.addEventListener('click', (event) => {
      const targetId = link.getAttribute('href');
      if (!targetId || targetId === '#') return;
      const targetEl = root.querySelector(targetId);
      if (!targetEl) return;

      event.preventDefault();
      targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // 2. Acordeón de preguntas frecuentes
  const triggers = root.querySelectorAll('.faq-item__trigger');

  triggers.forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
      const panel = trigger.nextElementSibling;
      const icon = trigger.querySelector('.faq-item__icon');

      // Cerrar otros abiertos para mantener la vista limpia
      triggers.forEach((other) => {
        if (other === trigger) return;
        other.setAttribute('aria-expanded', 'false');
        if (other.nextElementSibling) other.nextElementSibling.hidden = true;
        const otherIcon = other.querySelector('.faq-item__icon');
        if (otherIcon) otherIcon.textContent = '+';
      });

      trigger.setAttribute('aria-expanded', String(!isExpanded));
      if (panel) panel.hidden = isExpanded;
      if (icon) icon.textContent = isExpanded ? '+' : '−';
    });
  });
});