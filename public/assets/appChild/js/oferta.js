document.addEventListener('DOMContentLoaded', () => {
  const root = document.querySelector('.cea-oferta');
  if (!root) return;

  const tabs = root.querySelectorAll('[data-level-tab]');
  const panels = root.querySelectorAll('[data-level-panel]');
  const jumps = root.querySelectorAll('[data-level-jump]');

  const focusLevel = (levelKey, shouldScroll = true) => {
    tabs.forEach((tab) => {
      const isMatch = tab.getAttribute('data-level-tab') === levelKey;
      tab.classList.toggle('is-active', isMatch);
      tab.setAttribute('aria-selected', String(isMatch));
    });

    let targetPanel = null;
    panels.forEach((panel) => {
      const isMatch = panel.getAttribute('data-level-panel') === levelKey;
      panel.classList.toggle('is-focused', isMatch);
      if (isMatch) targetPanel = panel;
    });

    if (shouldScroll && targetPanel) {
      targetPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  };

  tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      focusLevel(tab.getAttribute('data-level-tab'), true);
    });
  });

  jumps.forEach((link) => {
    link.addEventListener('click', (event) => {
      const levelKey = link.getAttribute('data-level-jump');
      if (!levelKey) return;
      event.preventDefault();
      focusLevel(levelKey, true);
    });
  });
});