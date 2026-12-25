@extends('layouts.app')

@section('title', 'Administración Activa (A.A) – Contraloría del Municipio Páez')

@push('fonts')
  <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700;900&family=Montserrat:wght@400;500;600;700;800&family=Source+Sans+3:wght@400;500;600;700&display=swap" rel="stylesheet">
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('assets/css/contraloriaescolar.css') }}">
  <style>
    :root {
      --clr-primary:   #1a3a6b;
      --clr-secondary: #0f2340;
      --clr-accent:    #2563eb;
      --clr-bg-light:  #f4f7f9;
    }

    /* =========================================
       HEADER EXACTO A LOS OTROS APARTADOS
       ========================================= */

    #header {
      position: relative !important;
      top: auto !important;
      left: auto !important;
      width: 100% !important;
      z-index: 1000 !important;
      visibility: visible !important;
      opacity: 1 !important;
      box-sizing: border-box;
      background: #0b253e !important;
      padding: 15px 30px;
      color: white;
    }

    #header .header-container {
      position: relative !important;
      display: flex !important;
      flex-direction: row !important;
      align-items: center !important;
      justify-content: space-between !important;
      width: 100% !important;
      max-width: 100% !important;
      visibility: visible !important;
      opacity: 1 !important;
      background: transparent !important;
    }

    #header .logo-link {
      position: static !important;
      flex: 0 1 auto !important;
      margin: 0 !important;
      display: flex;
      align-items: center;
      gap: 15px;
      text-decoration: none;
      color: white;
      visibility: visible !important;
      opacity: 1 !important;
    }

    #header .logo-texts,
    #header .logo-texts .l1 {
      visibility: visible !important;
      opacity: 1 !important;
    }

    #header .logo-texts .l1 {
      text-transform: uppercase;
      font-weight: bold;
      font-size: 0.95rem;
      line-height: 1.2;
    }

    #header #navbar {
      position: static !important;
      top: auto !important;
      right: auto !important;
      bottom: auto !important;
      left: auto !important;
      float: none !important;
      transform: none !important;
      display: flex !important;
      align-items: center !important;
      justify-content: flex-end !important;
      width: auto !important;
      height: auto !important;
      margin: 0 0 0 auto !important;
      padding: 0 !important;
      flex: 0 0 auto !important;
      z-index: 10 !important;
      visibility: visible !important;
      opacity: 1 !important;
    }

    .btn-inicio {
      display: inline-flex !important;
      align-items: center;
      justify-content: center;
      padding: 8px 16px;
      border: 1px solid rgba(255, 255, 255, 0.35);
      border-radius: 20px;
      background: transparent !important;
      color: #fff !important;
      text-decoration: none !important;
      font-size: 0.9rem;
      font-weight: 600 !important;
      line-height: 1;
      transition: background-color 0.2s ease, border-color 0.2s ease;
      white-space: nowrap;
      visibility: visible !important;
      opacity: 1 !important;
      position: static !important;
      float: none !important;
      margin: 0 !important;
      transform: none !important;
      width: auto !important;
      height: auto !important;
      min-width: 52px !important;
      box-sizing: border-box !important;
    }

    .btn-inicio:hover,
    .btn-inicio:focus-visible {
      background: rgba(255, 255, 255, 0.10) !important;
      border-color: rgba(255, 255, 255, 0.55) !important;
      outline: none;
    }

    @media (max-width: 768px) {
      #header {
        padding: 10px 14px !important;
      }

      #header .header-container {
        min-height: 42px !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: center !important;
        gap: 10px;
      }

      #header .logo-link {
        flex: 1 1 auto !important;
        width: auto !important;
        min-width: 0 !important;
        max-width: calc(100% - 75px) !important;
        gap: 9px !important;
      }

      #header .logo-link > div:first-child,
      #header .logo-link img {
        width: 42px !important;
        height: 42px !important;
      }

      #header .logo-texts .l1 {
        font-size: 0.72rem !important;
        line-height: 1.15 !important;
      }

      #header #navbar {
        position: static !important;
        display: flex !important;
        flex: 0 0 auto !important;
        width: auto !important;
        margin-left: auto !important;
        align-self: center !important;
      }

      #header #navbar .btn-inicio {
        position: static !important;
        display: inline-flex !important;
        width: auto !important;
        min-width: 52px !important;
        padding: 7px 13px;
        font-size: 0.8rem;
        margin: 0 !important;
      }
    }

    @media (max-width: 420px) {
      #header .logo-texts .l1 {
        font-size: 0.62rem !important;
      }

      .btn-inicio {
        padding: 6px 11px;
        font-size: 0.74rem;
      }
    }

    /* =========================================
       ESTILOS DEL RESTO DE LA PÁGINA
       ========================================= */

    .comm-hero {
      background: linear-gradient(135deg, rgba(15,35,64,.94), rgba(26,58,107,.92)), url('{{ asset('assets/img/portadahero.jpg') }}') center/cover no-repeat;
      padding: 80px 20px 38px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: white;
      text-align: center;
      position: relative;
      overflow: hidden;
      width: 100%;
    }

    .comm-hero::after {
      content: '';
      position: absolute;
      bottom: 0; left: 0; width: 100%; height: 4px;
      background: linear-gradient(90deg, var(--clr-primary), var(--clr-accent), #1d4ed8);
    }

    .hero-content {
      max-width: 900px;
      margin: 0 auto;
      width: 100%;
      position: relative;
      z-index: 2;
    }

    .hero-title {
      font-family: 'Merriweather', serif;
      font-weight: 900;
      font-size: clamp(1.3rem, 3.2vw, 2.1rem);
      margin: 0 0 12px;
      line-height: 1.18;
      text-align: center !important;
      word-break: normal;
      overflow-wrap: break-word;
    }

    .comm-hero .hero-desc,
    .hero-desc {
      max-width: 900px;
      width: 100%;
      margin: 0 auto;
      font-size: clamp(0.85rem, 3vw, 1.05rem);
      color: rgba(255,255,255,0.9);
      opacity: 0.95;
      line-height: 1.55;
      animation: fadeInUp 1s cubic-bezier(0.16, 1, 0.3, 1) forwards;
      text-align: justify !important;
      text-justify: inter-word;
    }

    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }

    .main-container {
      max-width: 1000px;
      width: min(100%, 1000px);
      margin: 25px auto;
      padding: 0 15px;
      flex: 1;
      box-sizing: border-box;
    }

    .features-grid {
      display: grid;
      grid-template-columns: 1fr;
      gap: 15px;
      margin-bottom: 35px;
      width: 100%;
    }

    @media (min-width: 640px) {
      .features-grid {
        grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
        gap: 20px;
      }
    }

    .feature-card {
      background: #fff;
      padding: 22px 18px 22px 22px;
      border-radius: 14px;
      box-shadow: 0 6px 20px rgba(15, 35, 64, 0.04);
      border: 1px solid rgba(26, 58, 107, 0.08);
      position: relative;
      overflow: hidden;
      width: 100%;
      transform: translateY(20px);
      opacity: 0;
      transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
      cursor: pointer;
    }

    .feature-card.visible {
      transform: translateY(0);
      opacity: 1;
    }

    .feature-card::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 4px;
      height: 100%;
      background: var(--clr-primary);
      transition: width 0.3s cubic-bezier(0.16, 1, 0.3, 1), background 0.3s ease;
    }

    .feature-card:hover {
      transform: translateY(-6px) scale(1.01);
      box-shadow: 0 14px 30px rgba(26, 58, 107, 0.12);
      border-color: rgba(37, 99, 235, 0.3);
    }

    .feature-card:hover::before {
      width: 8px;
      background: var(--clr-accent);
    }

    .feature-card h4 {
      font-weight: 700;
      font-size: 1rem;
      color: var(--clr-secondary);
      margin: 0 0 8px 0;
      text-align: left !important;
      transition: color 0.3s ease;
    }

    .feature-card:hover h4 {
      color: var(--clr-accent);
    }

    .feature-card p {
      margin: 0;
      font-size: 0.85rem;
      color: #555;
      line-height: 1.5 !important;
      text-align: justify !important;
      text-justify: inter-word;
      font-weight: 500;
    }

    .faq-section-title {
      text-align: center;
      margin-bottom: 25px;
      width: 100%;
    }

    .faq-section-title h2 {
      font-weight: 700;
      color: var(--clr-primary);
      font-size: clamp(1.2rem, 4vw, 1.7rem);
      margin-bottom: 8px;
      text-align: center !important;
    }

    .faq-section-title p {
      color: #64748b;
      font-size: 0.9rem;
      text-align: center !important;
      font-weight: 500;
    }

    .search-wrap {
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .search-field {
      position: relative;
      display: flex;
      align-items: center;
    }

    .search-field .search-icon {
      position: absolute;
      left: 10px;
      color: #64748b;
      pointer-events: none;
    }

    .search-field input {
      padding: 6px 12px 6px 32px !important;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      outline: none;
      font-size: 0.9rem;
      width: 100%;
    }

    .search-field input:focus {
      border-color: var(--clr-accent);
      box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
    }

    .search-box-container {
      background: #fff;
      border-radius: 50rem;
      box-shadow: 0 6px 20px rgba(15, 35, 64, 0.06);
      display: flex;
      align-items: center;
      padding: 6px 15px;
      margin-bottom: 25px;
      border: 1px solid rgba(26, 58, 107, 0.12);
      width: 100%;
      transition: all 0.3s ease;
    }

    .search-box-container:focus-within {
      box-shadow: 0 8px 24px rgba(37, 99, 235, 0.15);
      border-color: var(--clr-accent);
      transform: translateY(-2px);
    }

    .search-input {
      border: none;
      background: transparent;
      outline: none;
      width: 100%;
      padding: 6px 10px;
      font-size: 0.9rem;
      color: var(--clr-secondary);
      text-align: left;
    }

    .faq-accordion {
      display: flex;
      flex-direction: column;
      gap: 14px;
      width: 100%;
      margin-bottom: 40px;
    }

    .faq-item {
      background: #fff;
      border-radius: 14px;
      border: 1px solid rgba(26, 58, 107, 0.08);
      box-shadow: 0 3px 12px rgba(0,0,0,0.02);
      overflow: hidden;
      width: 100%;
      transform: translateY(15px);
      opacity: 0;
      animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
      transition: transform 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
    }

    .faq-item:nth-child(1) { animation-delay: 0.05s; }
    .faq-item:nth-child(2) { animation-delay: 0.1s; }
    .faq-item:nth-child(3) { animation-delay: 0.15s; }
    .faq-item:nth-child(4) { animation-delay: 0.2s; }
    .faq-item:nth-child(5) { animation-delay: 0.25s; }

    .faq-item:hover {
      border-color: rgba(37, 99, 235, 0.25);
      box-shadow: 0 8px 24px rgba(15, 35, 64, 0.07);
    }

    .faq-question {
      width: 100%;
      background: none;
      border: none;
      padding: 16px 18px;
      text-align: justify;
      font-size: clamp(0.85rem, 2.5vw, 0.95rem);
      font-weight: 700;
      color: var(--clr-secondary);
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      transition: background 0.3s ease, color 0.3s ease;
    }

    .faq-item.active .faq-question {
      background: linear-gradient(90deg, rgba(26, 58, 107, 0.04), rgba(37, 99, 235, 0.02));
      color: var(--clr-primary);
    }

    .faq-question svg {
      transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.3s ease;
      flex-shrink: 0;
      color: var(--clr-primary);
      width: 20px;
      height: 20px;
    }

    .faq-item.active .faq-question svg {
      transform: rotate(180deg) scale(1.1);
      color: var(--clr-accent);
    }

    .faq-answer-wrapper {
      max-height: 0;
      overflow: hidden;
      transition: max-height 0.4s cubic-bezier(0.16, 1, 0.3, 1), padding 0.3s ease;
      background: #fafbfc;
      will-change: max-height;
    }

    .faq-item.active .faq-answer-wrapper {
      max-height: 1100px;
      border-top: 1px solid rgba(26, 58, 107, 0.06);
    }

    .faq-answer {
      padding: 18px;
      font-size: 0.9rem;
      line-height: 1.6;
      font-weight: 500;
      color: #4a5568;
      text-align: justify !important;
      text-justify: inter-word;
      opacity: 0;
      transform: translateY(-8px);
      transition: opacity 0.3s ease 0.1s, transform 0.3s ease 0.1s;
    }

    .faq-item.active .faq-answer {
      opacity: 1;
      transform: translateY(0);
    }

    .faq-answer ul {
      margin: 10px 0 0 0;
      padding-left: 18px;
      text-align: justify;
    }

    .faq-answer li {
      margin-bottom: 6px;
      text-align: justify !important;
      text-justify: inter-word;
    }

    .no-results {
      text-align: center;
      padding: 25px 15px;
      color: #64748b;
      font-style: italic;
      background: #fff;
      border-radius: 12px;
      border: 1px dashed rgba(26, 58, 107, 0.2);
      display: none;
      font-size: 0.9rem;
      animation: fadeInUp 0.3s ease;
    }

    /* Este apartado no usa el menú hamburguesa */
    #menu-toggle { display: none !important; }

    @media (max-width: 768px) {
      .comm-hero {
        padding: 52px 18px 30px !important;
        min-height: 300px;
        align-items: center !important;
      }

      .comm-hero .hero-content {
        width: 100% !important;
      }

      .comm-hero .hero-title {
        font-size: clamp(1.55rem, 8vw, 2.15rem) !important;
        line-height: 1.12 !important;
        text-align: center !important;
      }

      .comm-hero .hero-desc {
        font-size: 0.88rem !important;
        line-height: 1.5 !important;
        text-align: justify !important;
      }

      .main-container {
        margin: 20px auto !important;
        padding: 0 14px !important;
      }

      .features-grid {
        grid-template-columns: 1fr !important;
        gap: 14px !important;
      }

      .feature-card {
        padding: 19px 16px 19px 20px !important;
      }

      .feature-card h4 {
        text-align: left !important;
      }

      .feature-card p {
        font-size: 0.83rem !important;
        line-height: 1.48 !important;
        text-align: justify !important;
      }

      .faq-section-title {
        margin-top: 30px !important;
        margin-bottom: 20px !important;
      }

      .faq-section-title h2 {
        font-size: 1.25rem !important;
      }

      .faq-section-title p {
        font-size: 0.82rem !important;
        line-height: 1.45 !important;
        text-align: center !important;
      }

      .faq-question {
        text-align: justify !important;
      }
    }

    @media (max-width: 420px) {
      .comm-hero {
        padding: 44px 15px 27px !important;
        min-height: 275px;
      }

      .comm-hero .hero-title {
        font-size: 1.55rem !important;
      }

      .comm-hero .hero-desc {
        font-size: 0.82rem !important;
      }
    }

    /* Períodos de informes en una sola línea */
    .period-tabs {
      display: grid !important;
      grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
      align-items: center !important;
      justify-items: stretch !important;
      gap: 6px !important;
      width: 100% !important;
      box-sizing: border-box !important;
    }

    .tab-btn {
      width: 100% !important;
      min-width: 0 !important;
      margin: 0 !important;
      padding: 9px 6px !important;
      box-sizing: border-box !important;
      white-space: nowrap !important;
      text-align: center !important;
    }

    @media (max-width: 768px) {
      .period-tabs-section {
        width: 100% !important;
        box-sizing: border-box !important;
      }

      .period-tabs {
        grid-template-columns: repeat(5, minmax(0, 1fr)) !important;
        gap: 4px !important;
      }

      .tab-btn {
        min-height: 34px !important;
        padding: 8px 2px !important;
        font-size: 0.68rem !important;
        line-height: 1 !important;
      }
    }

    @media (max-width: 420px) {
      .period-tabs {
        gap: 3px !important;
      }

      .tab-btn {
        min-height: 32px !important;
        padding: 7px 1px !important;
        font-size: 0.62rem !important;
      }
    }
  </style>
@endpush

@section('navigation')
  <a href="{{ url('/') }}" class="btn-inicio" aria-label="Ir al inicio">Inicio</a>
@endsection

@section('content')
<section class="comm-hero">
  <div class="hero-content">
    <h1 class="hero-title">Administración Activa (A.A)</h1>
    <p class="hero-desc">Actividades formativas, orientación técnica y acompañamiento preventivo dirigido a los altos funcionarios, departamentos de Recursos Humanos y servidores públicos de los órganos y entes de la Administración Activa en el Municipio Páez, fortaleciendo el cumplimiento de la Declaración Jurada de Patrimonio, el registro en el Sistema SISROE y la transparencia en la gestión pública.</p>
  </div>
</section>

<main class="main-container">

  <div class="features-grid">
    <div class="feature-card">
      <h4>Actualización de DJP y Sistema SISROE</h4>
      <p>Jornadas de revisión en el Sistema de Registro de Órganos y Entes del Sector Público (SISROE) y orientación a los altos funcionarios para la correcta actualización de la Declaración Jurada de Patrimonio (DJP).</p>
    </div>
    <div class="feature-card">
      <h4>Articulación con Recursos Humanos</h4>
      <p>Trabajo coordinado directamente en las oficinas de RRHH de alcaldías, empresas del Estado, universidades, cuerpos de seguridad, tribunales y demás organismos públicos del municipio.</p>
    </div>
    <div class="feature-card">
      <h4>Formación en Control Interno</h4>
      <p>Actividades formativas impartidas por la Dirección General de Atención al Ciudadano y Control Social para promover la ética pública, la legalidad administrativa y la rendición de cuentas.</p>
    </div>
  </div>

  <div class="faq-section-title" style="margin-top: 40px;">
    <h2>Informes de Administración Activa (A.A)</h2>
    <p>Consulte los reportes de jornadas formativas, actualización de declaraciones juradas y asesorías a entes públicos</p>
  </div>

  <section class="period-tabs-section" style="margin-bottom: 20px;">
    <div class="container">
      <div class="period-tabs" role="tablist" aria-label="Período de informes">
        <button class="tab-btn active" role="tab" aria-selected="true"  data-period="todos">Todo</button>
        <button class="tab-btn"        role="tab" aria-selected="false" data-period="mensual">Mensual</button>
        <button class="tab-btn"        role="tab" aria-selected="false" data-period="trimestral">Trimestral</button>
        <button class="tab-btn"        role="tab" aria-selected="false" data-period="semestral">Semestral</button>
        <button class="tab-btn"        role="tab" aria-selected="false" data-period="anual">Anual</button>
      </div>
    </div>
  </section>

  <section class="controls-section">
    <div class="container controls-bar">
      <div class="show-entries">
        <label for="entriesCount">Mostrar</label>
        <select id="entriesCount" class="select-sm">
          <option value="2">2</option>
          <option value="5">5</option>
          <option value="10" selected>10</option>
          <option value="25">25</option>
        </select>
        <span>entradas</span>
      </div>
      <div class="search-wrap">
        <label for="tableSearchInput">Buscar informe:</label>
        <div class="search-field">
          <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
          <input type="search" id="tableSearchInput" placeholder="Año, mes, palabra clave…" autocomplete="off">
        </div>
      </div>
    </div>
  </section>

  <section class="reports-section" style="margin-bottom: 40px;">
    <div class="container">
      <div class="table-wrapper">
        <table class="reports-table" id="reportsTable">
          <thead>
            <tr>
              <th class="col-year sortable" data-col="year">
                Año
                <span class="sort-icon">
                  <svg width="10" height="10" viewBox="0 0 10 14"><path d="M5 0L9.33 5H.67L5 0Z" fill="currentColor"/><path d="M5 14L.67 9h8.66L5 14Z" fill="currentColor" opacity=".4"/></svg>
                </span>
              </th>
              <th class="col-month sortable" data-col="month">
                Período
                <span class="sort-icon">
                  <svg width="10" height="10" viewBox="0 0 10 14"><path d="M5 0L9.33 5H.67L5 0Z" fill="currentColor"/><path d="M5 14L.67 9h8.66L5 14Z" fill="currentColor" opacity=".4"/></svg>
                </span>
              </th>
              <th class="col-actions">
                Acciones
                <span class="sort-icon ghost">
                  <svg width="10" height="10" viewBox="0 0 10 14"><path d="M5 0L9.33 5H.67L5 0Z" fill="currentColor" opacity=".3"/><path d="M5 14L.67 9h8.66L5 14Z" fill="currentColor" opacity=".2"/></svg>
                </span>
              </th>
            </tr>
          </thead>
          <tbody id="reportsBody">
            <!-- Filas inyectadas dinámicamente por JavaScript -->
          </tbody>
        </table>
      </div>

      <div class="pagination-bar" id="paginationBar">
        <span class="pagination-info" id="paginationInfo"></span>
        <div class="pagination-controls" id="paginationControls"></div>
      </div>
    </div>
  </section>

  <div class="faq-section-title">
    <h2>Directrices y Preguntas Frecuentes</h2>
    <p>Utilice el buscador en tiempo real para consultar información sobre Administración Activa (A.A)</p>
  </div>

  <div class="search-box-container">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1a3a6b" stroke-width="2.5" style="margin-left: 3px; flex-shrink: 0;"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" id="faqSearchInput" class="search-input" placeholder="Buscar en preguntas frecuentes..." autocomplete="off">
  </div>

  <div class="faq-accordion" id="faqAccordion">

    <div class="faq-item" data-keywords="que es administracion activa aa contraloria municipio paez funciones control social">
      <button class="faq-question">
        ¿Qué comprende la Administración Activa (A.A) en la Contraloría del Municipio Páez?
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
      </button>
      <div class="faq-answer-wrapper">
        <div class="faq-answer">
          Es la línea de acción ejecutada a través de la Dirección General de Atención al Ciudadano y Control Social orientada a brindar actividades formativas, acompañamiento técnico y seguimiento preventivo a los órganos, entes, empresas públicas y altos funcionarios que conforman la Administración Activa en jurisdicción del Municipio Páez, fortaleciendo la cultura del control interno y el cumplimiento de sus deberes legales.
        </div>
      </div>
    </div>

    <div class="faq-item" data-keywords="declaracion jurada patrimonio djp sisroe actualizacion altos funcionarios revision">
      <button class="faq-question">
        ¿En qué consisten las Jornadas de Actualización de Declaraciones Juradas de Patrimonio en el Sistema SISROE?
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
      </button>
      <div class="faq-answer-wrapper">
        <div class="faq-answer">
          Consisten en jornadas de revisión y asistencia técnica directa en el <strong>Sistema SISROE</strong> dirigidas a los altos funcionarios y al personal responsable de los departamentos de Recursos Humanos de cada institución. Durante estas visitas se verifica el estatus del registro, se orienta sobre los lapsos legales vigentes y se facilita la realización oportuna de la actualización anual de la Declaración Jurada de Patrimonio (DJP).
        </div>
      </div>
    </div>

    <div class="faq-item" data-keywords="rrhh recursos humanos oficinas coordinacion departamentos funcionarios">
      <button class="faq-question">
        ¿Cómo se coordinan las jornadas con los Departamentos de Recursos Humanos (RRHH)?
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
      </button>
      <div class="faq-answer-wrapper">
        <div class="faq-answer">
          El equipo de la Dirección General de Atención al Ciudadano y Control Social establece enlace directo con los jefes y analistas de Recursos Humanos de cada organismo o ente, programando fechas de atención en las propias oficinas de RRHH de la institución para revisar listados de altos funcionarios, verificar novedades en el sistema SISROE y levantar actas de participación y cumplimiento.
        </div>
      </div>
    </div>

    <div class="faq-item" data-keywords="solicitar jornada taller capacitacion asesoramiento ente publico oficina">
      <button class="faq-question">
        ¿Cómo puede un ente u órgano público solicitar una jornada formativa o asesoría técnica?
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
      </button>
      <div class="faq-answer-wrapper">
        <div class="faq-answer">
          Los representantes de los departamentos de Recursos Humanos o máximas autoridades de los órganos y entes de la Administración Activa pueden consignar una solicitud formal ante la Dirección General de Atención al Ciudadano y Control Social de la Contraloría del Municipio Páez (Edificio Doña Cecilia, Casco Central de Acarigua) o comunicarse a través del correo institucional para agendar la visita técnica o actividad formativa.
        </div>
      </div>
    </div>

  </div>

  <div id="noResults" class="no-results">
    No se encontraron registros que coincidan con su búsqueda en preguntas frecuentes.
  </div>

</main>

<div class="modal-overlay" id="modalOverlay" role="dialog" aria-modal="true" aria-label="Vista previa del informe">
  <button class="modal-close" id="modalClose" aria-label="Cerrar">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M18 6L6 18M6 6l12 12"/></svg>
  </button>
  <button class="modal-nav modal-prev" id="modalPrev" aria-label="Anterior">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M15 18l-6-6 6-6"/></svg>
  </button>
  <div class="modal-frame">
    <img id="modalImg" src="" alt="Vista previa del informe" loading="lazy">
    <div class="modal-caption" id="modalCaption"></div>
  </div>
  <button class="modal-nav modal-next" id="modalNext" aria-label="Siguiente">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 18l6-6-6-6"/></svg>
  </button>
</div>

@endsection

@push('scripts')
<script>
  /* LÓGICA DE TARJETAS Y FAQ */
  document.addEventListener('DOMContentLoaded', () => {
    const featureCards = document.querySelectorAll('.feature-card');
    featureCards.forEach((card, index) => {
      setTimeout(() => {
        card.classList.add('visible');
      }, 100 + (index * 120));
    });

    const faqItems = document.querySelectorAll('.faq-item');
    faqItems.forEach(item => {
      const questionBtn = item.querySelector('.faq-question');
      questionBtn.addEventListener('click', () => {
        const isActive = item.classList.contains('active');
        faqItems.forEach(otherItem => {
          otherItem.classList.remove('active');
        });
        if (!isActive) {
          item.classList.add('active');
        }
      });
    });

    const faqSearchInput = document.getElementById('faqSearchInput');
    const noResultsDiv = document.getElementById('noResults');
    if (faqSearchInput) {
      faqSearchInput.addEventListener('input', (e) => {
        const term = e.target.value.toLowerCase().trim();
        let visibleCount = 0;
        faqItems.forEach(item => {
          const keywords = item.getAttribute('data-keywords') || '';
          const title = item.querySelector('.faq-question').textContent.toLowerCase();
          const answer = item.querySelector('.faq-answer').textContent.toLowerCase();

          if (keywords.includes(term) || title.includes(term) || answer.includes(term)) {
            item.style.display = 'block';
            visibleCount++;
          } else {
            item.style.display = 'none';
            item.classList.remove('active');
          }
        });
        if (visibleCount === 0) {
          noResultsDiv.style.display = 'block';
        } else {
          noResultsDiv.style.display = 'none';
        }
      });
    }
  });

  /* LÓGICA DE TABLAS, PESTAÑAS Y MODAL */
  const DATA = @json($informes);
  const PERIOD_LABELS = { mensual: "Mensual", trimestral: "Trimestral", semestral: "Semestral", anual: "Anual" };

  let currentPeriod  = "todos";
  let currentPage    = 1;
  let entriesPerPage = 10;
  let tableSearchTerm = "";
  let filteredRows   = [];
  let modalIndex     = 0;

  const tbody        = document.getElementById("reportsBody");
  const pageInfo     = document.getElementById("paginationInfo");
  const pageCtrl     = document.getElementById("paginationControls");
  const tableSearchInput = document.getElementById("tableSearchInput");
  const entriesSelect= document.getElementById("entriesCount");
  const modalOverlay = document.getElementById("modalOverlay");
  const modalImg     = document.getElementById("modalImg");
  const modalCaption = document.getElementById("modalCaption");

  function renderTable() {
    const all = currentPeriod === "todos"
      ? Object.entries(DATA).flatMap(([p, rows]) => (rows || []).map(r => ({ ...r, _period: PERIOD_LABELS[p] || p })))
          .sort((a, b) => b.year - a.year)
      : (DATA[currentPeriod] || []);
    filteredRows = all.filter(r => {
      if (!tableSearchTerm) return true;
      const q = tableSearchTerm.toLowerCase();
      return String(r.year).includes(q) || r.month.toLowerCase().includes(q) || (r._period && r._period.toLowerCase().includes(q));
    });

    const total = filteredRows.length;
    const pages = Math.ceil(total / entriesPerPage) || 1;
    if (currentPage > pages) currentPage = pages;

    const start = (currentPage - 1) * entriesPerPage;
    const slice = filteredRows.slice(start, start + entriesPerPage);

    tbody.innerHTML = slice.map((r, i) => `
      <tr class="report-row" style="animation-delay:${i * 45}ms">
        <td class="col-year">${r.year}</td>
        <td class="col-month">${r.month}${r._period ? ` <span style="opacity:.65; font-size:.82em;">(${r._period})</span>` : ""}</td>
        <td class="col-actions">
          <button class="btn-action btn-pdf" onclick="downloadPDF(${start + i})" title="Descargar PDF">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          </button>
          ${r.img ? `<button class="btn-action btn-preview" onclick="openModal(${start + i})" title="Ver imagen">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
          </button>` : ""}
        </td>
      </tr>
    `).join("") || `<tr><td colspan="3" class="empty-state">No se encontraron informes para los criterios indicados.</td></tr>`;

    const from = total ? start + 1 : 0;
    const to   = Math.min(start + entriesPerPage, total);
    pageInfo.textContent = `Mostrando el contenido del ${from} al ${to}, da un total de ${total} contenido${total !== 1 ? "s" : ""}`;

    renderPagination(pages);
  }

  function renderPagination(pages) {
    const btns = [];
    btns.push(`<button class="page-btn nav-btn" ${currentPage === 1 ? "disabled" : ""} onclick="goPage(${currentPage - 1})">Anterior</button>`);
    for (let p = 1; p <= pages; p++) {
      btns.push(`<button class="page-btn ${p === currentPage ? "active" : ""}" onclick="goPage(${p})">${p}</button>`);
    }
    btns.push(`<button class="page-btn nav-btn" ${currentPage === pages ? "disabled" : ""} onclick="goPage(${currentPage + 1})">Siguiente</button>`);
    pageCtrl.innerHTML = btns.join("");
  }

  function goPage(p) { currentPage = p; renderTable(); }

  document.querySelectorAll(".tab-btn").forEach(btn => {
    btn.addEventListener("click", () => {
      document.querySelectorAll(".tab-btn").forEach(b => { b.classList.remove("active"); b.setAttribute("aria-selected","false"); });
      btn.classList.add("active");
      btn.setAttribute("aria-selected","true");
      currentPeriod = btn.dataset.period;
      currentPage   = 1;
      tableSearchInput.value = "";
      tableSearchTerm = "";
      renderTable();
    });
  });

  tableSearchInput.addEventListener("input", () => { tableSearchTerm = tableSearchInput.value.trim(); currentPage = 1; renderTable(); });
  entriesSelect.addEventListener("change", () => { entriesPerPage = parseInt(entriesSelect.value); currentPage = 1; renderTable(); });

  function downloadPDF(idx) {
    const r = filteredRows[idx];
    if (!r) return;
    const a = document.createElement("a");
    a.href = r.pdf;
    a.download = `Informe_${r.year}_${r.month}.pdf`;
    a.click();
  }

  function openModal(idx) {
    modalIndex = idx;
    showModalSlide();
    modalOverlay.classList.add("open");
    document.body.style.overflow = "hidden";
  }

  function showModalSlide() {
    const r = filteredRows[modalIndex];
    if (!r) return;
    modalImg.src = r.img;
    modalImg.alt = `Informe ${r.month} ${r.year}`;
    modalCaption.textContent = `${r.month} ${r.year}`;
    document.getElementById("modalPrev").disabled = modalIndex === 0;
    document.getElementById("modalNext").disabled = modalIndex === filteredRows.length - 1;
  }

  function closeModal() {
    modalOverlay.classList.remove("open");
    document.body.style.overflow = "";
    modalImg.src = "";
  }

  document.getElementById("modalClose").addEventListener("click", closeModal);
  document.getElementById("modalPrev").addEventListener("click", () => { if (modalIndex > 0) { modalIndex--; showModalSlide(); } });
  document.getElementById("modalNext").addEventListener("click", () => { if (modalIndex < filteredRows.length - 1) { modalIndex++; showModalSlide(); } });
  modalOverlay.addEventListener("click", e => { if (e.target === modalOverlay) closeModal(); });
  document.addEventListener("keydown", e => {
    if (!modalOverlay.classList.contains("open")) return;
    if (e.key === "Escape") closeModal();
    if (e.key === "ArrowLeft")  document.getElementById("modalPrev").click();
    if (e.key === "ArrowRight") document.getElementById("modalNext").click();
  });

  renderTable();
</script>
@endpush
