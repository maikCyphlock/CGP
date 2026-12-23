<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  @php $rol = old('rol', $mod); @endphp
  <title>Acceso Administrativo - Contraloría del Municipio Páez</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;700;900&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <style>
    h1, h2, h3 { font-family: 'Inter', sans-serif; text-transform: uppercase; letter-spacing: -0.5px; }
    p { text-align: justify; line-height: 1.7; }
    body { font-family: 'Inter', sans-serif; background-color: #0d1b3e; margin: 0; height: 100vh; overflow: hidden; }
    .login-wrapper { display: flex; height: 100vh; }

    .login-info {
      background: linear-gradient(135deg, rgba(13, 27, 62, 0.93) 0%, rgba(13, 27, 62, 0.93) 100%), url('{{ asset('assets/img/portadahero.jpg') }}');
      background-size: cover; background-position: center;
      width: 50%; color: white; display: flex; align-items: center; justify-content: center; padding: 40px; position: relative;
    }
    .info-content { max-width: 450px; z-index: 2; }
    .login-info h1 { font-family: 'Roboto', sans-serif; font-weight: 900; font-size: 2.5rem; margin-bottom: 5px; }
    .login-info p { font-size: 0.95rem; line-height: 1.6; opacity: 0.8; }

    /* Panel Derecho */
    .login-form-container { width: 50%; display: flex; align-items: center; justify-content: center; background-color: ghostwhite; }

    @media (max-width: 768px) {
      .login-info { display: none !important; }
      .login-form-container { width: 100%; }
      body { overflow-y: auto; height: auto; }
      .login-wrapper { height: auto; min-height: 100vh; }
    }

    .form-box {
      background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(15px);
      border: 1px solid rgba(255, 255, 255, 0.2); padding: 40px 35px; border-radius: 20px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.1); color: white; width: 100%; max-width: 450px; transition: all 0.3s ease;
    }
    .form-box:hover { box-shadow: 0 15px 40px rgba(26, 35, 64, 0.15); }
    .form-control { transition: border-color 0.2s, box-shadow 0.2s; }
    .form-label { font-weight: 600; color: #1a2340; font-size: 0.85rem; }

    .btn-check:checked + .btn-outline-primary {
      background-color: #0d1b3e !important; border-color: #0d1b3e !important; color: white !important;
      transform: scale(1.02); transition: all 0.3s ease;
    }
    .btn-outline-primary {
      border: 2px solid #dde3ee !important; color: #1a2340 !important; text-align: left !important; font-weight: 600;
      padding: 8px 15px !important; font-size: 0.85rem !important; transition: all 0.3s ease; border-radius: 8px !important;
    }
    .form-control:focus, .form-select:focus { border-color: #1565c0; box-shadow: 0 0 0 0.2rem rgba(21, 101, 192, 0.15); }

    .forgot-link { color: #1565c0; font-size: 0.8rem; text-decoration: none; font-weight: 600; cursor: pointer; }
    .forgot-link:hover { text-decoration: underline; }

    .btn-login { background-color: #0d1b3e; color: white; font-weight: 700; padding: 12px; border-radius: 6px; letter-spacing: 0.05em; transition: all 0.3s ease; border: none; }
    .btn-login:hover { background-color: #1a2340; color: white; transform: translateY(-2px); }

    .password-field {
      position: relative;
    }
    .password-field .form-control {
      padding-right: 48px;
      transition: border-color 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
    }
    .password-field .form-control::-ms-reveal,
    .password-field .form-control::-ms-clear {
      display: none;
    }
    .password-field.is-peeking .form-control {
      border-color: #1565c0;
      background-color: #f8fbff;
      box-shadow: 0 0 0 0.22rem rgba(21, 101, 192, 0.18), 0 6px 16px rgba(13, 27, 62, 0.08);
    }

    .btn-toggle-password {
      position: absolute;
      right: 6px;
      top: 50%;
      transform: translateY(-50%);
      width: 32px;
      height: 32px;
      padding: 0;
      border: none;
      border-radius: 50%;
      background: transparent;
      color: #64748b;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      user-select: none;
      -webkit-user-select: none;
      touch-action: manipulation;
      transition: background-color 0.22s ease, color 0.22s ease, transform 0.18s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease;
      z-index: 4;
    }
    .btn-toggle-password:hover {
      background-color: rgba(21, 101, 192, 0.10);
      color: #1565c0;
    }
    .btn-toggle-password:focus-visible {
      outline: 2px solid #1565c0;
      outline-offset: 2px;
    }
    .btn-toggle-password.is-revealing {
      background: linear-gradient(135deg, #0d1b3e 0%, #1565c0 100%);
      color: #ffffff;
      transform: translateY(-50%) scale(0.92);
      box-shadow: 0 0 0 4px rgba(21, 101, 192, 0.20), 0 4px 12px rgba(13, 27, 62, 0.28);
    }
    .btn-toggle-password.is-revealing::after {
      content: '';
      position: absolute;
      inset: -3px;
      border-radius: 50%;
      border: 2px solid rgba(21, 101, 192, 0.45);
      animation: peekPulse 1.1s ease-out infinite;
      pointer-events: none;
    }
    @keyframes peekPulse {
      0% { transform: scale(0.95); opacity: 0.85; }
      100% { transform: scale(1.45); opacity: 0; }
    }

    .eye-svg {
      width: 18px;
      height: 18px;
      overflow: visible;
    }
    .eye-svg .eye-pupil {
      transform-origin: 12px 12px;
      transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    .btn-toggle-password.is-revealing .eye-svg .eye-pupil {
      transform: scale(1.22);
    }
    .eye-svg .eye-slash {
      stroke-dasharray: 24;
      stroke-dashoffset: 0;
      transition: stroke-dashoffset 0.24s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.2s ease;
    }
    .btn-toggle-password.is-revealing .eye-svg .eye-slash {
      stroke-dashoffset: 24;
      opacity: 0;
    }

    .peek-hint {
      position: absolute;
      right: 0;
      bottom: calc(100% + 7px);
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 10px;
      border-radius: 20px;
      background: #0d1b3e;
      color: #ffffff;
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 0.01em;
      white-space: nowrap;
      pointer-events: none;
      opacity: 0;
      transform: translateY(4px) scale(0.95);
      transition: opacity 0.2s ease, transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.2s ease;
      box-shadow: 0 6px 16px rgba(13, 27, 62, 0.22);
      z-index: 6;
    }
    .peek-hint::after {
      content: '';
      position: absolute;
      right: 13px;
      top: 100%;
      border: 4px solid transparent;
      border-top-color: #0d1b3e;
      transition: border-top-color 0.2s ease;
    }
    .btn-toggle-password:hover .peek-hint,
    .btn-toggle-password:focus-visible .peek-hint,
    .btn-toggle-password.is-revealing .peek-hint {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
    .btn-toggle-password.is-revealing .peek-hint {
      background: #1565c0;
    }
    .btn-toggle-password.is-revealing .peek-hint::after {
      border-top-color: #1565c0;
    }
    .peek-hint-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: #94a3b8;
      transition: background-color 0.2s ease, box-shadow 0.2s ease;
    }
    .btn-toggle-password.is-revealing .peek-hint-dot {
      background: #7dd3fc;
      box-shadow: 0 0 6px #7dd3fc;
    }

    @keyframes fadeInLeft { from { opacity: 0; transform: translateX(-30px); } to { opacity: 1; transform: translateX(0); } }
    @keyframes fadeInRight { from { opacity: 0; transform: translateX(30px); } to { opacity: 1; transform: translateX(0); } }
    .login-info { animation: fadeInLeft 0.8s ease-out forwards; }
    .login-form-container { animation: fadeInRight 0.8s ease-out forwards; }

    .info-content h1 {
      background: linear-gradient(to right, #ffffff, #b3e5fc);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
    }
  </style>
</head>
<body>

<div class="login-wrapper">
  <!-- Panel Izquierdo Institucional -->
  <div class="login-info">
    <div class="info-content">
      <h1>Panel de Administración</h1>
      <p class="mt-4">Acceso restringido exclusivo para personal autorizado de la Contraloría del Municipio Páez. Toda actividad en este portal es monitoreada para garantizar la transparencia y seguridad de los datos.</p>
    </div>
  </div>

  <!-- Panel Derecho Formulario -->
  <div class="login-form-container">
    <div class="form-box">

      <!-- SECCIÓN 1: FORMULARIO DE INICIO DE SESIÓN -->
      <div id="seccionLogin">
        <div class="d-flex align-items-center justify-content-center mb-4 p-3 rounded" style="background-color: #0d1b3e;">
          <img src="{{ asset('assets/img/logo.jpeg') }}" alt="Logo" style="width: 40px; height: 40px; margin-right: 12px; border-radius: 8px; object-fit: cover;">
          <h3 class="mb-0 text-white" style="font-family: 'Roboto', sans-serif; font-weight: 700; font-size: 1.25rem;">INICIAR SESIÓN</h3>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route($mod.'.login') }}" onsubmit="this.querySelector('button[type=submit]').disabled = true">
          @csrf
          <div class="row g-2">
            <div class="col-12">
              <input type="radio" class="btn-check" name="rol" id="rol0" value="admin" @checked($rol === 'admin')>
              <label class="btn btn-outline-primary w-100 py-3 rounded-3 shadow-sm" for="rol0">
                 Administrador del Sistema
              </label>
            </div>

            <div class="col-12">
              <input type="radio" class="btn-check" name="rol" id="rol1" value="web" @checked($rol === 'web')>
              <label class="btn btn-outline-primary w-100 py-3 rounded-3 shadow-sm" for="rol1">
                 Gestor de Contenido Web
              </label>
            </div>

            <div class="col-12">
              <input type="radio" class="btn-check" name="rol" id="rol2" value="oac" @checked($rol === 'oac')>
              <label class="btn btn-outline-primary w-100 py-3 rounded-3 shadow-sm" for="rol2">
                 Gestor de Módulo de Denuncias
              </label>
            </div>
          </div>

          <div class="mb-3 mt-3">
            <hr>
            <label for="email" class="form-label">Correo electrónico / Usuario</label>
            <input type="email" class="form-control" id="email" name="email" value="{{ old('email') }}" placeholder="usuario@cgr.gob.ve" required autofocus autocomplete="username">
          </div>

          <div class="mb-4">
            <label for="password" class="form-label">Contraseña</label>
            <div class="password-field" id="passwordFieldWrap">
              <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
              <button type="button" class="btn-toggle-password" id="togglePasswordBtn" aria-label="Mantener presionado para ver la contraseña" aria-pressed="false">
                <span class="peek-hint" id="peekHint">
                  <span class="peek-hint-dot"></span>
                  <span id="peekHintText">Mantén para ver</span>
                </span>
                <svg class="eye-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12z"/>
                  <circle class="eye-pupil" cx="12" cy="12" r="2.8"/>
                  <line class="eye-slash" x1="4" y1="20" x2="20" y2="4"/>
                </svg>
              </button>
            </div>
            <div class="text-end mt-2">
              <a class="forgot-link" onclick="mostrarRecuperacion()">¿Olvidó su clave?</a>
            </div>
          </div>

          <button type="submit" class="btn btn-login w-100">ACCEDER</button>
        </form>
      </div>

      <!-- SECCIÓN 2: RECUPERACIÓN DE CONTRASEÑA (oculta inicialmente) -->
      <div id="seccionRecuperar" class="d-none">
        <div class="d-flex align-items-center justify-content-center mb-4 p-3 rounded" style="background-color: #0d1b3e;">
          <img src="{{ asset('assets/img/logo.jpeg') }}" alt="Logo" style="width: 40px; height: 40px; margin-right: 12px; border-radius: 8px; object-fit: cover;">
          <h3 class="mb-0 text-white" style="font-family: 'Roboto', sans-serif; font-weight: 700; font-size: 1.1rem;">RECUPERAR CLAVE</h3>
        </div>

        {{-- ponytail: no hay envío de correos configurado; el restablecimiento lo hace el administrador desde Usuarios. --}}
        <p class="text-secondary small mb-4" style="color: #495057 !important; text-align: justify;">
          Para restablecer sus credenciales de acceso, solicítelo al administrador del sistema indicando su correo institucional registrado.
        </p>

        <div class="text-center">
          <a class="forgot-link" onclick="mostrarLogin()"><i class="fa-solid fa-arrow-left me-1"></i> Volver al inicio de sesión</a>
        </div>
      </div>

    </div>
  </div>
</div>

<div class="modal fade" id="modalErrorRol" tabindex="-1" aria-labelledby="modalErrorRolLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header bg-secondary text-white border-0">
        <h5 class="modal-title fw-bold" id="modalErrorRolLabel">
          <i class="fa-solid fa-triangle-exclamation me-2"></i>Error de acceso por rol
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body py-4 text-dark">
        <p class="mb-0" style="text-align: left;">{{ session('login_modal_error') }}</p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Entendido</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script>
  function mostrarRecuperacion() {
    document.getElementById('seccionLogin').classList.add('d-none');
    document.getElementById('seccionRecuperar').classList.remove('d-none');
  }
  function mostrarLogin() {
    document.getElementById('seccionRecuperar').classList.add('d-none');
    document.getElementById('seccionLogin').classList.remove('d-none');
  }
  (function () {
    const passWrap = document.getElementById('passwordFieldWrap');
    const passInput = document.getElementById('password');
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const hintText = document.getElementById('peekHintText');
    if (!passWrap || !passInput || !toggleBtn || !hintText) return;

    const mostrar = () => {
      passInput.type = 'text';
      passWrap.classList.add('is-peeking');
      toggleBtn.classList.add('is-revealing');
      toggleBtn.setAttribute('aria-pressed', 'true');
      hintText.textContent = 'Mostrando';
    };
    const ocultar = () => {
      passInput.type = 'password';
      passWrap.classList.remove('is-peeking');
      toggleBtn.classList.remove('is-revealing');
      toggleBtn.setAttribute('aria-pressed', 'false');
      hintText.textContent = 'Mantén para ver';
    };

    toggleBtn.addEventListener('pointerdown', (e) => {
      if (e.button !== undefined && e.button !== 0) return;
      e.preventDefault();
      mostrar();
    });
    ['pointerup', 'pointerleave', 'pointercancel', 'blur'].forEach(ev => {
      toggleBtn.addEventListener(ev, ocultar);
    });
    window.addEventListener('blur', ocultar);

    toggleBtn.addEventListener('keydown', (e) => {
      if (e.key === ' ' || e.key === 'Enter') {
        e.preventDefault();
        mostrar();
      }
    });
    toggleBtn.addEventListener('keyup', (e) => {
      if (e.key === ' ' || e.key === 'Enter') ocultar();
    });
    toggleBtn.addEventListener('contextmenu', (e) => e.preventDefault());
    passInput.form?.addEventListener('submit', ocultar);
  })();
  @if (session('login_modal_error'))
    document.addEventListener('DOMContentLoaded', function () {
      var modalEl = document.getElementById('modalErrorRol');
      if (modalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalEl).show();
      }
    });
  @endif
</script>
</body>
</html>
