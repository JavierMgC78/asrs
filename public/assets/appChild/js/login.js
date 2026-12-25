document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('login-form');
  const identifierInput = document.getElementById('login-identifier');
  const passwordInput = document.getElementById('login-password');
  const toggleBtn = document.getElementById('toggle-password');
  const submitBtn = document.getElementById('login-submit');
  const feedbackBox = document.getElementById('login-feedback');

  if (!form || !identifierInput || !passwordInput || !toggleBtn || !submitBtn || !feedbackBox) {
    return;
  }

  const toggleText = toggleBtn.querySelector('.cea-login__toggle-text');
  const toggleIcon = toggleBtn.querySelector('i');
  const submitText = submitBtn.querySelector('.cea-login__submit-text');
  const defaultSubmitLabel = submitText ? submitText.textContent : 'Iniciar sesión';

  const showFeedback = (message, type = 'error') => {
    feedbackBox.textContent = message;
    feedbackBox.hidden = false;
    feedbackBox.classList.remove('cea-login__feedback--error', 'cea-login__feedback--success');
    feedbackBox.classList.add(
      type === 'success' ? 'cea-login__feedback--success' : 'cea-login__feedback--error'
    );
  };

  const clearFeedback = () => {
    feedbackBox.hidden = true;
    feedbackBox.textContent = '';
    feedbackBox.classList.remove('cea-login__feedback--error', 'cea-login__feedback--success');
    identifierInput.classList.remove('cea-login__input--invalid');
    passwordInput.classList.remove('cea-login__input--invalid');
  };

  const setLoading = (isLoading) => {
    submitBtn.disabled = isLoading;
    if (submitText) {
      submitText.textContent = isLoading ? 'Verificando acceso...' : defaultSubmitLabel;
    }
  };

  toggleBtn.addEventListener('click', () => {
    const isPassword = passwordInput.type === 'password';
    passwordInput.type = isPassword ? 'text' : 'password';
    toggleBtn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
    toggleBtn.setAttribute('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');

    if (toggleText) {
      toggleText.textContent = isPassword ? 'Ocultar' : 'Mostrar';
    }
    if (toggleIcon) {
      toggleIcon.className = isPassword ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    }
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFeedback();

    const identifier = identifierInput.value.trim();
    const password = passwordInput.value;

    if (identifier === '' || password === '') {
      if (identifier === '') {
        identifierInput.classList.add('cea-login__input--invalid');
      }
      if (password === '') {
        passwordInput.classList.add('cea-login__input--invalid');
      }
      showFeedback('Por favor ingresa tu usuario o correo electrónico y tu contraseña.');
      return;
    }

    setLoading(true);

    try {
      const response = await fetch(form.getAttribute('action') || '/login', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ identifier, password }),
      });

      let payload = null;
      try {
        payload = await response.json();
      } catch {
        payload = null;
      }

      if (!response.ok || !payload || payload.success !== true) {
        const message =
          payload && typeof payload.message === 'string' && payload.message !== ''
            ? payload.message
            : 'No fue posible iniciar sesión. Verifica tus credenciales.';
        showFeedback(message, 'error');
        setLoading(false);
        return;
      }

      showFeedback('Acceso verificado. Redirigiendo...', 'success');
      const targetUrl =
        typeof payload.redirect === 'string' && payload.redirect !== '' ? payload.redirect : '/';
      window.location.assign(targetUrl);
    } catch {
      showFeedback('Ocurrió un problema de comunicación. Inténtalo de nuevo.');
      setLoading(false);
    }
  });
});
