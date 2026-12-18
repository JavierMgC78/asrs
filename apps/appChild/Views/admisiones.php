<main class="cea-page cea-admisiones" id="contenido-principal">

  <!-- Encabezado -->
  <section class="page-hero">
    <div class="container page-hero__grid">
      <div>
        <nav class="breadcrumb" aria-label="Ruta de navegación">
          <a href="/">Inicio</a>
          <span aria-hidden="true">/</span>
          <span>Admisiones</span>
        </nav>
        <span class="eyebrow">Proceso de Inscripción</span>
        <h1>Admisiones CEA</h1>
        <p class="page-hero__lead">
          Conoce los pasos, requisitos y agenda una visita para recorrer nuestras instalaciones en Mérida antes de tomar tu decisión[cite: 1].
        </p>

        <div class="adm-pills" aria-label="Accesos rápidos">
          <a href="#pasos" class="pill">Pasos</a>
          <a href="#requisitos" class="pill">Requisitos</a>
          <a href="#agendar-cita" class="pill pill--solid">Agendar visita</a>
        </div>
      </div>

      <div class="page-hero__media">
        <div class="photo-slot photo-slot--landscape" role="img" aria-label="Espacio para fotografía de recepción o recorrido escolar">
          <span class="photo-slot__tag">ADM-00 · Horizontal (4:3)</span>
          <p class="photo-slot__desc">
            <strong>Qué tomar:</strong> Área de recepción o recorrido guiado con iluminación natural y orden visible, sin documentos ni datos personales a la vista[cite: 1].
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- Pasos del proceso -->
  <section class="section" id="pasos" aria-labelledby="pasos-title">
    <div class="container">
      <div class="section-header">
        <span class="eyebrow">Ruta Clara</span>
        <h2 id="pasos-title">Cómo se realiza la admisión</h2>
        <p>Un acompañamiento ordenado, sin trámites confusos ni presiones comerciales.</p>
      </div>

      <ol class="steps-grid">
        <li class="step-card">
          <span class="step-card__num">01</span>
          <h3>Recorrido y entrevista</h3>
          <p>Agenda una visita para conocer el plantel, el modelo de cada nivel y resolver dudas operativas[cite: 1].</p>
        </li>
        <li class="step-card">
          <span class="step-card__num">02</span>
          <h3>Integración de expediente</h3>
          <p>Entrega la documentación básica del alumno y verifica disponibilidad de cupo en el grado solicitado.</p>
        </li>
        <li class="step-card">
          <span class="step-card__num">03</span>
          <h3>Confirmación y pagos</h3>
          <p>Recibe las indicaciones de inscripción y acceso a nuestro sistema institucional de pagos[cite: 1].</p>
        </li>
        <li class="step-card">
          <span class="step-card__num">04</span>
          <h3>Bienvenida y plataforma</h3>
          <p>Activa tus accesos de seguimiento escolar y coordina servicios opcionales del Programa C.A.R.E.[cite: 1].</p>
        </li>
      </ol>
    </div>
  </section>

  <!-- Requisitos y Fechas -->
  <section class="section section--alt" id="requisitos" aria-labelledby="req-title">
    <div class="container split">
      <div class="split__content">
        <span class="eyebrow">Documentación Base</span>
        <h2 id="req-title">Requisitos habituales</h2>
        <p>La lista exacta puede variar según el nivel (Preescolar, Primaria o Secundaria) o traslado de ciclo:</p>
        <ul class="check-list">
          <li>Acta de nacimiento y CURP del alumno.</li>
          <li>Identificación oficial de madre, padre o tutor.</li>
          <li>Constancia de estudios, boleta o carta de buena conducta (según grado).</li>
          <li>Cartilla de vacunación o información médica relevante (en caso de alergias o cuidados).</li>
        </ul>

        <div class="dates-box">
          <h3>Fechas y atención</h3>
          <p><strong>Periodo:</strong> Inscripciones y recorridos sujetos a cupo por nivel.</p>
          <p><strong>Soporte de plataforma:</strong> Lunes a viernes, 08:00 a 16:00 hrs (WhatsApp Business institucional)[cite: 1].</p>
        </div>
      </div>

      <div class="split__media">
        <div class="photo-slot photo-slot--landscape" role="img" aria-label="Espacio para fotografía de aula preparada">
          <span class="photo-slot__tag">ADM-01 · Horizontal (4:3)</span>
          <p class="photo-slot__desc">
            <strong>Qué tomar:</strong> Salón listo para recibir estudiantes, pupitres alineados, pizarrón limpio y luz natural lateral[cite: 1].
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- Formulario para agendar cita o recorrido -->
  <section class="section" id="agendar-cita" aria-labelledby="form-title">
    <div class="container adm-form-layout">
      <div class="adm-form-intro">
        <span class="eyebrow">Atención Directa</span>
        <h2 id="form-title">Agenda tu visita o solicita informes</h2>
        <p>
          Déjanos tus datos y el nivel de interés. Coordinación se pondrá en contacto contigo para confirmar horario de recorrido o enviar información puntual[cite: 1].
        </p>

        <div class="canal-note">
          <strong>Canales oficiales</strong>
          <p>Sitio: <code>centroeducativoamerica.edu.mx</code></p>
          <p>Pagos: <code>sistema.centroeducativoamerica.edu.mx</code>[cite: 1]</p>
        </div>
      </div>

      <form class="adm-form" id="form-admisiones" action="/api/admisiones/cita" method="post" novalidate>
        <div class="form-row">
          <label for="tutor-nombre">Nombre de madre, padre o tutor *</label>
          <input type="text" id="tutor-nombre" name="tutor_nombre" required autocomplete="name" placeholder="Ej. Laura Méndez">
          <span class="form-error" data-error-for="tutor-nombre"></span>
        </div>

        <div class="form-grid-2">
          <div class="form-row">
            <label for="tutor-telefono">Teléfono / WhatsApp *</label>
            <input type="tel" id="tutor-telefono" name="tutor_telefono" required autocomplete="tel" placeholder="999 000 0000">
            <span class="form-error" data-error-for="tutor-telefono"></span>
          </div>

          <div class="form-row">
            <label for="tutor-correo">Correo electrónico</label>
            <input type="email" id="tutor-correo" name="tutor_correo" autocomplete="email" placeholder="correo@ejemplo.com">
            <span class="form-error" data-error-for="tutor-correo"></span>
          </div>
        </div>

        <div class="form-grid-2">
          <div class="form-row">
            <label for="nivel-interes">Nivel educativo *</label>
            <select id="nivel-interes" name="nivel_interes" required>
              <option value="">Selecciona un nivel</option>
              <option value="preescolar">Preescolar (Ámbar)</option>
              <option value="primaria">Primaria (Royal)</option>
              <option value="secundaria">Secundaria (Rojo Quemado)</option>
            </select>
            <span class="form-error" data-error-for="nivel-interes"></span>
          </div>

          <div class="form-row">
            <label for="servicio-care">Interés en Programa C.A.R.E.</label>
            <select id="servicio-care" name="servicio_care">
              <option value="">Sin especificar</option>
              <option value="transporte">Transporte Seguro</option>
              <option value="alimentacion">Alimentación Saludable</option>
              <option value="estancia">Estancia Extendida (After School)</option>
              <option value="todos">Más de un servicio</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <label for="comentarios">Comentarios o preferencia de horario</label>
          <textarea id="comentarios" name="comentarios" rows="3" placeholder="Indica si vienes de traslado o tienes alguna duda específica."></textarea>
        </div>

        <label class="form-check">
          <input type="checkbox" id="acepta-aviso" name="acepta_aviso" required>
          <span>He leído y acepto el <a href="/aviso-de-privacidad">Aviso de Privacidad</a> para el seguimiento de mi solicitud[cite: 1].</span>
        </label>
        <span class="form-error" data-error-for="acepta-aviso"></span>

        <button type="submit" class="btn btn--primary btn--full">Solicitar cita o informes</button>
        <div class="form-status" id="adm-form-status" role="status" aria-live="polite" hidden></div>
      </form>
    </div>
  </section>

  <!-- Preguntas frecuentes -->
  <section class="section section--alt" id="adm-faq" aria-labelledby="adm-faq-title">
    <div class="container faq-wrap">
      <div class="section-header">
        <span class="eyebrow">Preguntas Frecuentes</span>
        <h2 id="adm-faq-title">Antes de tu visita</h2>
      </div>

      <div class="faq-list">
        <div class="faq-item">
          <button type="button" class="faq-item__trigger" aria-expanded="false">
            ¿Puedo inscribir a mi hijo en un grado intermedio?
            <span class="faq-item__icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-item__panel" hidden>
            <p>Sí. Cada nivel cuenta con bases sólidas para recibir alumnos en distintos momentos de su formación, sujeto a cupo y revisión de expediente[cite: 1].</p>
          </div>
        </div>

        <div class="faq-item">
          <button type="button" class="faq-item__trigger" aria-expanded="false">
            ¿Dónde consulto tareas una vez inscrito?
            <span class="faq-item__icon" aria-hidden="true">+</span>
          </button>
          <div class="faq-item__panel" hidden>
            <p>Las familias cuentan con acceso a la plataforma Moodle institucional como exhibidor informativo de actividades y tareas puntuales[cite: 1].</p>
          </div>
        </div>
      </div>
    </div>
  </section>

</main>