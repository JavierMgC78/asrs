document.addEventListener('DOMContentLoaded', () => {
  // 1. Desplazamiento suave para anclas internas dentro de la landing
  const anchorLinks = document.querySelectorAll('.cea-landing a[href^="#"]');

  anchorLinks.forEach((link) => {
    link.addEventListener('click', (event) => {
      const targetId = link.getAttribute('href');
      if (!targetId || targetId === '#') return;

      const targetEl = document.querySelector(targetId);
      if (!targetEl) return;

      event.preventDefault();
      targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // 2. Animación discreta de entrada al hacer scroll
  const animatedBlocks = document.querySelectorAll(
    '.cea-landing .level-card, .cea-landing .care-card, .cea-landing .post-card, .cea-landing .split > div'
  );

  if (!('IntersectionObserver' in window)) return;

  animatedBlocks.forEach((el) => el.classList.add('reveal'));

  const observer = new IntersectionObserver(
    (entries, obs) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        obs.unobserve(entry.target);
      });
    },
    { threshold: 0.12 }
  );

  animatedBlocks.forEach((el) => observer.observe(el));
});