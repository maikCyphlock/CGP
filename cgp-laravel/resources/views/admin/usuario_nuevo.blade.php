@extends('layouts.web')

@section('titulo', 'Nuevo usuario')

@section('contenido')
<div class="mb-3 anim-enter">
  <a href="{{ route('admin.usuarios.index') }}" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-arrow-left me-1"></i> Volver a usuarios</a>
</div>

<div class="card border-0 shadow-sm anim-enter anim-delay-1" style="max-width: 760px;">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><i class="fa-solid fa-user-plus me-2 text-primary"></i>Datos del nuevo funcionario</span>
    <span class="badge bg-light">Paso 1 de 2</span>
  </div>
  <div class="card-body p-4">
    <form method="POST" id="u-form" action="{{ route('admin.usuarios.store') }}" class="row g-3">
      @csrf
      <div class="col-md-6"><label class="form-label fw-semibold small">Nombres</label><input name="first_name" class="form-control" value="{{ old('first_name') }}" maxlength="80" required></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Apellidos</label><input name="last_name" class="form-control" value="{{ old('last_name') }}" maxlength="80" required></div>
      <div class="col-md-4">
        <label class="form-label fw-semibold small">Tipo de cédula</label>
        <select name="id_doc_type_id" class="form-select" required>
          @foreach ($tiposDoc as $t) <option value="{{ $t->id }}" @selected(old('id_doc_type_id') == $t->id)>{{ $t->code }}</option> @endforeach
        </select>
      </div>
      <div class="col-md-8"><label class="form-label fw-semibold small">Cédula</label><input name="id_doc_number" class="form-control" value="{{ old('id_doc_number') }}" maxlength="12" inputmode="numeric" required></div>
      <div class="col-md-6"><label class="form-label fw-semibold small">Correo</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" maxlength="150" required></div>
      <div class="col-md-6">
        <label class="form-label fw-semibold small">Cargo</label>
        <select name="job_position_id" class="form-select" required>
          @foreach ($cargos as $c) <option value="{{ $c->id }}" @selected(old('job_position_id') == $c->id)>{{ $c->title }}</option> @endforeach
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold small">Contraseña <span class="text-muted">(mínimo 8)</span></label>
        <div class="input-group has-validation">
          <input type="password" name="password" id="pw" class="form-control" minlength="8" autocomplete="new-password" required>
          <button type="button" class="btn btn-outline-secondary" data-toggle-pw="pw" aria-label="Mostrar u ocultar contraseña"><i class="fa-regular fa-eye"></i></button>
          <div class="invalid-feedback" id="pw-error"></div>
        </div>
        <div class="kpi-bar mt-2 mb-1"><div id="pw-strength" style="width:0%"></div></div>
        <div class="small text-muted" id="pw-strength-txt"></div>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold small">Repetir contraseña</label>
        <div class="input-group has-validation">
          <input type="password" name="password_confirmation" id="pw2" class="form-control" minlength="8" autocomplete="new-password" required>
          <button type="button" class="btn btn-outline-secondary" data-toggle-pw="pw2" aria-label="Mostrar u ocultar contraseña"><i class="fa-regular fa-eye"></i></button>
          <div class="invalid-feedback" id="pw2-error"></div>
        </div>
      </div>
      <div class="col-12 d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-cgp fw-bold">Crear usuario</button>
        <a href="{{ route('admin.usuarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
      </div>
      <div class="form-text">El usuario se crea sin permisos. En el siguiente paso elegirá a qué módulos accede.</div>
    </form>
  </div>
</div>
@endsection

@push('scripts')
<script>
// Contraseñas: mismas reglas que el servidor (mínimo 8 y que coincidan), avisadas mientras se escribe.
(() => {
  const pw = document.getElementById('pw'), pw2 = document.getElementById('pw2');
  const bar = document.getElementById('pw-strength'), txt = document.getElementById('pw-strength-txt');

  document.querySelectorAll('[data-toggle-pw]').forEach(btn => {
    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.togglePw);
      if (!target) return;
      const show = target.type === 'password';
      target.type = show ? 'text' : 'password';
      btn.querySelector('i').className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });
  });

  const marcar = (el, msg) => {
    el.classList.toggle('is-invalid', !!msg);
    el.classList.toggle('is-valid', !msg && el.value !== '');
    document.getElementById(el.id + '-error').textContent = msg;
  };
  const validar = () => {
    marcar(pw, pw.value && pw.value.length < 8 ? `La contraseña debe tener al menos 8 caracteres (lleva ${pw.value.length}).` : '');
    marcar(pw2, pw2.value && pw2.value !== pw.value ? 'Las contraseñas no coinciden.' : '');

    if (!pw.value) { bar.style.width = '0%'; txt.textContent = ''; return; }
    let score = 0;
    if (pw.value.length >= 8) score++;
    if (pw.value.length >= 12) score++;
    if (/[A-Z]/.test(pw.value) && /[a-z]/.test(pw.value)) score++;
    if (/\d/.test(pw.value) || /[^A-Za-z0-9]/.test(pw.value)) score++;
    const levels = [
      ['25%', 'var(--danger)', 'Seguridad baja'],
      ['50%', 'var(--accent-color)', 'Seguridad media'],
      ['75%', 'var(--futur-accent-blue)', 'Seguridad buena'],
      ['100%', 'var(--success)', 'Seguridad alta'],
    ];
    const [w, color, label] = levels[Math.max(0, Math.min(3, score - 1))];
    bar.style.width = w;
    bar.style.background = color;
    txt.textContent = label;
  };
  pw.addEventListener('input', validar);
  pw2.addEventListener('input', validar);
  document.getElementById('u-form').addEventListener('submit', e => {
    if (!pw.value) marcar(pw, 'Escribe una contraseña.');
    if (!pw2.value) marcar(pw2, 'Repite la contraseña.');
    if (pw.classList.contains('is-invalid') || pw2.classList.contains('is-invalid')) { e.preventDefault(); (pw.classList.contains('is-invalid') ? pw : pw2).focus(); }
  });
})();
</script>
@endpush
