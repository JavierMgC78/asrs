document.addEventListener('DOMContentLoaded', () => {
  const root = document.querySelector('.cea-admisiones');
  if (!root) return;

  // 1. Preselección desde query string (?nivel=primaria o ?interes=transporte)
  const params = new URLSearchParams(window.location.search);
  const nivelParam = params.get('nivel');
  const careParam = params.get('interes');

  const nivelSelect = root.querySelector('#nivel-interes');
  const careSelect = root.querySelector('#servicio-care');

  if (nivelParam && nivelSelect && nivelSelect.querySelector(`option[value="${nivelParam}"]`)) {
    nivelSelect.value = nivelParam;
  }

  if (careParam && careSelect && careSelect.querySelector(`option[value="${careParam}"]`)) {
    careSelect.value = careParam;
  }

  // 2. Scroll suave a anclas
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

  // 3. Acordeón FAQ
  root.querySelectorAll('.faq-item__trigger').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const isExpanded = trigger.getAttribute('aria-expanded') === 'true';
      const panel = trigger.nextElementSibling;
      const icon = trigger.querySelector('.faq-item__icon');
      trigger.setAttribute('aria-expanded', String(!isExpanded));
      if (panel) panel.hidden = isExpanded;
      if (icon) icon.textContent = isExpanded ? '+' : '−';
    });
  });

  // 4. Validación y envío del formulario
  const form = root.querySelector('#form-admisiones');
  const statusEl = root.querySelector('#adm-form-status');
  if (!form || !statusEl) return;

  const setError = (fieldId, message) => {
    const input = form.querySelector(`#${fieldId}`);
    const errorEl = form.querySelector(`[data-error-for="${fieldId}"]`);
    if (input) input.classList.toggle('is-invalid', Boolean(message));
    if (errorEl) errorEl.textContent = message || '';
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    statusEl.hidden = true;

    const nombre = form.querySelector('#tutor-nombre').value.trim();
    const telefono = form.querySelector('#tutor-telefono').value.trim();
    const correo = form.querySelector('#tutor-correo').value.trim();
    const nivel = form.querySelector('#nivel-interes').value;
    const acepta = form.querySelector('#acepta-aviso').checked;

    let valid = true;
    setError('tutor-nombre', nombre ? '' : 'Ingresa el nombre del padre, madre o tutor.');
    if (!nombre) valid = false;

    const digits = telefono.replace(/\D/g, '');
    setError('tutor-telefono', digits.length >= 10 ? '' : 'Ingresa un teléfono válido de al menos 10 dígitos.');
    if (digits.length < 10) valid = false;

    const emailOk = !correo || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo);
    setError('tutor-correo', emailOk ? '' : 'Revisa el formato del correo electrónico.');
    if (!emailOk) valid = false;

    setError('nivel-interes', nivel ? '' : 'Selecciona el nivel educativo de interés.');
    if (!nivel) valid = false;

    setError('acepta-aviso', acepta ? '' : 'Debes aceptar el Aviso de Privacidad para continuar.');
    if (!acepta) valid = false;

    if (!valid) {
      statusEl.className = 'form-status form-status--err';
      statusEl.textContent = 'Revisa los campos marcados antes de enviar.';
      statusEl.hidden = false;
      return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.textContent = 'Enviando...';

    try {
      const response = await fetch(form.getAttribute('action'), {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: new FormData(form),
      });

      if (!response.ok) throw new Error('HTTP ' + response.status);

      statusEl.className = 'form-status form-status--ok';
      statusEl.textContent = 'Solicitud registrada. Coordinación se comunicará para confirmar tu visita.';
      statusEl.hidden = false;
      form.reset();
    } catch (_) {
      statusEl.className = 'form-status form-status--err';
      statusEl.textContent = 'No se pudo enviar en este momento. Intenta de nuevo o contacta a coordinación.';
      statusEl.hidden = false;
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Solicitar cita o informes';
    }
  });
});