/* Interactividad y micro-dinamismo del Panel de Contenido Web (/admin). */
(() => {
  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Conteo animado en tarjetas KPI y franjas de cifras.
  document.querySelectorAll('[data-countup]').forEach(el => {
    const target = parseInt(el.dataset.countup, 10);
    if (Number.isNaN(target) || target <= 0 || reducedMotion) {
      el.textContent = Number.isNaN(target) ? el.textContent : target.toLocaleString('es');
      return;
    }
    const duration = Math.min(750, Math.max(320, target * 28));
    const start = performance.now();
    const tick = now => {
      const p = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = Math.round(target * eased).toLocaleString('es');
      if (p < 1) requestAnimationFrame(tick);
      else el.textContent = target.toLocaleString('es');
    };
    el.textContent = '0';
    requestAnimationFrame(tick);
  });

  // 2. Barras de progreso animadas al cargar.
  requestAnimationFrame(() => {
    document.querySelectorAll('.kpi-bar > div[data-width]').forEach(bar => {
      const w = bar.dataset.width || '0%';
      if (reducedMotion) {
        bar.style.width = w;
      } else {
        setTimeout(() => { bar.style.width = w; }, 80);
      }
    });
  });

  // 3. Reloj en tiempo real en topbar y banner.
  const updateClocks = () => {
    const now = new Date();
    const fecha = now.toLocaleDateString('es-VE', { weekday: 'short', day: 'numeric', month: 'short' });
    const hora = now.toLocaleTimeString('es-VE', { hour: '2-digit', minute: '2-digit', hour12: true });
    const topClock = document.getElementById('topbarClockText');
    if (topClock) topClock.textContent = `${fecha} · ${hora}`;
    const bannerClock = document.getElementById('bannerClockText');
    if (bannerClock) {
      const fechaLarga = now.toLocaleDateString('es-VE', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
      bannerClock.textContent = fechaLarga.charAt(0).toUpperCase() + fechaLarga.slice(1) + ' · ' + hora;
    }
  };
  updateClocks();
  setInterval(updateClocks, 15000);

  // 4. Buscador, filtros y paginación declarativa para tablas.
  document.querySelectorAll('[data-filter-root]').forEach(root => {
    const search = root.querySelector('[data-filter-search]');
    const clearBtn = root.querySelector('[data-filter-clear]');
    const countEl = root.querySelector('[data-filter-count]');
    const emptyEl = root.querySelector('[data-filter-empty]');
    const paginationEl = root.querySelector('[data-filter-pagination]');
    const paginationWrap = root.querySelector('[data-filter-pagination-wrap]');
    const pageSize = parseInt(root.dataset.pageSize || '0', 10);
    const rows = Array.from(root.querySelectorAll('[data-filter-row]'));
    const buttons = Array.from(root.querySelectorAll('[data-filter-btn]'));
    const state = {};
    let currentPage = 1;

    const normalize = s => (s || '')
      .toString()
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();

    buttons.forEach(btn => {
      const group = btn.dataset.filterGroup || 'default';
      if (btn.classList.contains('active')) state[group] = btn.dataset.filterValue || 'all';
    });

    const apply = (resetPage = false) => {
      if (resetPage) currentPage = 1;
      const q = normalize(search ? search.value : '');
      if (clearBtn) clearBtn.style.display = q ? 'block' : 'none';

      const matched = [];
      rows.forEach(row => {
        const text = normalize(row.dataset.search || row.textContent);
        let ok = !q || text.includes(q);
        if (ok) {
          for (const [group, val] of Object.entries(state)) {
            if (val && val !== 'all' && row.dataset[group] !== val) {
              ok = false;
              break;
            }
          }
        }
        if (ok) matched.push(row);
        else row.hidden = true;
      });

      const totalPages = pageSize > 0 ? Math.max(1, Math.ceil(matched.length / pageSize)) : 1;
      currentPage = Math.min(Math.max(currentPage, 1), totalPages);
      const start = pageSize > 0 ? (currentPage - 1) * pageSize : 0;
      const end = pageSize > 0 ? currentPage * pageSize : matched.length;

      matched.forEach((row, idx) => {
        row.hidden = !(idx >= start && idx < end);
      });

      if (emptyEl) emptyEl.hidden = matched.length > 0 || rows.length === 0;
      if (countEl) {
        countEl.textContent = matched.length === rows.length
          ? `${rows.length} ${rows.length === 1 ? 'registro' : 'registros'}`
          : `${matched.length} de ${rows.length}`;
      }

      if (paginationEl) {
        if (pageSize > 0 && matched.length > pageSize) {
          if (paginationWrap) paginationWrap.hidden = false;
          paginationEl.innerHTML = [
            `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-fp="${currentPage - 1}">Anterior</a></li>`,
            ...Array.from({ length: totalPages }, (_, k) => `<li class="page-item ${currentPage === k + 1 ? 'active' : ''}"><a class="page-link" href="#" data-fp="${k + 1}">${k + 1}</a></li>`),
            `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}"><a class="page-link" href="#" data-fp="${currentPage + 1}">Siguiente</a></li>`,
          ].join('');
        } else {
          paginationEl.innerHTML = '';
          if (paginationWrap) paginationWrap.hidden = true;
        }
      }
    };

    if (paginationEl) {
      paginationEl.addEventListener('click', e => {
        const a = e.target.closest('a[data-fp]');
        if (!a) return;
        e.preventDefault();
        const p = parseInt(a.dataset.fp, 10);
        if (Number.isNaN(p) || p === currentPage) return;
        currentPage = p;
        apply(false);
      });
    }

    if (search) {
      search.addEventListener('input', () => apply(true));
    }
    if (clearBtn && search) {
      clearBtn.addEventListener('click', () => {
        search.value = '';
        search.focus();
        apply(true);
      });
    }
    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        const group = btn.dataset.filterGroup || 'default';
        buttons.filter(b => (b.dataset.filterGroup || 'default') === group).forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        state[group] = btn.dataset.filterValue || 'all';
        apply(true);
      });
    });

    root.querySelectorAll('[data-filter-reset]').forEach(resetBtn => {
      resetBtn.addEventListener('click', () => {
        if (search) search.value = '';
        Object.keys(state).forEach(group => { state[group] = 'all'; });
        const seen = new Set();
        buttons.forEach(btn => {
          const group = btn.dataset.filterGroup || 'default';
          const isAll = (btn.dataset.filterValue || 'all') === 'all';
          btn.classList.toggle('active', isAll && !seen.has(group));
          if (isAll) seen.add(group);
        });
        apply(true);
      });
    });

    apply(true);
  });

  // 5. Autocierre suave de avisos de éxito tras 5 segundos.
  document.querySelectorAll('.alert-success[data-autohide]').forEach(alertEl => {
    setTimeout(() => {
      if (window.bootstrap && bootstrap.Alert) {
        bootstrap.Alert.getOrCreateInstance(alertEl).close();
      }
    }, 5000);
  });
})();
