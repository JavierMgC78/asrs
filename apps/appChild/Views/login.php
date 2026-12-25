<section class="cea-login" aria-labelledby="login-title">
  <div class="cea-login__container">
    <div class="cea-login__card">
      <header class="cea-login__header">
        <span class="cea-login__eyebrow">Centro Educativo América · Portal Institucional</span>
        <h1 id="login-title" class="cea-login__title">Iniciar sesión</h1>
        <p class="cea-login__subtitle">
          Accede con tu usuario o correo institucional para ingresar a la plataforma académica y administrativa del CEA.
        </p>
      </header>

      <div
        id="login-feedback"
        class="cea-login__feedback"
        role="alert"
        aria-live="polite"
        hidden
      ></div>

      <form id="login-form" class="cea-login__form" action="/login" method="post" novalidate>
        <div class="cea-login__field">
          <label for="login-identifier" class="cea-login__label">Usuario o correo electrónico</label>
          <input
            type="text"
            id="login-identifier"
            name="identifier"
            class="cea-login__input"
            autocomplete="username"
            placeholder="ejemplo@cea.edu.mx o usuario"
            required
          >
        </div>

        <div class="cea-login__field">
          <label for="login-password" class="cea-login__label">Contraseña</label>
          <div class="cea-login__password-wrap">
            <input
              type="password"
              id="login-password"
              name="password"
              class="cea-login__input cea-login__input--password"
              autocomplete="current-password"
              placeholder="Ingresa tu contraseña"
              required
            >
            <button
              type="button"
              id="toggle-password"
              class="cea-login__toggle"
              aria-label="Mostrar contraseña"
              aria-pressed="false"
            >
              <i class="fa-regular fa-eye" aria-hidden="true"></i>
              <span class="cea-login__toggle-text">Mostrar</span>
            </button>
          </div>
        </div>

        <button type="submit" id="login-submit" class="cea-login__submit">
          <span class="cea-login__submit-text">Iniciar sesión</span>
        </button>
      </form>

      <footer class="cea-login__footer">
        <p>Acceso protegido · Educación, Formación y Desarrollo</p>
      </footer>
    </div>
  </div>
</section>
