/* ═══════════════════════════════════════════════════════════
   ESTADO GLOBAL DEL WIZARD
   ═══════════════════════════════════════════════════════════ */

/** Tipo de formulario activo: 'poder-popular' | 'general' */
var tipoFormulario = '';

/** Paso actual (1–5) */
var pasoActual = 1;

/** Total de pasos del proceso */
var TOTAL_PASOS = 6;


/* ═══════════════════════════════════════════════════════════
   TABLAS RELACIONADAS (AUTORRELLENO)
   Mientras no exista una base de datos real, se usa localStorage
   como almacén local de "tablas relacionadas": un padrón de
   ciudadanos y de señalados ya registrados, y catálogos de
   valores repetidos (parroquias, ciudades, instancias, entes
   financiadores). Cuando el usuario reingresa un documento o
   una cédula/RIF ya usados, el resto de los campos relacionados
   se autocompletan.
   ═══════════════════════════════════════════════════════════ */
var CLAVE_PADRON_CIUDADANOS = 'cgp_padron_ciudadanos';
var CLAVE_PADRON_SENALADOS = 'cgp_padron_senalados';
var CLAVE_CATALOGO_PARROQUIAS = 'cgp_catalogo_parroquias';
var CLAVE_CATALOGO_CIUDADES = 'cgp_catalogo_ciudades';
var CLAVE_CATALOGO_INSTANCIAS = 'cgp_catalogo_instancias';
var CLAVE_CATALOGO_FINANCIADORES = 'cgp_catalogo_financiadores';

function leerTabla(clave) {
    try {
        var datos = JSON.parse(localStorage.getItem(clave));
        return Array.isArray(datos) ? datos : [];
    } catch (e) {
        return [];
    }
}

function guardarTabla(clave, valores) {
    try {
        localStorage.setItem(clave, JSON.stringify(valores));
    } catch (e) {
        // localStorage no disponible (modo privado, cuota excedida, etc.); se ignora silenciosamente.
    }
}

/**
 * Agrega un valor único (no vacío) a un catálogo relacionado.
 * @param {string} clave
 * @param {string} valor
 */
function registrarEnCatalogo(clave, valor) {
    valor = (valor || '').trim();
    if (!valor) return;
    var tabla = leerTabla(clave);
    if (tabla.indexOf(valor) === -1) {
        tabla.push(valor);
        guardarTabla(clave, tabla);
    }
}

/**
 * Puebla un <datalist> con los valores de un catálogo relacionado.
 * @param {string} idDatalist
 * @param {string} clave
 */
function poblarDatalist(idDatalist, clave) {
    var datalist = document.getElementById(idDatalist);
    if (!datalist) return;
    datalist.innerHTML = leerTabla(clave).map(function (valor) {
        return '<option value="' + valor.replace(/"/g, '&quot;') + '"></option>';
    }).join('');
}

/** Refresca todas las listas de autorrelleno con lo guardado en el navegador. */
function inicializarDatalists() {
    poblarDatalist('dl-parroquias', CLAVE_CATALOGO_PARROQUIAS);
    poblarDatalist('dl-ciudades', CLAVE_CATALOGO_CIUDADES);
    poblarDatalist('dl-instancias', CLAVE_CATALOGO_INSTANCIAS);
    poblarDatalist('dl-financiadores', CLAVE_CATALOGO_FINANCIADORES);
}

/**
 * Muestra un mensaje breve indicando que los datos fueron autocompletados.
 * @param {string} texto
 */
function mostrarMensajeAutorrelleno(texto) {
    var msg = document.getElementById('cit-autofill-msg');
    if (!msg) return;
    msg.textContent = texto;
    msg.style.display = 'inline';
    clearTimeout(mostrarMensajeAutorrelleno._t);
    mostrarMensajeAutorrelleno._t = setTimeout(function () {
        msg.style.display = 'none';
    }, 6000);
}

/**
 * Asigna un valor a un campo solo si está vacío, para no sobrescribir
 * lo que el usuario ya haya escrito manualmente.
 * @param {string} id
 * @param {string} valor
 */
function autorrellenarSiVacio(id, valor) {
    var campo = document.getElementById(id);
    if (campo && !campo.value && valor) campo.value = valor;
}

/**
 * Calcula la Edad (campo de solo lectura) a partir de la Fecha de
 * Nacimiento seleccionada.
 */
function recalcularEdadDesdeCampo() {
    var fechaInput = document.getElementById('cit-fecha-nac');
    var edadInput = document.getElementById('cit-edad');
    var valor = fechaInput.value;
    if (!valor) { edadInput.value = ''; return; }

    var nacimiento = new Date(valor + 'T00:00:00');
    var hoy = new Date();
    var edad = hoy.getFullYear() - nacimiento.getFullYear();
    var mesDiff = hoy.getMonth() - nacimiento.getMonth();
    if (mesDiff < 0 || (mesDiff === 0 && hoy.getDate() < nacimiento.getDate())) edad--;

    edadInput.value = (edad >= 0 && edad <= 120) ? edad : '';
    edadInput.classList.remove('invalid');
    document.getElementById('cit-edad-err').classList.remove('visible');
}

/**
 * Busca en el padrón de ciudadanos (tabla relacionada) un registro
 * previo con el mismo Tipo + Número de Documento y, si existe,
 * autocompleta el resto de los campos del Paso 2.
 */
function autocompletarCiudadano() {
    var tipoDoc = document.getElementById('cit-tipo-doc').value;
    var nroDoc = document.getElementById('cit-nro-doc').value.trim();
    if (!tipoDoc || !nroDoc) return;

    var padron = leerTabla(CLAVE_PADRON_CIUDADANOS);
    var registro = padron.find(function (r) {
        return r.tipoDoc === tipoDoc && r.nroDoc === nroDoc;
    });
    if (!registro) return;

    autorrellenarSiVacio('cit-nombres', registro.nombres);
    autorrellenarSiVacio('cit-profesion', registro.profesion);
    autorrellenarSiVacio('cit-correo', registro.correo);
    autorrellenarSiVacio('cit-correo2', registro.correo);
    autorrellenarSiVacio('cit-telf-cel', registro.telfCel);
    autorrellenarSiVacio('cit-telf-hab', registro.telfHab);
    autorrellenarSiVacio('cit-parroquia', registro.parroquia);
    autorrellenarSiVacio('cit-ciudad', registro.ciudad);
    autorrellenarSiVacio('cit-direccion', registro.direccion);

    var selSexo = document.getElementById('cit-sexo');
    if (selSexo && !selSexo.value && registro.sexo) selSexo.value = registro.sexo;
    var inputFecha = document.getElementById('cit-fecha-nac');
    if (inputFecha && !inputFecha.value && registro.fechaNac) inputFecha.value = registro.fechaNac;
    recalcularEdadDesdeCampo();
    var selEcivil = document.getElementById('cit-ecivil');
    if (selEcivil && !selEcivil.value && registro.ecivil) selEcivil.value = registro.ecivil;
    var selEdu = document.getElementById('cit-edu');
    if (selEdu && !selEdu.value && registro.edu) selEdu.value = registro.edu;

    mostrarMensajeAutorrelleno('Datos encontrados de una solicitud anterior — se autocompletaron los campos vacíos.');
}

/**
 * Guarda (o actualiza) el ciudadano del Paso 2 en el padrón local,
 * para que futuras denuncias con el mismo documento se autocompleten.
 */
function guardarCiudadanoEnPadron() {
    var tipoDoc = document.getElementById('cit-tipo-doc').value;
    var nroDoc = document.getElementById('cit-nro-doc').value.trim();
    if (!tipoDoc || !nroDoc) return;

    var registro = {
        tipoDoc: tipoDoc,
        nroDoc: nroDoc,
        nombres: document.getElementById('cit-nombres').value.trim(),
        sexo: document.getElementById('cit-sexo').value,
        edad: document.getElementById('cit-edad').value,
        fechaNac: document.getElementById('cit-fecha-nac').value,
        ecivil: document.getElementById('cit-ecivil').value,
        edu: document.getElementById('cit-edu').value,
        profesion: document.getElementById('cit-profesion').value.trim(),
        correo: document.getElementById('cit-correo').value.trim(),
        telfCel: document.getElementById('cit-telf-cel').value.trim(),
        telfHab: document.getElementById('cit-telf-hab').value.trim(),
        parroquia: document.getElementById('cit-parroquia').value.trim(),
        ciudad: document.getElementById('cit-ciudad').value.trim(),
        direccion: document.getElementById('cit-direccion').value.trim()
    };

    var padron = leerTabla(CLAVE_PADRON_CIUDADANOS);
    var indice = padron.findIndex(function (r) {
        return r.tipoDoc === tipoDoc && r.nroDoc === nroDoc;
    });
    if (indice === -1) padron.push(registro);
    else padron[indice] = registro;
    guardarTabla(CLAVE_PADRON_CIUDADANOS, padron);

    registrarEnCatalogo(CLAVE_CATALOGO_PARROQUIAS, registro.parroquia);
    registrarEnCatalogo(CLAVE_CATALOGO_CIUDADES, registro.ciudad);
}

/**
 * Lee el valor (trim) de un campo dinámico dentro de una tarjeta de
 * señalado, identificado por su atributo data-campo.
 * @param {HTMLElement} tarjeta - elemento .senalado-card
 * @param {string} nombreCampo - valor de data-campo a buscar
 * @returns {string}
 */
function valorCampoSenalado(tarjeta, nombreCampo) {
    var campo = tarjeta.querySelector('[data-campo="' + nombreCampo + '"]');
    return campo ? campo.value.trim() : '';
}

/**
 * Guarda los datos de cada tarjeta de señalado en el padrón local,
 * para autocompletar denuncias futuras contra el mismo señalado.
 * Se indexa por R.I.F. cuando el denunciante lo proporcionó (es un
 * dato opcional); los nombres/denominaciones se registran siempre
 * en el catálogo de instancias para autocompletado.
 */
function guardarSenaladosEnPadron() {
    var padron = leerTabla(CLAVE_PADRON_SENALADOS);

    document.querySelectorAll('#lista-senalados .senalado-card').forEach(function (tarjeta) {
        var marcado = tarjeta.querySelector('[data-campo="tipo-senalado"]:checked');
        var tipo = marcado ? marcado.value : '';

        var rif = valorCampoSenalado(tarjeta, 'pj-rif') ||
            valorCampoSenalado(tarjeta, 'oe-rif') ||
            valorCampoSenalado(tarjeta, 'cc-rif');

        var nombre = valorCampoSenalado(tarjeta, 'pn-nombres') ||
            valorCampoSenalado(tarjeta, 'pj-razon') ||
            valorCampoSenalado(tarjeta, 'oe-nombre') ||
            valorCampoSenalado(tarjeta, 'cm-nombre') ||
            valorCampoSenalado(tarjeta, 'cc-nombre') ||
            valorCampoSenalado(tarjeta, 'jp-nombres') ||
            valorCampoSenalado(tarjeta, 'ot-nombre');

        if (rif) {
            var registro = { rif: rif, tipo: tipo, nombre: nombre };
            var indice = padron.findIndex(function (r) { return r.rif === rif; });
            if (indice === -1) padron.push(registro);
            else padron[indice] = Object.assign({}, padron[indice], registro);
        }

        if (nombre) registrarEnCatalogo(CLAVE_CATALOGO_INSTANCIAS, nombre);
    });

    guardarTabla(CLAVE_PADRON_SENALADOS, padron);
}



/* ═══════════════════════════════════════════════════════════
   CONFIGURACIÓN VISUAL POR TIPO
   Define los colores y textos de cabeceras según el tipo
   ═══════════════════════════════════════════════════════════ */
var configTipo = {
    'poder-popular': {
        claseHeader: 'azul',           
        claseBoton: 'azul',
        claseSeccion: 'azul',
        titulo: 'Denuncia de Proyectos del Poder Popular',
        iconoSVG: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>'
    },
    'general': {
        claseHeader: 'azul',
        claseBoton: 'gris',
        claseSeccion: 'gris',
        titulo: 'Formulario',
        iconoSVG: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>'
    }
};


/* ═══════════════════════════════════════════════════════════
   DOMINIO DE CORREO ACEPTADO (EXCLUSIVAMENTE GMAIL POR LEY)
   Por disposición legal y directrices institucionales de
   notificación electrónica, únicamente se acepta @gmail.com
   ═══════════════════════════════════════════════════════════ */
var DOMINIOS_CORREO_VALIDOS = ['gmail.com'];

/**
 * Valida que el dominio del correo (lo que sigue al @) sea exclusivamente gmail.com
 * @param {string} correo
 * @returns {boolean}
 */
function validarDominioCorreo(correo) {
    var partes = correo.split('@');
    if (partes.length !== 2) return false;
    var dominio = partes[1].toLowerCase().trim();
    return dominio === 'gmail.com';
}


/* ═══════════════════════════════════════════════════════════
   TIPOS DE DOCUMENTO (Venezuela)
   Se reutilizan en todo el formulario donde amerite:
   personas naturales (V/E/P) y personas/entes colectivos (J/G/C)
   ═══════════════════════════════════════════════════════════ */
var TIPOS_DOCUMENTO_PERSONA = [
    { valor: 'V', etiqueta: 'V — Venezolano' },
    { valor: 'E', etiqueta: 'E — Extranjero' },
    { valor: 'P', etiqueta: 'P — Pasaporte' }
];

var TIPOS_DOCUMENTO_ENTIDAD = [
    { valor: 'J', etiqueta: 'J — Jurídico' },
    { valor: 'G', etiqueta: 'G — Gubernamental' },
    { valor: 'C', etiqueta: 'C — Comunal' }
];

var TIPOS_DOCUMENTO_TODOS = TIPOS_DOCUMENTO_PERSONA.concat(TIPOS_DOCUMENTO_ENTIDAD);

/**
 * Construye las <option> de un <select> de tipo de documento.
 * @param {Array} lista - TIPOS_DOCUMENTO_PERSONA | TIPOS_DOCUMENTO_ENTIDAD | TIPOS_DOCUMENTO_TODOS
 * @param {boolean} conPlaceholder - si incluye la opción "Seleccionar"
 */
function construirOpcionesTipoDoc(lista, conPlaceholder) {
    var html = conPlaceholder ? '<option value="">Seleccionar</option>' : '';
    lista.forEach(function (t) {
        html += '<option value="' + t.valor + '">' + t.etiqueta + '</option>';
    });
    return html;
}


/* ═══════════════════════════════════════════════════════════
   PARROQUIAS DEL MUNICIPIO PÁEZ
   Lista única de parroquias, usada en TODOS los selectores de
   "Parroquia" del formulario (datos del ciudadano y cada uno de
   los formularios personalizados de señalado), para mantener el
   mismo criterio y evitar texto libre.
   ═══════════════════════════════════════════════════════════ */
var PARROQUIAS_MUNICIPIO_PAEZ = ['Acarigua', 'Payara', 'Pimpinela', 'Ramón Peraza'];

/**
 * Construye las <option> de un <select> de Parroquia, idénticas a
 * las del selector de Parroquia del ciudadano (Paso 2).
 * @param {boolean} [conPlaceholder=true] - si incluye "-- Seleccione --"
 */
function construirOpcionesParroquia(conPlaceholder) {
    var html = (conPlaceholder === false) ? '' : '<option value="">-- Seleccione --</option>';
    PARROQUIAS_MUNICIPIO_PAEZ.forEach(function (p) {
        html += '<option>' + p + '</option>';
    });
    return html;
}


/* ═══════════════════════════════════════════════════════════
   CÓDIGOS TELEFÓNICOS DE VENEZUELA
   ═══════════════════════════════════════════════════════════ */
var CODIGOS_MOVILES = ['0412', '0414', '0416','0422', '0424', '0426'];

/** Códigos de área de telefonía fija, Portuguesa primero (Municipio Páez) */
var CODIGOS_FIJOS = [
    { cod: '0255', zona: 'Acarigua-Araure, Portuguesa' },
    { cod: '0257', zona: 'Guanare, Portuguesa' },
    { cod: '0212', zona: 'Caracas, Distrito Capital' },
    { cod: '0241', zona: 'Valencia, Carabobo' },
    { cod: '0251', zona: 'Barquisimeto, Lara' },
    { cod: '0261', zona: 'Maracaibo, Zulia' },
    { cod: '0271', zona: 'San Cristóbal, Táchira' },
    { cod: '0281', zona: 'Barcelona-Pto. La Cruz, Anzoátegui' },
    { cod: '0285', zona: 'Porlamar, Nueva Esparta' },
    { cod: '0234', zona: 'Maracay, Aragua' },
    { cod: '0243', zona: 'Guacara-San Joaquín, Carabobo' },
    { cod: '0295', zona: 'Cumaná, Sucre' }
];


/* ═══════════════════════════════════════════════════════════
   PLANTILLAS DE CAMPOS SEGÚN TIPO DE SEÑALADO
   Cada tipo de señalado tiene su propio mini-formulario, dividido
   en dos partes:
     - camposObligatorios: siempre visibles. Datos que el
       denunciante conoce o puede observar con facilidad (nombre,
       cargo, dirección o lugar donde el señalado ejerce función,
       parroquia, etc.), indispensables para identificar a quién
       se denuncia.
     - camposOpcionales: ocultos por defecto, detrás de un enlace
       "+ Agregar...". Números de documento de identidad, R.I.F. o
       el código SITUR. Exigirlos de entrada
       sería, para el denunciante, difícil de obtener, riesgoso o
       contrario a la normativa venezolana de protección de datos
       personales; la propia Contraloría Municipal los verifica
       con sus facultades de investigación (Ley Orgánica de la
       Contraloría General de la República y del Sistema Nacional
       de Control Fiscal). Mostrarlos solo si el denunciante
       decide agregarlos mantiene el formulario corto por defecto.
   ═══════════════════════════════════════════════════════════ */
var PLANTILLAS_SENALADO = {
    persona_natural: {
        titulo: 'Datos de la Persona Natural Señalada',
        etiquetaOpcional: '+ Agregar documento de identidad (opcional)',
        camposObligatorios:
            '<div class="row g-3">' +
            '  <div class="col-md-6"><div class="form-group">' +
            '    <label class="form-label">Apellidos y Nombres <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="pn-nombres" placeholder="Apellido Apellido, Nombre Nombre"></div></div>' +
            '  <div class="col-md-6"><div class="form-group">' +
            '    <label class="form-label">Dirección o Lugar donde Ejerce la Función <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="pn-direccion" placeholder="Dirección, cargo u oficina que ocupa"></div></div>' +
            '</div>',
        camposOpcionales:
            '<div class="row g-3">' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Tipo de Documento</label>' +
            '    <select class="form-select" data-campo="pn-tipo-doc">' +
            '      <option value="">Seleccionar</option>' +
            construirOpcionesTipoDoc(TIPOS_DOCUMENTO_PERSONA, false) +
            '    </select></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Número de Documento</label>' +
            '    <input type="text" class="form-control" data-campo="pn-nro-doc" placeholder="Ej. 12345678"></div></div>' +
            '</div>'
    },
    persona_juridica: {
        titulo: 'Datos de la Persona Jurídica Señalada',
        etiquetaOpcional: '+ Agregar R.I.F. y otros datos (opcional)',
        camposObligatorios:
            '<div class="row g-3">' +
            '  <div class="col-12"><div class="form-group">' +
            '    <label class="form-label">Razón Social / Denominación <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="pj-razon" list="dl-instancias" placeholder="Nombre de la empresa"></div></div>' +
            '</div>',
        camposOpcionales:
            '<div class="row g-3">' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Tipo de Documento</label>' +
            '    <select class="form-select" data-campo="pj-tipo-doc" disabled>' +
            construirOpcionesTipoDoc(TIPOS_DOCUMENTO_ENTIDAD, false) +
            '    </select></div></div>' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">R.I.F.</label>' +
            '    <input type="text" class="form-control" data-campo="pj-rif" placeholder="J-XXXXXXXX-X"></div></div>' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Representante Legal</label>' +
            '    <input type="text" class="form-control" data-campo="pj-representante" placeholder="Nombre del representante"></div></div>' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Dirección Fiscal</label>' +
            '    <input type="text" class="form-control" data-campo="pj-direccion" placeholder="Dirección fiscal"></div></div>' +
            '</div>'
    },
    organo_ente: {
        titulo: 'Datos del Órgano o Ente Público Señalado',
        etiquetaOpcional: '+ Agregar R.I.F. (opcional)',
        camposObligatorios:
            '<div class="row g-3">' +
            '  <div class="col-md-8"><div class="form-group">' +
            '    <label class="form-label">Nombre del Órgano o Ente <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="oe-nombre" list="dl-instancias" placeholder="Ej. Alcaldía del Municipio Páez"></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Dirección o Sede <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="oe-direccion" placeholder="Dirección de la sede"></div></div>' +
            '</div>',
        camposOpcionales:
            '<div class="row g-3">' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Tipo de Documento</label>' +
            '    <select class="form-select" data-campo="oe-tipo-doc" disabled>' +
            construirOpcionesTipoDoc(TIPOS_DOCUMENTO_ENTIDAD, false) +
            '    </select></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">R.I.F. del Ente</label>' +
            '    <input type="text" class="form-control" data-campo="oe-rif" placeholder="G-XXXXXXXX-X"></div></div>' +
            '</div>'
    },
    comuna: {
        titulo: 'Datos de la Comuna Señalada',
        etiquetaOpcional: '+ Agregar código SITUR (opcional)',
        camposObligatorios:
            '<div class="row g-3">' +
            '  <div class="col-md-6"><div class="form-group">' +
            '    <label class="form-label">Nombre de la Comuna <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="cm-nombre" list="dl-instancias" placeholder="Nombre oficial de la comuna"></div></div>' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Parroquia <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <select class="form-select campo-dinamico-req" data-campo="cm-parroquia">' +
            construirOpcionesParroquia() +
            '    </select></div></div>' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Municipio <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="cm-municipio" value="Páez"></div></div>' +
            '</div>',
        camposOpcionales:
            '<div class="row g-3">' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Tipo de Documento</label>' +
            '    <select class="form-select" data-campo="cm-tipo-doc" disabled>' +
            construirOpcionesTipoDoc(TIPOS_DOCUMENTO_ENTIDAD, false) +
            '    </select></div></div>' +
            '  <div class="col-md-5"><div class="form-group">' +
            '    <label class="form-label">Código SITUR <span class="text-muted" style="font-size:0.75rem;">(Opcional)</span></label>' +
            '    <div class="input-group">' +
            '      <select class="form-select situr-tipo-dinamico" style="max-width:110px;font-size:0.8rem;background:#f8fafc;font-weight:600;" onchange="actualizarSiturDinamico(this)">' +
            '        <option value="">Tipo...</option>' +
            '        <option value="C-URB-">C-URB-</option>' +
            '        <option value="C-RUR-">C-RUR-</option>' +
            '        <option value="C-MIX-">C-MIX-</option>' +
            '        <option value="OTRO">Otro</option>' +
            '      </select>' +
            '      <input type="text" class="form-control mayusculas situr-num-dinamico" placeholder="Ej. 2014-11-0001" oninput="manejarSiturDinamico(this)">' +
            '    </div>' +
            '    <input type="hidden" data-campo="cm-situr" value=""></div></div>' +
            '</div>'
    },
    consejo_comunal: {
        titulo: 'Datos del Consejo Comunal Señalado',
        etiquetaOpcional: '+ Agregar código SITUR y R.I.F. (opcional)',
        camposObligatorios:
            '<div class="row g-3">' +
            '  <div class="col-md-8"><div class="form-group">' +
            '    <label class="form-label">Nombre del Consejo Comunal <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="cc-nombre" list="dl-instancias" placeholder="Nombre oficial del consejo comunal"></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Parroquia <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <select class="form-select campo-dinamico-req" data-campo="cc-parroquia">' +
            construirOpcionesParroquia() +
            '    </select></div></div>' +
            '</div>',
        camposOpcionales:
            '<div class="row g-3">' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Tipo de Documento</label>' +
            '    <select class="form-select" data-campo="cc-tipo-doc" disabled>' +
            construirOpcionesTipoDoc(TIPOS_DOCUMENTO_ENTIDAD, false) +
            '    </select></div></div>' +
            '  <div class="col-md-5"><div class="form-group">' +
            '    <label class="form-label">Código SITUR <span class="text-muted" style="font-size:0.75rem;">(Opcional)</span></label>' +
            '    <div class="input-group">' +
            '      <select class="form-select situr-tipo-dinamico" style="max-width:110px;font-size:0.8rem;background:#f8fafc;font-weight:600;" onchange="actualizarSiturDinamico(this)">' +
            '        <option value="">Tipo...</option>' +
            '        <option value="18-04-">18-04-</option>' +
            '        <option value="CC-URB-">CC-URB-</option>' +
            '        <option value="CC-RUR-">CC-RUR-</option>' +
            '        <option value="OTRO">Otro</option>' +
            '      </select>' +
            '      <input type="text" class="form-control mayusculas situr-num-dinamico" placeholder="Ej. 0001" oninput="manejarSiturDinamico(this)">' +
            '    </div>' +
            '    <input type="hidden" data-campo="cc-situr" value=""></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">R.I.F. (si lo posee)</label>' +
            '    <input type="text" class="form-control" data-campo="cc-rif" placeholder="J-XXXXXXXX-X"></div></div>' +
            '</div>'
    },
    juez_paz: {
        titulo: 'Datos del Juez o Jueza de Paz Señalado(a)',
        etiquetaOpcional: '+ Agregar documento de identidad (opcional)',
        camposObligatorios:
            '<div class="row g-3">' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Nombres y Apellidos <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="jp-nombres" placeholder="Nombre completo"></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Circuito Judicial de Paz <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="jp-circuito" placeholder="Circuito al que pertenece"></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Parroquia de Actuación <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <select class="form-select campo-dinamico-req" data-campo="jp-parroquia">' +
            construirOpcionesParroquia() +
            '    </select></div></div>' +
            '</div>',
        camposOpcionales:
            '<div class="row g-3">' +
            '  <div class="col-md-3"><div class="form-group">' +
            '    <label class="form-label">Tipo de Documento</label>' +
            '    <select class="form-select" data-campo="jp-tipo-doc">' +
            '      <option value="">Seleccionar</option>' +
            construirOpcionesTipoDoc(TIPOS_DOCUMENTO_PERSONA, false) +
            '    </select></div></div>' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Número de Documento</label>' +
            '    <input type="text" class="form-control" data-campo="jp-nro-doc" placeholder="Ej. 12345678"></div></div>' +
            '</div>'
    },
    otro: {
        titulo: 'Datos del Señalado (Otro)',
        etiquetaOpcional: '+ Agregar cédula o R.I.F. (opcional)',
        camposObligatorios:
            '<div class="row g-3">' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Especifique el Tipo <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="ot-tipo" placeholder="Ej. Cooperativa, Sindicato, Fundación..."></div></div>' +
            '  <div class="col-md-8"><div class="form-group">' +
            '    <label class="form-label">Nombre o Denominación <span class="required" style="color:#1565c0;">*</span></label>' +
            '    <input type="text" class="form-control campo-dinamico-req" data-campo="ot-nombre" list="dl-instancias" placeholder="Nombre completo o razón social"></div></div>' +
            '</div>',
        camposOpcionales:
            '<div class="row g-3">' +
            '  <div class="col-md-4"><div class="form-group">' +
            '    <label class="form-label">Cédula o R.I.F.</label>' +
            '    <input type="text" class="form-control" data-campo="ot-documento" placeholder="Si lo conoce"></div></div>' +
            '</div>'
    }
};

/**
 * Construye el HTML completo de un tipo de señalado: sus campos
 * obligatorios (siempre visibles) más un enlace "+ Agregar..." que
 * despliega los campos opcionales (ocultos por defecto).
 * @param {string} tipoValor - clave de PLANTILLAS_SENALADO
 * @returns {string}
 */
function construirHtmlPlantillaSenalado(tipoValor) {
    var plantilla = PLANTILLAS_SENALADO[tipoValor];
    if (!plantilla) return '';

    return plantilla.camposObligatorios +
        '<button type="button" class="btn-campos-opcionales" onclick="toggleCamposOpcionalesSenalado(this)" ' +
        'data-label-mostrar="' + plantilla.etiquetaOpcional + '" data-label-ocultar="− Ocultar datos opcionales">' +
        '  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">' +
        '    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>' +
        '  </svg>' +
        '  <span>' + plantilla.etiquetaOpcional + '</span>' +
        '</button>' +
        '<div class="senalado-campos-opcionales" style="display:none;">' + plantilla.camposOpcionales + '</div>';
}

/**
 * Muestra u oculta el bloque de campos opcionales de un tipo de
 * señalado y actualiza el texto/ícono del botón que lo controla.
 * @param {HTMLButtonElement} boton
 */
function toggleCamposOpcionalesSenalado(boton) {
    var contenedor = boton.nextElementSibling;
    if (!contenedor || !contenedor.classList.contains('senalado-campos-opcionales')) return;

    var visible = contenedor.style.display !== 'none';
    contenedor.style.display = visible ? 'none' : 'block';
    boton.classList.toggle('expandido', !visible);
    boton.querySelector('span').textContent = visible
        ? boton.dataset.labelMostrar
        : boton.dataset.labelOcultar;
}


/* ═══════════════════════════════════════════════════════════
   TIPO DE SEÑALADO
   El tipo se indica mediante una selección de checkbox; al
   marcar un tipo se muestra su formulario personalizado
   (PLANTILLAS_SENALADO), con los campos obligatorios/opcionales
   descritos arriba.
   ═══════════════════════════════════════════════════════════ */

/** Opciones del selector de tipo de señalado, en el orden en que se muestran. */
var TIPOS_SENALADO_OPCIONES = [
    { valor: 'persona_natural', etiqueta: 'Persona Natural' },
    { valor: 'persona_juridica', etiqueta: 'Persona Jurídica' },
    { valor: 'organo_ente', etiqueta: 'Órgano o Ente' },
    { valor: 'comuna', etiqueta: 'Comuna' },
    { valor: 'consejo_comunal', etiqueta: 'Consejo Comunal' },
    { valor: 'juez_paz', etiqueta: 'Juez de Paz' },
    { valor: 'otro', etiqueta: 'Otro' }
];


/* ═══════════════════════════════════════════════════════════
   INICIO DEL FLUJO
   Se llama al hacer clic en una tarjeta de tipo
   ═══════════════════════════════════════════════════════════ */

/**
 * Inicia el wizard con el tipo seleccionado.
 * @param {string} tipo - 'poder-popular' o 'general'
 */
function iniciarFlujo(tipo) {
    tipoFormulario = tipo;
    pasoActual = 1;

    // Ocultar selección, mostrar barra y wizard
    document.getElementById('vista-seleccion').style.display = 'none';
    document.getElementById('barra-progreso').style.display = 'block';
    document.getElementById('vista-wizard').style.display = 'block';

    // Aplicar configuración visual al wizard
    aplicarEstiloTipo();

    // Mostrar/ocultar bloque de consulta popular (solo en Tipo A)
    var bloqueConsulta = document.getElementById('bloque-consulta-popular');
    bloqueConsulta.style.display = 'none';

    // Iniciar la lista de señalados con una tarjeta vacía
    if (!document.getElementById('lista-senalados').children.length) {
        agregarSenalado();
    }

    // Iniciar la secuencia de evidencias (subida de documentos por partes)
    evidenciaIndiceActual = 0;
    evidenciaEditando = null;
    archivosPorDocumento = {};
    renderSecuenciaEvidencias();

    // Mostrar el primer paso
    mostrarPaso(1);

    // Scroll suave a la sección
    document.getElementById('denuncias').scrollIntoView({ behavior: 'smooth', block: 'start' });
}


/**
 * Aplica los estilos de color (azul / rojo) a todos los
 * elementos dependientes del tipo de formulario.
 */
function aplicarEstiloTipo() {
    var cfg = configTipo[tipoFormulario];

    // Actualizar cabeceras de todos los pasos
    for (var i = 1; i <= TOTAL_PASOS; i++) {
        var cabecera = document.getElementById('paso' + i + '-cabecera');
        var icono = document.getElementById('paso' + i + '-icono');
        var titEl = document.getElementById('paso' + i + '-titulo');
        if (!cabecera) continue;
        cabecera.className = 'form-header' + (cfg.claseHeader ? ' ' + cfg.claseHeader : '');
        if (icono) icono.innerHTML = cfg.iconoSVG;
        if (titEl) titEl.textContent = cfg.titulo;
    }

    // Colorear secciones según tipo
    var secciones = [
        'ciudadano-title-color', 'contacto-title-color', 'senalado-title-color',
        'narracion-title-color', 'evidencias-title-color',
        'revision-title-color', 'consulta-title-color'
    ];
    secciones.forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.className = 'form-section-title' + (cfg.claseSeccion ? ' ' + cfg.claseSeccion : '');
    });

    // Colorear botones principales
    ['btn-sig-paso1', 'btn-sig-paso2', 'btn-sig-paso3', 'btn-sig-paso4', 'btn-sig-paso5', 'btn-enviar-solicitud'].forEach(function (id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.className = 'btn-submit' + (cfg.claseBoton ? ' ' + cfg.claseBoton : '');
    });
}


/* ═══════════════════════════════════════════════════════════
   NAVEGACIÓN ENTRE PASOS
   ═══════════════════════════════════════════════════════════ */

/**
 * Avanza al siguiente paso tras validar el actual.
 * @param {number} pasoOrigen - Número del paso actual
 */
function siguientePaso(pasoOrigen) {
    if (!validarPaso(pasoOrigen)) return;

    // Antes de mostrar la Revisión (paso 6) se puebla el resumen
    if (pasoOrigen === 5) poblarResumen();

    pasoActual = pasoOrigen + 1;
    mostrarPaso(pasoActual);
}


/**
 * Retrocede al paso anterior sin validar.
 * @param {number} pasoOrigen - Número del paso actual
 */
function anteriorPaso(pasoOrigen) {
    pasoActual = pasoOrigen - 1;
    mostrarPaso(pasoActual);
}


/**
 * Muestra el paso indicado y actualiza la barra de progreso.
 * @param {number} numeroPaso - 1..5
 */
function mostrarPaso(numeroPaso) {
    // Ocultar todos los pasos
    for (var i = 1; i <= TOTAL_PASOS; i++) {
        var el = document.getElementById('paso-' + i);
        if (el) el.style.display = 'none';
    }

    // Mostrar el paso solicitado
    var pasoEl = document.getElementById('paso-' + numeroPaso);
    if (pasoEl) pasoEl.style.display = 'block';

    // Si es el paso 2 (ciudadano), forzar inicialización y redibujado del mapa del ciudadano
    if (numeroPaso === 2 && typeof inicializarMapaCiudadano === 'function') {
        setTimeout(function () {
            inicializarMapaCiudadano();
            if (typeof mapaCiudadano !== 'undefined' && mapaCiudadano) {
                mapaCiudadano.invalidateSize();
            }
        }, 150);
        setTimeout(function () {
            if (typeof mapaCiudadano !== 'undefined' && mapaCiudadano) {
                mapaCiudadano.invalidateSize();
            }
        }, 500);
    }

    // Si es el paso 3 (señalado), forzar inicialización y redibujado del mapa
    if (numeroPaso === 3 && typeof inicializarMapaSenalado === 'function') {
        setTimeout(function () {
            inicializarMapaSenalado();
            if (typeof mapaSenalado !== 'undefined' && mapaSenalado) {
                mapaSenalado.invalidateSize();
            }
        }, 150);
        setTimeout(function () {
            if (typeof mapaSenalado !== 'undefined' && mapaSenalado) {
                mapaSenalado.invalidateSize();
            }
        }, 500);
    }

    // Si es el paso 4 (descripción de los hechos), ajustar bloques exclusivos de denuncia
    if (numeroPaso === 4) {
        if (typeof actualizarBloqueOtraInstancia === 'function') {
            actualizarBloqueOtraInstancia();
        }
        if (typeof actualizarPanelCartaExposicion === 'function') {
            actualizarPanelCartaExposicion(false);
        }
    }

    // Actualizar barra de progreso
    document.querySelectorAll('.paso-item').forEach(function (item) {
        var n = parseInt(item.dataset.paso, 10);
        item.classList.remove('activo', 'completado');
        if (n === numeroPaso - 1) item.classList.add('activo');
        else if (n < numeroPaso - 1) item.classList.add('completado');
    });

    // Actualizar banner superior del tipo de trámite seleccionado
    var bannerTramite = document.getElementById('banner-tramite-seleccionado');
    var textoTramite = document.getElementById('texto-tramite-seleccionado');
    if (bannerTramite && textoTramite) {
        var rSel = document.querySelector('input[name="tipo_tramite"]:checked');
        var tipoNombres = {
            'denuncia': 'Denuncia',
            'queja': 'Queja',
            'reclamo': 'Reclamo',
            'peticion': 'Petición',
            'sugerencia': 'Sugerencia'
        };
        if (numeroPaso > 1 && rSel && tipoNombres[rSel.value]) {
            textoTramite.textContent = tipoNombres[rSel.value];
            bannerTramite.style.display = 'block';
        } else {
            bannerTramite.style.display = 'none';
        }
    }

    // Scroll al inicio del wizard
    var wizard = document.getElementById('vista-wizard');
    if (wizard) wizard.scrollIntoView({ behavior: 'smooth', block: 'start' });
}


/**
 * Regresa a la pantalla de selección de tipo.
 * Limpia el estado del wizard.
 */
function volverSeleccion() {
    var bannerTramite = document.getElementById('banner-tramite-seleccionado');
    if (bannerTramite) bannerTramite.style.display = 'none';
    document.getElementById('vista-seleccion').style.display = 'block';
    document.getElementById('barra-progreso').style.display = 'none';
    document.getElementById('vista-wizard').style.display = 'none';
    document.getElementById('vista-confirmacion').style.display = 'none';

    tipoFormulario = '';
    pasoActual = 1;
    salirModoEdicionRevision();
    limpiarTodosLosErrores();

    document.getElementById('denuncias').scrollIntoView({ behavior: 'smooth', block: 'start' });
}


/* ═══════════════════════════════════════════════════════════
   VALIDACIÓN POR PASO
   ═══════════════════════════════════════════════════════════ */

/**
 * Verifica si un par de coordenadas (lat, lng) se encuentra dentro de los
 * límites geográficos de Venezuela (incluyendo territorio continental e insular).
 * @param {number} lat - Latitud
 * @param {number} lng - Longitud
 * @returns {boolean}
 */
function esCoordenadaEnVenezuela(lat, lng) {
    var nLat = parseFloat(lat);
    var nLng = parseFloat(lng);
    if (isNaN(nLat) || isNaN(nLng)) return false;

    // Límites generales de Venezuela:
    // Latitud: ~0.5° N (Serranía de la Neblina) hasta ~16.0° N (Isla de Aves)
    // Longitud: ~ -73.6° O (Sierra de Perijá) hasta ~ -59.7° O (extremo este continental)
    if (nLat < 0.5 || nLat > 16.0) return false;
    if (nLng < -73.6 || nLng > -59.7) return false;

    // Filtros de polígono limítrofe para excluir países vecinos:
    // 1. Colombia suroeste profundo (lat < 6.0 y lng < -68.0)
    if (nLat < 6.0 && nLng < -68.0) return false;

    // 2. Frontera suroeste al sur del Táchira y oeste del Apure (lat < 7.2 y lng < -72.2)
    if (nLat < 7.2 && nLng < -72.2) return false;

    // 3. Región norte de Santander (Colombia) al oeste de San Antonio del Táchira (lat 7.5 - 8.2 y lng < -72.48)
    if (nLat >= 7.5 && nLat <= 8.2 && nLng < -72.48) return false;

    // 4. Brasil región Roraima/Boa Vista al sureste (lat < 4.2 y lng > -63.0)
    if (nLat < 4.2 && nLng > -63.0) return false;

    // 5. Aguas caribeñas internacionales abiertas al norte (lat > 12.6, salvo islas venezolanas)
    if (nLat > 12.6) {
        var esIslaDeAves = (nLat >= 15.0 && nLat <= 16.0 && nLng >= -64.2 && nLng <= -63.0);
        var esLosMonjes = (nLat >= 12.3 && nLat <= 12.6 && nLng >= -71.2 && nLng <= -70.7);
        if (!esIslaDeAves && !esLosMonjes) {
            return false;
        }
    }

    return true;
}
window.esCoordenadaEnVenezuela = esCoordenadaEnVenezuela;

/**
 * Valida los campos del paso indicado.
 * Retorna true si todo es válido; false si hay errores.
 * @param {number} numeroPaso
 * @returns {boolean}
 */
function validarPaso(numeroPaso) {
    limpiarErroresPaso(numeroPaso);
    var errores = [];

    if (numeroPaso === 1) {
        // Validar tipo de trámite seleccionado
        var tipoTramite = document.querySelector('input[name="tipo_tramite"]:checked');
        if (!tipoTramite) {
            errores.push('Debe seleccionar un tipo de trámite.');
            document.getElementById('tipo-tramite-err').classList.add('visible');
            document.querySelectorAll('.tramite-card').forEach(function (c) {
                c.style.borderColor = '#e63946';
            });
        } else {
            document.querySelectorAll('.tramite-card').forEach(function (c) {
                c.style.borderColor = '';
            });

            // Si es denuncia, verificar si fue contestada la pregunta de consulta popular
            if (tipoTramite.value === 'denuncia') {
                document.getElementById('bloque-consulta-popular').style.display = 'block';
                var esConsulta = document.querySelector('input[name="es_consulta"]:checked');
                if (!esConsulta) {
                    errores.push('Indique si la denuncia es sobre un proyecto de consulta popular.');
                    document.getElementById('es-consulta-err').classList.add('visible');
                }
            }
        }
    }

    if (numeroPaso === 2) {
        // Tipo de documento
        if (!document.getElementById('cit-tipo-doc').value) {
            errores.push('Tipo de documento');
            marcarError('cit-tipo-doc', 'cit-tipo-doc-err');
        }
        // Número de documento
        var nroDoc = document.getElementById('cit-nro-doc').value.trim();
        if (!/^\d{5,10}$/.test(nroDoc)) {
            errores.push('Número de documento');
            marcarError('cit-nro-doc', 'cit-nro-doc-err');
        }
        // Expresión regular para solo letras, acentos y espacios
        var reSoloLetras = /^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]+$/;

        // Primer Nombre
        var pNombre = document.getElementById('cit-primer-nombre').value.trim();
        if (pNombre.length < 2) {
            errores.push('Primer Nombre');
            marcarError('cit-primer-nombre', 'cit-primer-nombre-err');
        } else if (!reSoloLetras.test(pNombre)) {
            errores.push('Primer Nombre (solo se permiten letras)');
            var errPN = document.getElementById('cit-primer-nombre-err');
            if (errPN) errPN.textContent = 'Solo se permiten letras.';
            marcarError('cit-primer-nombre', 'cit-primer-nombre-err');
        }

        // Segundo Nombre (opcional, pero si tiene contenido debe ser solo letras)
        var sNombre = document.getElementById('cit-segundo-nombre').value.trim();
        if (sNombre && !reSoloLetras.test(sNombre)) {
            errores.push('Segundo Nombre (solo se permiten letras)');
            marcarError('cit-segundo-nombre', 'cit-segundo-nombre-err');
        }

        // Primer Apellido
        var pApellido = document.getElementById('cit-primer-apellido').value.trim();
        if (pApellido.length < 2) {
            errores.push('Primer Apellido');
            marcarError('cit-primer-apellido', 'cit-primer-apellido-err');
        } else if (!reSoloLetras.test(pApellido)) {
            errores.push('Primer Apellido (solo se permiten letras)');
            var errPA = document.getElementById('cit-primer-apellido-err');
            if (errPA) errPA.textContent = 'Solo se permiten letras.';
            marcarError('cit-primer-apellido', 'cit-primer-apellido-err');
        }

        // Segundo Apellido (opcional, pero si tiene contenido debe ser solo letras)
        var sApellido = document.getElementById('cit-segundo-apellido').value.trim();
        if (sApellido && !reSoloLetras.test(sApellido)) {
            errores.push('Segundo Apellido (solo se permiten letras)');
            marcarError('cit-segundo-apellido', 'cit-segundo-apellido-err');
        }

        // Ocupación (opcional, pero solo letras si se introduce)
        var ocup = document.getElementById('cit-ocupacion').value.trim();
        if (ocup && !reSoloLetras.test(ocup)) {
            errores.push('Ocupación (solo se permiten letras)');
            marcarError('cit-ocupacion', 'cit-ocupacion-err');
        }
        // Sexo
        if (!document.getElementById('cit-sexo').value) {
            errores.push('Sexo');
            marcarError('cit-sexo', 'cit-sexo-err');
        }        // Fecha de nacimiento (la edad se calcula automáticamente a partir de ella)
        var avisoMenorEdad = document.getElementById('aviso-menor-edad');
        if (!document.getElementById('cit-fecha-nac').value) {
            errores.push('Fecha de Nacimiento');
            marcarError('cit-fecha-nac', 'cit-fecha-nac-err');
            if (avisoMenorEdad) avisoMenorEdad.style.display = 'none';
        } else {
            var edadCalculada = calcularEdad(document.getElementById('cit-fecha-nac').value);
            if (edadCalculada === null || edadCalculada < 1 || edadCalculada > 120) {
                errores.push('Fecha de Nacimiento (edad inválida)');
                marcarError('cit-fecha-nac', 'cit-fecha-nac-err');
                if (avisoMenorEdad) avisoMenorEdad.style.display = 'none';
            } else if (edadCalculada < 18) {
                errores.push('Debe ser mayor de edad para presentar una denuncia, queja, petición o reclamo');
                marcarError('cit-fecha-nac', 'cit-fecha-nac-err');
                if (avisoMenorEdad) avisoMenorEdad.style.display = 'flex';
            } else if (avisoMenorEdad) {
                avisoMenorEdad.style.display = 'none';
            }
        }
        // Estado Civil
        if (!document.getElementById('cit-ecivil').value) {
            errores.push('Estado Civil');
            marcarError('cit-ecivil', 'cit-ecivil-err');
        }
        // Correo
        var correo = document.getElementById('cit-correo').value.trim();
        document.getElementById('cit-correo-err').textContent = 'Ingrese un correo válido.';
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
            errores.push('Correo Electrónico');
            marcarError('cit-correo', 'cit-correo-err');
        } else if (!validarDominioCorreo(correo)) {
            errores.push('Correo debe ser Gmail (@gmail.com)');
            marcarError('cit-correo', 'cit-correo-err');
            document.getElementById('cit-correo-err').textContent =
                'Por ley, el correo a utilizar debe ser exclusivamente Gmail (@gmail.com).';
        }
        // Confirmar correo
        var correo2 = document.getElementById('cit-correo2').value.trim();
        if (correo !== correo2) {
            errores.push('Confirmar Correo');
            marcarError('cit-correo2', 'cit-correo2-err');
        }
        // Teléfono celular (obligatorio: código de operadora + 7 dígitos)
        var telfCelCod = document.getElementById('cit-telf-cel-cod').value;
        var telfCelNum = document.getElementById('cit-telf-cel-num').value.trim();
        if (!telfCelCod || !/^\d{7}$/.test(telfCelNum)) {
            errores.push('Teléfono Celular');
            marcarError('cit-telf-cel-num', 'cit-telf-cel-err');
            document.getElementById('cit-telf-cel-cod').classList.toggle('invalid', !telfCelCod);
        }
        // Teléfono de habitación (opcional, pero si se llena el número debe tener código)
        var telfHabCod = document.getElementById('cit-telf-hab-cod').value;
        var telfHabNum = document.getElementById('cit-telf-hab-num').value.trim();
        if (telfHabNum && (!telfHabCod || !/^\d{7}$/.test(telfHabNum))) {
            errores.push('Teléfono de Habitación');
            marcarError('cit-telf-hab-num', 'cit-telf-hab-err');
        }
        // Teléfono del trabajo (opcional, pero si se llena el número debe tener código)
        var telfTrabCod = document.getElementById('cit-telf-trab-cod').value;
        var telfTrabNum = document.getElementById('cit-telf-trab-num').value.trim();
        if (telfTrabNum && (!telfTrabCod || !/^\d{7}$/.test(telfTrabNum))) {
            errores.push('Teléfono del Trabajo');
            marcarError('cit-telf-trab-num', 'cit-telf-trab-err');
        }
        // Parroquia
        var citParrEl = document.getElementById('cit-parroquia');
        var citParrVal = (citParrEl ? citParrEl.value : '').trim();
        var citParrOtra = (document.getElementById('cit-parroquia-otra') ? document.getElementById('cit-parroquia-otra').value : '').trim();
        if (!citParrVal || (citParrVal === 'Otra' && !citParrOtra)) {
            errores.push('Parroquia');
            marcarError('cit-parroquia', 'cit-parroquia-err');
        }
        // Municipio
        var citMunEl = document.getElementById('cit-municipio');
        var citMunVal = (citMunEl ? citMunEl.value : '').trim();
        var citMunOtro = (document.getElementById('cit-municipio-otro') ? document.getElementById('cit-municipio-otro').value : '').trim();
        if (!citMunVal || (citMunVal === 'Otro' && !citMunOtro)) {
            errores.push('Municipio');
            marcarError('cit-municipio', 'cit-municipio-err');
        }
        // Ciudad
        var citCiudadEl = document.getElementById('cit-ciudad');
        var citCiudadVal = (citCiudadEl ? citCiudadEl.value : '').trim();
        var citCiudadOtra = (document.getElementById('cit-ciudad-otra') ? document.getElementById('cit-ciudad-otra').value : '').trim();
        if (!citCiudadVal || (citCiudadVal === 'Otra' && !citCiudadOtra)) {
            errores.push('Ciudad');
            marcarError('cit-ciudad', 'cit-ciudad-err');
        }
        // Dirección
        if (document.getElementById('cit-direccion').value.trim().length < 10) {
            errores.push('Dirección de Habitación');
            marcarError('cit-direccion', 'cit-direccion-err');
        }

        // Ubicación en el mapa del denunciante (debe estar dentro de Venezuela)
        var citLatEl = document.getElementById('cit-lat');
        var citLngEl = document.getElementById('cit-lng');
        var citLatVal = citLatEl ? parseFloat(citLatEl.value) : NaN;
        var citLngVal = citLngEl ? parseFloat(citLngEl.value) : NaN;
        var citFuera = citLatEl ? citLatEl.dataset.fueraDeVenezuela : '0';

        if (isNaN(citLatVal) || isNaN(citLngVal) || !esCoordenadaEnVenezuela(citLatVal, citLngVal) || citFuera === '1') {
            errores.push('Ubicación en el mapa del denunciante (debe estar dentro del territorio de Venezuela)');
            var errMC = document.getElementById('cit-mapa-err');
            if (errMC) {
                errMC.textContent = 'La ubicación fijada en el mapa está fuera del territorio de Venezuela. Por favor, seleccione un punto dentro del país.';
                errMC.classList.add('visible');
            }
            var contMC = document.getElementById('contenedor-mapa-ciudadano');
            if (contMC) contMC.style.border = '2px solid #ef4444';
        }
    }

    if (numeroPaso === 3) {
        // Al menos un señalado agregado, con tipo elegido y datos completos
        var tarjetasSenalados = document.querySelectorAll('#lista-senalados .senalado-card');
        if (tarjetasSenalados.length === 0) {
            errores.push('Tipo del señalado');
            document.getElementById('senalados-err').classList.add('visible');
        } else {
            var erroresDinamicos = validarBloquesSenaladoDinamicos();
            erroresDinamicos.forEach(function (nombreCampo) {
                errores.push('Datos del señalado: ' + nombreCampo);
            });
            if (erroresDinamicos.length) {
                document.getElementById('senalados-err').classList.add('visible');
            }
        }

        // Ubicación del señalado
        if (document.getElementById('sen-ubicacion').value.trim().length < 5) {
            errores.push('Ubicación del señalado');
            marcarError('sen-ubicacion', 'sen-ubicacion-err');
        }

        // Ubicación en el mapa del señalado (si aplica y el bloque no está oculto)
        var wrapperSen = document.getElementById('contenido-senalado-wrapper');
        if (!wrapperSen || wrapperSen.style.display !== 'none') {
            var senLatEl = document.getElementById('sen-lat');
            var senLngEl = document.getElementById('sen-lng');
            var senLatVal = senLatEl ? parseFloat(senLatEl.value) : NaN;
            var senLngVal = senLngEl ? parseFloat(senLngEl.value) : NaN;
            var senFuera = senLatEl ? senLatEl.dataset.fueraDeVenezuela : '0';

            if (isNaN(senLatVal) || isNaN(senLngVal) || !esCoordenadaEnVenezuela(senLatVal, senLngVal) || senFuera === '1') {
                errores.push('Ubicación en el mapa del señalado (debe estar dentro del territorio de Venezuela)');
                var errMS = document.getElementById('sen-mapa-err');
                if (errMS) {
                    errMS.textContent = 'La ubicación fijada en el mapa para el señalado está fuera del territorio de Venezuela. Por favor, seleccione un punto dentro del país.';
                    errMS.classList.add('visible');
                }
                var contMS = document.getElementById('contenedor-mapa-senalado');
                if (contMS) contMS.style.border = '2px solid #ef4444';
            }
        }

        // Bloque de proyecto consulta popular (si aplica)
        if (document.getElementById('bloque-proyecto-consulta').style.display !== 'none') {
            if (document.getElementById('proy-nombre').value.trim().length < 4) {
                errores.push('Denominación del Proyecto');
                marcarError('proy-nombre', 'proy-nombre-err');
            }
            var valFechaProy = document.getElementById('proy-fecha').value;
            if (!valFechaProy) {
                errores.push('Fecha estimada de aprobación del proyecto');
                var errF = document.getElementById('proy-fecha-err');
                if (errF) errF.textContent = 'Seleccione la fecha estimada de aprobación.';
                marcarError('proy-fecha', 'proy-fecha-err');
            } else {
                var dHoy = new Date();
                var hoy = dHoy.getFullYear() + '-' + String(dHoy.getMonth() + 1).padStart(2, '0') + '-' + String(dHoy.getDate()).padStart(2, '0');
                var dMin = new Date(dHoy);
                dMin.setFullYear(dMin.getFullYear() - 5);
                var minFecha = dMin.getFullYear() + '-' + String(dMin.getMonth() + 1).padStart(2, '0') + '-' + String(dMin.getDate()).padStart(2, '0');

                if (valFechaProy > hoy) {
                    errores.push('Fecha estimada de aprobación del proyecto (no puede ser una fecha futura)');
                    var errF = document.getElementById('proy-fecha-err');
                    if (errF) errF.textContent = 'La fecha estimada de aprobación no puede ser una fecha futura.';
                    marcarError('proy-fecha', 'proy-fecha-err');
                } else if (valFechaProy < minFecha) {
                    errores.push('Fecha estimada de aprobación del proyecto (no puede exceder los 5 años de antigüedad)');
                    var errF = document.getElementById('proy-fecha-err');
                    if (errF) errF.textContent = 'La fecha estimada de aprobación no puede exceder los 5 años de antigüedad.';
                    marcarError('proy-fecha', 'proy-fecha-err');
                }
            }
            if (!/^(?:\d{1,3}(\.\d{3})*|\d+)(,\d{1,2})?$/.test(document.getElementById('proy-monto').value.trim())) {
                errores.push('Monto Estimado del Proyecto (en Bolívares)');
                marcarError('proy-monto', 'proy-monto-err');
            }
            if (document.getElementById('proy-financiador').value.trim().length < 3) {
                errores.push('Ente Financiador');
                marcarError('proy-financiador', 'proy-financiador-err');
            }
            var situr = document.getElementById('proy-situr').value.trim();
            if (situr && msgSitur(situr, true)) {
                errores.push('Código SITUR');
                marcarError('proy-situr', 'proy-situr-err');
            }
        }
    }

    if (numeroPaso === 4) {
        // Narración (mínimo 50 caracteres)
        if (document.getElementById('narracion').value.trim().length < 50) {
            errores.push('Narración de los Hechos (mínimo 50 caracteres)');
            marcarError('narracion', 'narracion-err');
        }
        // ¿Presentada ante otra instancia / organismo? (Solo aplica cuando el trámite es denuncia)
        if (esTramiteDenuncia()) {
            var otraInst = document.querySelector('input[name="otra_instancia"]:checked');
            if (!otraInst) {
                errores.push('Indicar si la situación irregular ya fue denunciada ante otro organismo');
                document.getElementById('otra-inst-err').classList.add('visible');
            } else if (otraInst.value === 'si') {
                if (document.getElementById('cual-instancia').value.trim().length < 3) {
                    errores.push('Nombre del organismo o instancia anterior');
                    marcarError('cual-instancia', 'cual-instancia-err');
                }
            }
        }
    }

    if (numeroPaso === 5) {
        var primerFalta = -1;
        EVIDENCIAS_ITEMS.forEach(function (it, idx) {
            if (!it.opcional && !(archivosPorDocumento[it.valor] || []).length) {
                errores.push(it.etiqueta + ' (obligatorio)');
                if (primerFalta === -1) primerFalta = idx;
            }
        });
        if (primerFalta !== -1) {
            // Si aún no se llegaba a ese documento, pasa a ser el actual; si ya se había pasado, se abre para editarlo
            if (primerFalta >= evidenciaIndiceActual) { evidenciaIndiceActual = primerFalta; evidenciaEditando = null; }
            else evidenciaEditando = primerFalta;
            renderSecuenciaEvidencias();
        }
    }

    // Si hay errores, mostrar el banner y hacer scroll al primer error
    if (errores.length > 0) {
        mostrarBannerError(numeroPaso, errores);
        var primerError = document.querySelector(
            '#paso-' + numeroPaso + ' .form-control.invalid, ' +
            '#paso-' + numeroPaso + ' .form-select.invalid, ' +
            '#paso-' + numeroPaso + ' .form-textarea.invalid, ' +
            '#paso-' + numeroPaso + ' .error-msg.visible'
        );
        if (primerError) primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return false;
    }

    return true;
}


/* ═══════════════════════════════════════════════════════════
   UTILIDADES DE ERRORES
   ═══════════════════════════════════════════════════════════ */

/**
 * Marca un campo como inválido y muestra su mensaje de error.
 * @param {string} campoId - ID del campo de entrada
 * @param {string} errId   - ID del span de error
 */
function marcarError(campoId, errId) {
    var campo = document.getElementById(campoId);
    var err = document.getElementById(errId);
    if (campo) {
        campo.classList.add('invalid');
        var campoVis = document.getElementById(campoId + '-num');
        if (campoVis) campoVis.classList.add('invalid');
    }
    if (err) {
        if (err.dataset.orig) err.textContent = err.dataset.orig;
        err.classList.add('visible');
    }
}


/**
 * Muestra el banner de errores de un paso con la lista de campos.
 * @param {number} numeroPaso
 * @param {string[]} errores - Lista de nombres de campos con error
 */
function mostrarBannerError(numeroPaso, errores) {
    var banner = document.getElementById('err-paso' + numeroPaso);
    var lista = document.getElementById('err-paso' + numeroPaso + '-lista');
    if (!banner) return;
    lista.innerHTML = errores.map(function (e) {
        return '<li>' + e + '</li>';
    }).join('');
    banner.style.display = 'flex';
}


/**
 * Limpia los errores visuales del paso indicado.
 * @param {number} numeroPaso
 */
function limpiarErroresPaso(numeroPaso) {
    var contenedor = document.getElementById('paso-' + numeroPaso);
    if (!contenedor) return;
    contenedor.querySelectorAll('.form-control, .form-select, .form-textarea').forEach(function (el) {
        el.classList.remove('invalid');
    });
    contenedor.querySelectorAll('.error-msg').forEach(function (el) {
        el.classList.remove('visible');
    });
    var banner = document.getElementById('err-paso' + numeroPaso);
    if (banner) banner.style.display = 'none';

    if (numeroPaso === 2) {
        var contMC = document.getElementById('contenedor-mapa-ciudadano');
        var elLatC = document.getElementById('cit-lat');
        var elLngC = document.getElementById('cit-lng');
        if (contMC && elLatC && elLngC) {
            var lC = parseFloat(elLatC.value);
            var gC = parseFloat(elLngC.value);
            if (esCoordenadaEnVenezuela(lC, gC) && elLatC.dataset.fueraDeVenezuela !== '1') {
                contMC.style.border = '1px solid #dce3ec';
            }
        }
    }
    if (numeroPaso === 3) {
        var contMS = document.getElementById('contenedor-mapa-senalado');
        var elLatS = document.getElementById('sen-lat');
        var elLngS = document.getElementById('sen-lng');
        if (contMS && elLatS && elLngS) {
            var lS = parseFloat(elLatS.value);
            var gS = parseFloat(elLngS.value);
            if (esCoordenadaEnVenezuela(lS, gS) && elLatS.dataset.fueraDeVenezuela !== '1') {
                contMS.style.border = '1px solid #dce3ec';
            }
        }
    }
}


/** Limpia todos los errores de todos los pasos */
function limpiarTodosLosErrores() {
    for (var i = 1; i <= TOTAL_PASOS; i++) {
        limpiarErroresPaso(i);
    }
}


/**
 * Compone el nombre completo del denunciante a partir de los
 * cuatro campos separados (primer/segundo nombre y apellido).
 * @returns {string}
 */
function obtenerNombreCompletoCiudadano() {
    var partes = [
        document.getElementById('cit-primer-nombre').value.trim(),
        document.getElementById('cit-segundo-nombre').value.trim(),
        document.getElementById('cit-primer-apellido').value.trim(),
        document.getElementById('cit-segundo-apellido').value.trim()
    ].filter(function (p) { return p.length > 0; });
    return partes.join(' ');
}


/* ═══════════════════════════════════════════════════════════
   EDAD COMPUTADA A PARTIR DE LA FECHA DE NACIMIENTO
   ═══════════════════════════════════════════════════════════ */

/**
 * Calcula la edad en años completos a partir de una fecha (YYYY-MM-DD).
 * @param {string} fechaStr
 * @returns {number|null}
 */
function calcularEdad(fechaStr) {
    if (!fechaStr) return null;
    var nacimiento = new Date(fechaStr + 'T00:00:00');
    if (isNaN(nacimiento.getTime())) return null;
    var hoy = new Date();
    var edad = hoy.getFullYear() - nacimiento.getFullYear();
    var mesDiff = hoy.getMonth() - nacimiento.getMonth();
    if (mesDiff < 0 || (mesDiff === 0 && hoy.getDate() < nacimiento.getDate())) {
        edad--;
    }
    return edad;
}

/**
 * Actualiza el campo (de solo lectura) de edad cuando cambia la
 * fecha de nacimiento.
 * @param {HTMLInputElement} inputFecha
 */
function actualizarEdadComputada(inputFecha) {
    var campoEdad = document.getElementById('cit-edad');
    var avisoMenorEdad = document.getElementById('aviso-menor-edad');
    var edad = calcularEdad(inputFecha.value);

    if (edad === null || edad < 0) {
        campoEdad.value = '';
        if (avisoMenorEdad) avisoMenorEdad.style.display = 'none';
        return;
    }

    campoEdad.value = edad + ' años';
    inputFecha.classList.remove('invalid');
    document.getElementById('cit-fecha-nac-err').classList.remove('visible');

    if (avisoMenorEdad) avisoMenorEdad.style.display = (edad < 18) ? 'flex' : 'none';
}


/* ═══════════════════════════════════════════════════════════
   LÓGICA CONDICIONAL DEL FORMULARIO
   ═══════════════════════════════════════════════════════════ */

/** Indica si el tipo de trámite seleccionado actualmente es denuncia. */
function esTramiteDenuncia() {
    var r = document.querySelector('input[name="tipo_tramite"]:checked');
    return !!(r && r.value === 'denuncia');
}

/** Muestra la pregunta de otro organismo únicamente cuando el trámite es denuncia. */
function actualizarBloqueOtraInstancia() {
    var bloque = document.getElementById('bloque-otra-instancia');
    var campoInstancia = document.getElementById('campo-cual-instancia');
    var esDenuncia = esTramiteDenuncia();
    if (bloque) bloque.style.display = esDenuncia ? 'block' : 'none';
    if (!esDenuncia) {
        document.querySelectorAll('input[name="otra_instancia"]').forEach(function (r) { r.checked = false; });
        var cualEl = document.getElementById('cual-instancia');
        if (cualEl) {
            cualEl.value = '';
            cualEl.classList.remove('invalid');
        }
        if (campoInstancia) campoInstancia.style.display = 'none';
        var errOtra = document.getElementById('otra-inst-err');
        if (errOtra) errOtra.classList.remove('visible');
        var errCual = document.getElementById('cual-instancia-err');
        if (errCual) errCual.classList.remove('visible');
    }
}

/** Muestra el botón y (una primera vez al llegar a Descripción de los hechos) la ventana flotante de Carta de Exposición de Motivos solo en Denuncia. */
function actualizarPanelCartaExposicion(autoAbrir) {
    var esDenuncia = esTramiteDenuncia();
    var panel = document.getElementById('aviso-carta-exposicion-denuncia');
    if (panel) panel.style.display = esDenuncia ? 'flex' : 'none';
    if (esDenuncia && autoAbrir && !window._cartaExposicionMostradaEnPaso4) {
        window._cartaExposicionMostradaEnPaso4 = true;
        if (typeof abrirModalCartaExposicionDenuncia === 'function') {
            abrirModalCartaExposicionDenuncia();
        }
    }
}

/**
 * Reacciona al cambio del tipo de trámite (radio).
 * Muestra u oculta la pregunta de consulta popular.
 * @param {HTMLInputElement} radio
 */
function onTipoTramiteChange(radio) {
    var bloque = document.getElementById('bloque-consulta-popular');
    bloque.style.display = (radio.value === 'denuncia') ? 'block' : 'none';
    window._cartaExposicionMostradaEnPaso4 = false;
    actualizarBloqueOtraInstancia();
    actualizarPanelCartaExposicion(false);
    document.getElementById('tipo-tramite-err').classList.remove('visible');
    radio.closest('.tramite-card').parentElement.querySelectorAll('.tramite-card').forEach(function (c) {
        c.style.borderColor = '';
    });
}


/**
 * Muestra u oculta el campo "¿Ante cuál instancia?".
 * @param {string} valor - 'si' | 'no'
 */
function toggleOtraInstancia(valor) {
    var campoInstancia = document.getElementById('campo-cual-instancia');
    campoInstancia.style.display = (valor === 'si') ? 'block' : 'none';
    document.getElementById('otra-inst-err').classList.remove('visible');
}


/* ═══════════════════════════════════════════════════════════
   LISTA DE SEÑALADOS
   Cada señalado es una tarjeta independiente con una selección
   de checkbox para el tipo (Persona Natural, Jurídica, Consejo
   Comunal, etc.); al marcar un tipo se muestra su formulario
   personalizado correspondiente. Permite agregar tantos
   señalados como sea necesario.
   ═══════════════════════════════════════════════════════════ */

/** Contador incremental para generar ids únicos de tarjeta de señalado. */
var contadorSenalados = 0;

/** Construye el grupo de checkboxes para elegir el tipo de señalado. */
function construirCheckboxesTipoSenalado(idTarjeta) {
    return TIPOS_SENALADO_OPCIONES.map(function (t) {
        return '<label class="check-item">' +
            '<input type="checkbox" name="tipo-senalado-' + idTarjeta + '" value="' + t.valor + '"' +
            ' data-campo="tipo-senalado" onchange="onTipoSenaladoCheckboxChange(this)">' +
            '<label>' + t.etiqueta + '</label>' +
            '</label>';
    }).join('');
}

/** Agrega una nueva tarjeta de señalado vacía a la lista. */
function agregarSenalado() {
    poblarDatalist('dl-instancias', CLAVE_CATALOGO_INSTANCIAS);

    contadorSenalados++;
    var idTarjeta = contadorSenalados;
    var lista = document.getElementById('lista-senalados');

    var tarjeta = document.createElement('div');
    tarjeta.className = 'senalado-card';
    tarjeta.id = 'senalado-card-' + idTarjeta;
    tarjeta.innerHTML =
        '<div class="senalado-card-header">' +
        '  <span class="senalado-card-numero">Señalado</span>' +
        '  <button type="button" onclick="eliminarSenalado(' + idTarjeta + ')" title="Eliminar señalado" class="btn-tabla-eliminar">' +
        '    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' +
        '      <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>' +
        '    </svg>' +
        '  </button>' +
        '</div>' +
        '<div class="form-group">' +
        '  <label class="form-label">Tipo de Señalado <span class="required" style="color:#1565c0;">*</span></label>' +
        '  <div class="check-group" style="flex-wrap:wrap;gap:10px 20px;margin-top:6px;">' +
        construirCheckboxesTipoSenalado(idTarjeta) +
        '  </div>' +
        '  <span class="error-msg" data-campo-err="tipo-senalado">Seleccione el tipo de señalado.</span>' +
        '  <p style="font-size:0.72rem;color:#888;margin:10px 0 0;">' +
        '    Los datos que usted como denunciante puede conocer u observar con facilidad (nombre, cargo, dirección,' +
        '    parroquia, etc.) son obligatorios. Los números de documento, R.I.F. o códigos administrativos son' +
        '    opcionales: la Contraloría Municipal los verifica directamente.' +
        '  </p>' +
        '</div>' +
        '<div class="senalado-card-campos"></div>';

    lista.appendChild(tarjeta);
}

/**
 * Elimina una tarjeta de señalado (se exige mínimo una en la lista).
 * @param {number} idTarjeta
 */
function eliminarSenalado(idTarjeta) {
    var lista = document.getElementById('lista-senalados');
    if (lista.children.length <= 1) return;
    var tarjeta = document.getElementById('senalado-card-' + idTarjeta);
    if (tarjeta) {
        tarjeta.remove();
        if (typeof revalidarCamposClaveOtrosSenalados === 'function') {
            revalidarCamposClaveOtrosSenalados(null);
        }
    }
}

/**
 * Mantiene la selección de tipo de señalado como excluyente (solo un
 * checkbox marcado por tarjeta), limpia el error al marcar alguno, y
 * renderiza el formulario personalizado del tipo elegido.
 * @param {HTMLInputElement} checkbox - input data-campo="tipo-senalado"
 */
function onTipoSenaladoCheckboxChange(checkbox) {
    var tarjeta = checkbox.closest('.senalado-card');
    if (!tarjeta) return;

    if (checkbox.checked) {
        tarjeta.querySelectorAll('[data-campo="tipo-senalado"]').forEach(function (otro) {
            if (otro !== checkbox) otro.checked = false;
        });
    }

    var err = tarjeta.querySelector('.error-msg[data-campo-err="tipo-senalado"]');
    if (err) err.classList.remove('visible');

    var contenedorCampos = tarjeta.querySelector('.senalado-card-campos');
    var marcado = tarjeta.querySelector('[data-campo="tipo-senalado"]:checked');
    contenedorCampos.innerHTML = marcado ? construirHtmlPlantillaSenalado(marcado.value) : '';

    if (typeof revalidarCamposClaveOtrosSenalados === 'function') {
        revalidarCamposClaveOtrosSenalados(null);
    }
}

/**
 * Valida, para cada tarjeta de señalado en #lista-senalados:
 * - que se haya marcado un tipo de señalado (grupo de checkboxes), y
 * - los campos requeridos (.campo-dinamico-req) de su formulario
 *   personalizado ya renderizado.
 * @returns {string[]} nombres de los campos inválidos o vacíos
 */
function validarBloquesSenaladoDinamicos() {
    var errores = [];

    document.querySelectorAll('#lista-senalados .senalado-card').forEach(function (tarjeta) {
        var marcado = tarjeta.querySelector('[data-campo="tipo-senalado"]:checked');
        var err = tarjeta.querySelector('.error-msg[data-campo-err="tipo-senalado"]');
        if (!marcado) {
            errores.push('Tipo de Señalado');
            if (err) err.classList.add('visible');
        } else if (err) {
            err.classList.remove('visible');
        }
    });

    document.querySelectorAll('#lista-senalados .campo-dinamico-req').forEach(function (campo) {
        var valor = (campo.value || '').trim();
        var nombreCampo = campo.dataset.campo || '';
        var valido = valor.length >= 3;

        campo.classList.toggle('valid', valido);
        campo.classList.toggle('invalid', !valido);

        if (!valido) {
            var grupo = campo.closest('.form-group');
            var etiqueta = grupo ? grupo.querySelector('.form-label') : null;
            errores.push(etiqueta ? etiqueta.textContent.replace('*', '').trim() : nombreCampo);
        }
    });

    // Campos opcionales (documento / R.I.F.): solo se validan si fueron llenados
    document.querySelectorAll('#lista-senalados [data-campo]').forEach(function (campo) {
        var msg = mensajeCampoOpcionalSenalado(campo);
        if (msg) {
            campo.classList.add('invalid');
            mostrarEstadoVivo(campo, msg);
            errores.push(msg);
        }
    });

    // Validación cruzada entre señalados: no puede existir el mismo RIF, código SITUR, número de documento
    var tarjetasSen = document.querySelectorAll('#lista-senalados .senalado-card');
    for (var i = 0; i < tarjetasSen.length; i++) {
        var tA = tarjetasSen[i];
        var rifA = obtenerRifDeTarjeta(tA);
        var siturA = obtenerSiturDeTarjeta(tA);
        var docA = obtenerDocDeTarjeta(tA);

        for (var j = i + 1; j < tarjetasSen.length; j++) {
            var tB = tarjetasSen[j];
            var rifB = obtenerRifDeTarjeta(tB);
            var siturB = obtenerSiturDeTarjeta(tB);
            var docB = obtenerDocDeTarjeta(tB);

            if (rifA && rifB && rifA.norm === rifB.norm) {
                var msgR = 'No puede existir el mismo R.I.F. entre señalados (' + rifB.valor + ').';
                rifA.campo.classList.add('invalid');
                mostrarEstadoVivo(rifA.campo, msgR);
                rifB.campo.classList.add('invalid');
                mostrarEstadoVivo(rifB.campo, msgR);
                if (errores.indexOf(msgR) === -1) errores.push(msgR);
            }

            if (siturA && siturB && siturA.norm === siturB.norm) {
                var msgS = 'No puede existir el mismo código SITUR entre señalados (' + siturB.valor + ').';
                siturA.campo.classList.add('invalid');
                mostrarEstadoVivo(siturA.campo, msgS);
                siturB.campo.classList.add('invalid');
                mostrarEstadoVivo(siturB.campo, msgS);
                if (errores.indexOf(msgS) === -1) errores.push(msgS);
            }

            if (docA && docB && docA.norm.length >= 5 && docA.norm === docB.norm && (!docA.tipo || !docB.tipo || docA.tipo === docB.tipo)) {
                var msgD = 'No puede existir el mismo número de documento entre señalados (' + docB.valor + ').';
                docA.campo.classList.add('invalid');
                mostrarEstadoVivo(docA.campo, msgD);
                docB.campo.classList.add('invalid');
                mostrarEstadoVivo(docB.campo, msgD);
                if (errores.indexOf(msgD) === -1) errores.push(msgD);
            }
        }
    }

    // Validación de nombres y apellidos del señalado (solo letras)
    var reSoloLetrasSenalado = /^[a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s,]+$/;
    document.querySelectorAll('#lista-senalados [data-campo="pn-nombres"], #lista-senalados [data-campo="jp-nombres"]').forEach(function (campo) {
        var valor = (campo.value || '').trim();
        if (valor && !reSoloLetrasSenalado.test(valor)) {
            campo.classList.add('invalid');
            campo.classList.remove('valid');
            var grupo = campo.closest('.form-group');
            var err = grupo ? grupo.querySelector('.error-msg[data-campo-err]') : null;
            if (err) {
                err.textContent = 'Solo se permiten letras.';
                err.classList.add('visible');
            }
            errores.push('Apellidos y Nombres del Señalado (solo se permiten letras)');
        }
    });

    document.querySelectorAll('#lista-senalados [data-campo="pj-representante"]').forEach(function (campo) {
        var valor = (campo.value || '').trim();
        if (valor && !reSoloLetrasSenalado.test(valor)) {
            campo.classList.add('invalid');
            campo.classList.remove('valid');
            var grupo = campo.closest('.form-group');
            var err = grupo ? grupo.querySelector('.error-msg[data-campo-err]') : null;
            if (err) {
                err.textContent = 'Solo se permiten letras.';
                err.classList.add('visible');
            }
            errores.push('Representante Legal del Señalado (solo se permiten letras)');
        }
    });

    return errores;
}

/**
 * Obtiene una etiqueta legible (nombre, razón social o identificación)
 * de la primera tarjeta de señalado, para mostrar en el resumen final.
 * @returns {string}
 */
function obtenerEtiquetaPrimerSenalado() {
    var tarjeta = document.querySelector('#lista-senalados .senalado-card');
    if (!tarjeta) return '—';

    var camposNombre = tarjeta.querySelectorAll(
        '[data-campo$="-nombres"], [data-campo$="-nombre"], [data-campo="pj-razon"], [data-campo="ot-nombre"]'
    );
    for (var i = 0; i < camposNombre.length; i++) {
        var valor = camposNombre[i].value.trim();
        if (valor) return valor;
    }

    var marcado = tarjeta.querySelector('[data-campo="tipo-senalado"]:checked');
    if (marcado) {
        var opcion = TIPOS_SENALADO_OPCIONES.find(function (t) { return t.valor === marcado.value; });
        if (opcion) return opcion.etiqueta;
    }

    return '—';
}


/* ═══════════════════════════════════════════════════════════
   GESTIÓN DE ARCHIVOS — SECUENCIA DE EVIDENCIAS POR PARTES
   Los documentos se cargan uno por uno, en el mismo orden en que
   antes aparecían como checkbox. Al completar (o al omitir) un
   documento se habilita el siguiente. Todo el paso es opcional.
   ═══════════════════════════════════════════════════════════ */

/** Documentos de evidencia, en el orden en que se solicitan. */
var EVIDENCIAS_ITEMS = [
    // Documentos obligatorios
    { valor: 'ci_denunciante', etiqueta: 'Imagen de la C.I. del denunciante', opcional: false, tipo: 'imagen',
      nota: 'Adjunte una copia legible de su cédula de identidad (ambas caras) o de su pasaporte vigente. <strong>Formatos admitidos: PDF, PNG, JPG.</strong>',
      ejemplo: 'ci' },
    { valor: 'carta_exposicion', etiqueta: 'Carta de exposición de motivo', opcional: true, tipo: 'imagen',
      nota: 'Carta firmada en la que expone los motivos de su trámite. Puede adjuntarla en PDF, Word o imagen. <strong>Formatos admitidos: PDF, PNG, JPG.</strong>',
      ejemplo: 'testimonio' },
    // Documentos que el denunciante puede omitir
    { valor: 'ci_testigo', etiqueta: 'Imagen de la C.I. del testigo', opcional: true, tipo: 'imagen',
      nota: 'Solo si existe un testigo de los hechos. Copia legible de su cédula de identidad. <strong>Formatos admitidos: PDF, PNG, JPG.</strong>',
      ejemplo: 'ci' },
    { valor: 'fotografias', etiqueta: 'Fotografías', opcional: true, tipo: 'imagen',
      nota: 'Formatos de imagen (JPG, PNG) o PDF. Procure que muestren con claridad los hechos denunciados. <strong>Formatos admitidos: PDF, PNG, JPG.</strong>' },
    { valor: 'video', etiqueta: 'Video', opcional: true, tipo: 'video',
      nota: 'Formatos de video comunes (MP4, AVI, MOV, MKV, WEBM). Máximo 10 MB por archivo. <strong>Solo se permiten archivos de video.</strong>' },
    { valor: 'grabacion_voz', etiqueta: 'Grabación de voz', opcional: true, tipo: 'audio',
      nota: 'Formatos de audio (MP3, WAV, OGG, M4A, AAC). Máximo 10 MB por archivo. <strong>Solo se permiten archivos de audio.</strong>' },
    { valor: 'otros_docs', etiqueta: 'Otros documentos', opcional: true, tipo: 'general',
      nota: 'Cualquier otro anexo que respalde su trámite (PDF, Word, imagen, video o audio).' }
];

/** Índice (0-based) del documento actualmente activo en la secuencia. */
var evidenciaIndiceActual = 0;

/** Índice del documento que se está editando (null si no se edita ninguno). */
var evidenciaEditando = null;

/** Archivos adjuntados por cada tipo de documento: { valor: File[] } */
var archivosPorDocumento = {};

/**
 * Mapeo de tipo de documento → formatos aceptados.
 * Cada entrada define:
 *   accept     – valor para el atributo accept del <input type="file">
 *   extensiones – extensiones válidas (con punto, minúsculas)
 *   mimePrefix – prefijos MIME aceptados (para validación extra)
 *   descripcion – texto legible para el mensaje de error
 */
var ACCEPT_POR_TIPO = {
    imagen: {
        accept: '.pdf,.png,.jpg,.jpeg',
        extensiones: ['.pdf', '.png', '.jpg', '.jpeg'],
        mimePrefix: [],
        descripcion: 'PDF, PNG o JPG/JPEG'
    },
    video: {
        accept: 'video/mp4,video/x-msvideo,video/quicktime,video/x-matroska,video/webm,.mp4,.avi,.mov,.mkv,.webm',
        extensiones: ['.mp4', '.avi', '.mov', '.mkv', '.webm'],
        mimePrefix: ['video/'],
        descripcion: 'video (MP4, AVI, MOV, MKV, WEBM)'
    },
    audio: {
        accept: 'audio/mpeg,audio/wav,audio/ogg,audio/mp4,audio/aac,audio/x-m4a,.mp3,.wav,.ogg,.m4a,.aac',
        extensiones: ['.mp3', '.wav', '.ogg', '.m4a', '.aac'],
        mimePrefix: ['audio/'],
        descripcion: 'audio (MP3, WAV, OGG, M4A, AAC)'
    },
    general: {
        accept: 'image/*,video/*,audio/*,.pdf,.doc,.docx',
        extensiones: null, // null = acepta todo
        mimePrefix: [],
        descripcion: 'imagen, video, audio, PDF o Word'
    }
};

/**
 * Valida si un archivo es del formato permitido para el tipo de documento.
 * @param {File} archivo
 * @param {string} tipoDoc – clave del ACCEPT_POR_TIPO ('imagen','video','audio','general')
 * @returns {boolean}
 */
function validarFormatoArchivo(archivo, tipoDoc) {
    var regla = ACCEPT_POR_TIPO[tipoDoc];
    if (!regla || regla.extensiones === null) return true; // 'general' acepta todo

    var nombre = archivo.name.toLowerCase();
    var ext = nombre.substring(nombre.lastIndexOf('.'));
    var mime = (archivo.type || '').toLowerCase();

    // Verificar por extensión
    if (regla.extensiones.indexOf(ext) !== -1) return true;

    // Verificar por prefijo MIME (útil para video/* o audio/*)
    for (var p = 0; p < regla.mimePrefix.length; p++) {
        if (mime.indexOf(regla.mimePrefix[p]) === 0) return true;
    }

    return false;
}

/** Construye el chip visual de un archivo adjunto a un documento. */
function construirChipArchivoDocumento(valorDoc, indice, archivo) {
    return '<div class="file-chip">' +
        '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' +
        '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>' +
        '<span class="file-chip-name" title="' + archivo.name + '">' + archivo.name + '</span>' +
        ' <span style="color:#8da4c2;flex-shrink:0">(' + (archivo.size / 1024).toFixed(0) + ' KB)</span>' +
        '<button type="button" onclick="eliminarArchivoDocumento(\'' + valorDoc + '\',' + indice + ')" title="Quitar">' +
        '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' +
        '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>' +
        '</div>';
}

/**
 * Dibuja la secuencia de documentos de evidencia en #evidencias-secuencia.
 * El avance (evidenciaIndiceActual) es independiente de la edición
 * (evidenciaEditando): al editar un documento ya cargado, los
 * siguientes conservan su estado y no hay que volver a omitirlos.
 */
function renderSecuenciaEvidencias() {
    var contenedor = document.getElementById('evidencias-secuencia');
    if (!contenedor) return;
    var editando = evidenciaEditando;

    var html = EVIDENCIAS_ITEMS.map(function (item, i) {
        var archivos = archivosPorDocumento[item.valor] || [];
        var estado;
        if (editando !== null) {
            estado = (i === editando) ? 'activo' : (i < evidenciaIndiceActual ? 'completado' : 'pendiente');
        } else {
            estado = i < evidenciaIndiceActual ? 'completado' : (i === evidenciaIndiceActual ? 'activo' : 'pendiente');
        }
        var faltaObligatorio = !item.opcional && archivos.length === 0;

        var numContenido = estado === 'completado'
            ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>'
            : String(i + 1);

        var etiquetaEstado;
        if (estado === 'completado') {
            etiquetaEstado = archivos.length ? archivos.length + ' archivo(s)'
                : (faltaObligatorio ? '<span style="color:#c1121f;">Falta adjuntar</span>' : 'Omitido');
        } else {
            etiquetaEstado = (estado === 'activo') ? (editando !== null ? 'Editando' : 'Documento actual') : 'Pendiente';
        }

        var enlaceEditar = (estado === 'completado' && editando === null)
            ? '<button type="button" class="btn-evidencia-link" onclick="editarDocumentoEvidencia(' + i + ')">Editar</button>'
            : '';

        var marca = item.opcional
            ? '<span class="evidencia-item-tag">Puede omitirlo</span>'
            : '<span class="evidencia-item-tag obligatorio">Obligatorio</span>';

        var tipoTramiteEl = document.querySelector('input[name="tipo_tramite"]:checked');
        var tipoActual = tipoTramiteEl ? tipoTramiteEl.value : '';
        var esNoDenuncia = (tipoActual === 'peticion' || tipoActual === 'sugerencia');

        var etiquetaMostrada = item.etiqueta;
        var notaMostrada = item.nota;

        if (esNoDenuncia) {
            if (item.valor === 'ci_denunciante') {
                etiquetaMostrada = 'Imagen de la C.I. del ciudadano';
                notaMostrada = 'Adjunte una copia legible de su cédula de identidad (ambas caras) o de su pasaporte vigente. <strong>Formatos admitidos: PDF, PNG, JPG.</strong>';
            } else if (item.valor === 'carta_exposicion') {
                notaMostrada = 'Carta firmada en la que expone los motivos de su solicitud. Puede adjuntarla en PDF, Word o imagen. <strong>Formatos admitidos: PDF, PNG, JPG.</strong>';
            } else if (item.valor === 'fotografias') {
                notaMostrada = 'Formatos de imagen (JPG, PNG) o PDF. Procure que muestren con claridad el respaldo de su solicitud. <strong>Formatos admitidos: PDF, PNG, JPG.</strong>';
            } else if (item.valor === 'otros_docs') {
                notaMostrada = 'Cualquier otro anexo que respalde su solicitud (PDF, Word, imagen, video o audio).';
            }
        }

        var cabecera =
            '<div class="evidencia-item-header">' +
            '<span class="evidencia-num">' + numContenido + '</span>' +
            '<span class="evidencia-item-titulo">' + etiquetaMostrada + '</span>' +
            marca +
            '<span class="evidencia-item-estado">' + etiquetaEstado + '</span>' +
            enlaceEditar +
            '</div>';

        var cuerpo = '';
        if (estado === 'activo') {
            var acciones;
            if (editando !== null) {
                acciones = '<button type="button" class="btn-evidencia btn-evidencia-primary" ' + (faltaObligatorio ? 'disabled ' : '') +
                    'onclick="guardarEdicionEvidencia()">' + (faltaObligatorio ? 'Adjunte el documento para guardar' : 'Guardar cambios') + '</button>';
            } else {
                acciones = (evidenciaIndiceActual > 0
                    ? '<button type="button" class="btn-evidencia btn-evidencia-outline" onclick="retrocederDocumentoEvidencia()">Atrás</button>'
                    : '');
                if (archivos.length) {
                    acciones += '<button type="button" class="btn-evidencia btn-evidencia-primary" onclick="avanzarDocumentoEvidencia(\'' + item.valor + '\')">Siguiente documento</button>';
                } else if (item.opcional) {
                    acciones += '<button type="button" class="btn-evidencia btn-evidencia-outline" onclick="avanzarDocumentoEvidencia(\'' + item.valor + '\')">Omitir este documento</button>';
                } else {
                    acciones += '<button type="button" class="btn-evidencia btn-evidencia-outline" disabled>Adjunte el documento para continuar</button>';
                }
            }

            var botonEjemplo = '';
            if (item.ejemplo === 'ci') {
                botonEjemplo =
                    '<div style="margin-top:8px;">' +
                    '<button type="button" class="btn-ejemplo-doc" onclick="abrirModalEjemploDoc(\'ci\')" style="background:#fff;border:1.5px solid #1565c0;color:#0d47a1;border-radius:6px;padding:5px 12px;font-size:0.8rem;font-weight:600;display:inline-flex;align-items:center;gap:6px;cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,0.05);transition:all 0.2s;">' +
                    '<span>Ver formato de ejemplo de C.I.</span>' +
                    '</button>' +
                    '</div>';
            } else if (item.ejemplo === 'testimonio') {
                botonEjemplo =
                    '<div style="margin-top:8px;">' +
                    '<button type="button" class="btn-ejemplo-doc" onclick="abrirModalEjemploDoc(\'testimonio\')" style="background:#fff;border:1.5px solid #1565c0;color:#0d47a1;border-radius:6px;padding:5px 12px;font-size:0.8rem;font-weight:600;display:inline-flex;align-items:center;gap:6px;cursor:pointer;box-shadow:0 1px 3px rgba(0,0,0,0.05);transition:all 0.2s;">' +
                    '<span>Ver formato de ejemplo (con firma y huella)</span>' +
                    '</button>' +
                    '</div>';
            }

            cuerpo =
                '<div class="evidencia-item-cuerpo">' +
                '<div class="nota-info" style="margin-bottom:12px;">' + notaMostrada + botonEjemplo + '</div>' +
                '<div class="file-drop" onclick="document.getElementById(\'archivo-input-' + item.valor + '\').click()" ' +
                'ondragover="event.preventDefault();this.style.borderColor=\'#1565c0\'" ' +
                'ondragleave="this.style.borderColor=\'\'" ' +
                'ondrop="manejarDropArchivosDocumento(event,\'' + item.valor + '\')">' +
                '<div class="file-drop-icon">' +
                '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">' +
                '<polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/>' +
                '<path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/></svg>' +
                '</div>' +
                '<p><strong>Haga clic o arrastre el archivo aquí</strong><br>Máx. 10 MB por archivo</p>' +
                '<input type="file" id="archivo-input-' + item.valor + '" multiple accept="' + (ACCEPT_POR_TIPO[item.tipo] || ACCEPT_POR_TIPO.general).accept + '" ' +
                'onchange="agregarArchivosDocumento(\'' + item.valor + '\', this.files)" style="display:none;">' +
                '</div>' +
                '<span class="error-msg" id="archivo-err-' + item.valor + '" style="display:none;margin-top:6px;"></span>' +
                '<div class="file-list" id="archivos-lista-' + item.valor + '">' +
                archivos.map(function (archivo, idx) { return construirChipArchivoDocumento(item.valor, idx, archivo); }).join('') +
                '</div>' +
                '<div class="evidencia-item-acciones">' + acciones + '</div>' +
                '</div>';
        }

        return '<div class="evidencia-item ' + estado + '">' + cabecera + cuerpo + '</div>';
    }).join('');

    if (editando === null && evidenciaIndiceActual >= EVIDENCIAS_ITEMS.length) {
        html += '<p style="font-size:0.8rem;color:#1565c0;font-weight:600;margin-top:14px;">' +
            'Revisó todos los documentos. Puede continuar, o pulsar "Editar" en cualquiera para modificarlo.</p>';
    }
    contenedor.innerHTML = html;
}

/**
 * Valida (máx. 10 MB) y agrega archivos al documento indicado.
 * @param {string} valorDoc
 * @param {FileList} archivos
 */
function agregarArchivosDocumento(valorDoc, archivos) {
    var MAX_MB = 10 * 1024 * 1024; // 10 MB
    var grandes = [];
    var formatoInvalido = [];
    if (!archivosPorDocumento[valorDoc]) archivosPorDocumento[valorDoc] = [];

    // Buscar el tipo del documento en EVIDENCIAS_ITEMS
    var itemDoc = EVIDENCIAS_ITEMS.find(function (it) { return it.valor === valorDoc; });
    var tipoDoc = itemDoc ? (itemDoc.tipo || 'general') : 'general';

    Array.from(archivos).forEach(function (archivo) {
        // Validar formato ANTES del tamaño
        if (!validarFormatoArchivo(archivo, tipoDoc)) {
            formatoInvalido.push(archivo.name);
            return;
        }
        if (archivo.size > MAX_MB) { grandes.push(archivo.name); return; }
        archivosPorDocumento[valorDoc].push(archivo);
    });

    renderSecuenciaEvidencias();

    var errEl = document.getElementById('archivo-err-' + valorDoc);
    if (errEl) {
        var mensajes = [];
        if (formatoInvalido.length) {
            var regla = ACCEPT_POR_TIPO[tipoDoc] || ACCEPT_POR_TIPO.general;
            mensajes.push('Formato no permitido (' + formatoInvalido.join(', ') + '). Solo se admite: ' + regla.descripcion + '.');
        }
        if (grandes.length) {
            mensajes.push('Archivo(s) demasiado grande(s) (máx. 10 MB): ' + grandes.join(', '));
        }
        if (mensajes.length) {
            errEl.textContent = mensajes.join(' | ');
            errEl.style.display = 'block';
        } else {
            errEl.style.display = 'none';
        }
    }
}

/** Maneja el drop de archivos sobre la zona de carga de un documento. */
function manejarDropArchivosDocumento(evento, valorDoc) {
    evento.preventDefault();
    evento.currentTarget.style.borderColor = '';
    if (evento.dataTransfer && evento.dataTransfer.files) {
        agregarArchivosDocumento(valorDoc, evento.dataTransfer.files);
    }
}

/** Abre el modal con el formato de ejemplo digitalizado (C.I. o Testimonio con firma y huella). */
function abrirModalEjemploDoc(tipo) {
    var modalEl = document.getElementById('modalEjemploDocumento');
    if (!modalEl) return;

    var secCi = document.getElementById('ejemplo-doc-ci');
    var secTestimonio = document.getElementById('ejemplo-doc-testimonio');
    var tituloEl = document.getElementById('modalEjemploTitulo');

    if (tipo === 'ci') {
        if (secCi) secCi.style.display = 'block';
        if (secTestimonio) secTestimonio.style.display = 'none';
        if (tituloEl) tituloEl.textContent = 'Ejemplo de Documento: Cédula de Identidad Digitalizada';
    } else {
        if (secCi) secCi.style.display = 'none';
        if (secTestimonio) secTestimonio.style.display = 'block';
        if (tituloEl) tituloEl.textContent = 'Ejemplo de Formato: Testimonio con Firma y Huella Dactilar';
    }

    if (window.bootstrap && window.bootstrap.Modal) {
        var m = window.bootstrap.Modal.getInstance(modalEl) || new window.bootstrap.Modal(modalEl);
        m.show();
    } else {
        modalEl.classList.add('show');
        modalEl.style.display = 'block';
        document.body.classList.add('modal-open');
    }
}

/** Quita un archivo adjunto de un documento específico. */
function eliminarArchivoDocumento(valorDoc, indice) {
    if (archivosPorDocumento[valorDoc]) archivosPorDocumento[valorDoc].splice(indice, 1);
    renderSecuenciaEvidencias();
}

/** Avanza al siguiente documento de la secuencia (o cierra la edición). */
function avanzarDocumentoEvidencia(valorDoc) {
    var indice = EVIDENCIAS_ITEMS.findIndex(function (it) { return it.valor === valorDoc; });
    if (evidenciaEditando !== null) evidenciaEditando = null;
    else if (indice === evidenciaIndiceActual) evidenciaIndiceActual = indice + 1;
    renderSecuenciaEvidencias();
}

/** "Atrás": abre el documento anterior para editarlo sin perder el avance. */
function retrocederDocumentoEvidencia() {
    if (evidenciaIndiceActual > 0) evidenciaEditando = evidenciaIndiceActual - 1;
    renderSecuenciaEvidencias();
}

/** Abre un documento ya completado (u omitido) para editarlo; los demás conservan su estado. */
function editarDocumentoEvidencia(indice) {
    evidenciaEditando = indice;
    renderSecuenciaEvidencias();
}

/** Guarda los cambios del documento editado y regresa al punto donde se estaba. */
function guardarEdicionEvidencia() {
    evidenciaEditando = null;
    renderSecuenciaEvidencias();
}


/* ═══════════════════════════════════════════════════════════
   CONTADOR DE CARACTERES — NARRACIÓN
   ═══════════════════════════════════════════════════════════ */

/**
 * Actualiza el contador de caracteres de la narración.
 * Aplica clases de advertencia al acercarse o superar el límite.
 * @param {HTMLTextAreaElement} textarea
 */
function actualizarContadorNarracion(textarea) {
    var n = textarea.value.length;
    var MAX = 20000;
    var contador = document.getElementById('narracion-contador');
    contador.textContent = n + ' / ' + MAX + ' caracteres';
    contador.className = 'contador-chars' + (n > MAX ? ' excedido' : n > MAX * 0.85 ? ' advertencia' : '');

    // Limpiar error si se alcanza el mínimo
    if (n >= 50) {
        textarea.classList.remove('invalid');
        document.getElementById('narracion-err').classList.remove('visible');
    }
}


/* ═══════════════════════════════════════════════════════════
   RESUMEN — PASO 5
   Puebla los campos de revisión con los datos ingresados
   ═══════════════════════════════════════════════════════════ */

/**
 * Recoge los datos de todos los pasos y los muestra
 * en la pantalla de revisión (Paso 5).
 */
function poblarResumen() {
    var tipoTramiteEl = document.querySelector('input[name="tipo_tramite"]:checked');
    var tipoTramiteVal = tipoTramiteEl
        ? tipoTramiteEl.value.charAt(0).toUpperCase() + tipoTramiteEl.value.slice(1)
        : '—';

    var labelTipo = tipoFormulario === 'poder-popular'
        ? 'Poder Popular'
        : 'General';

    document.getElementById('res-tipo-tramite').textContent =
        tipoTramiteVal + ' (' + labelTipo + ')';

    document.getElementById('res-fecha').textContent =
        new Date().toLocaleDateString('es-VE', { day: '2-digit', month: 'long', year: 'numeric' });

    document.getElementById('res-nombres').textContent =
        obtenerNombreCompletoCiudadano() || '—';

    document.getElementById('res-cedula').textContent =
        (document.getElementById('cit-tipo-doc').value || '') + ' ' +
        (document.getElementById('cit-nro-doc').value || '');

    document.getElementById('res-correo').textContent =
        document.getElementById('cit-correo').value || '—';

    var telfCod = document.getElementById('cit-telf-cel-cod').value;
    var telfNum = document.getElementById('cit-telf-cel-num').value;
    document.getElementById('res-telf').textContent =
        (telfCod && telfNum) ? (telfCod + '-' + telfNum) : '—';

    // Señalado: identificación principal de la primera tarjeta de la lista

    // Narración (primeros 3000 caracteres con botón Mostrar más si excede)
    var narracion = document.getElementById('narracion').value.trim();
    if (typeof window.renderTextoConMostrarMas === 'function') {
        window.renderTextoConMostrarMas('res-hechos', narracion || '—', 3000);
    } else {
        document.getElementById('res-hechos').textContent =
            narracion.length > 3000 ? narracion.substring(0, 3000) + '...' : narracion || '—';
    }

    // Señalados (todos), ubicación y proyecto
    var lineas = obtenerLineasSenalados();
    document.getElementById('res-senalado').textContent = lineas.length ? lineas.join('\n') : '—';
    document.getElementById('res-sen-ubicacion').textContent =
        document.getElementById('sen-ubicacion').value.trim() || '—';

    var esConsulta = document.querySelector('input[name="es_consulta"]:checked');
    var bloqueProy = document.getElementById('res-bloque-proyecto');
    if (tipoTramiteEl && tipoTramiteEl.value === 'denuncia' && esConsulta && esConsulta.value === 'si') {
        bloqueProy.style.display = '';
        var valMontoRes = document.getElementById('proy-monto').value.trim();
        if (valMontoRes && !valMontoRes.includes(',')) valMontoRes += ',00';
        document.getElementById('res-proyecto').textContent =
            'Denominación: ' + (document.getElementById('proy-nombre').value.trim() || '—') + '\n' +
            'Fecha estimada de aprobación: ' + (document.getElementById('proy-fecha').value || '—') + '\n' +
            'Monto: Bs. ' + (valMontoRes || '—') + '\n' +
            'Ente financiador: ' + (document.getElementById('proy-financiador').value.trim() || '—') +
            (document.getElementById('proy-situr').value.trim() ? '\nCódigo SITUR: ' + document.getElementById('proy-situr').value.trim() : '');
    } else {
        bloqueProy.style.display = 'none';
    }

    var bloqueOtraRes = document.getElementById('res-bloque-otra-instancia');
    if (esTramiteDenuncia()) {
        if (bloqueOtraRes) bloqueOtraRes.style.display = '';
        var otra = document.querySelector('input[name="otra_instancia"]:checked');
        var textoOtra = '—';
        if (otra) {
            if (otra.value === 'si') {
                textoOtra = 'Sí — ' + (document.getElementById('cual-instancia').value.trim() || 'organismo no especificado');
            } else {
                textoOtra = 'No';
            }
        }
        document.getElementById('res-otra-instancia').textContent = textoOtra;
    } else {
        if (bloqueOtraRes) bloqueOtraRes.style.display = 'none';
        document.getElementById('res-otra-instancia').textContent = '—';
    }

    // Las tarjetas de señalado y evidencias solo aplican a ciertos trámites
    document.getElementById('rev-card-senalado').style.display = pasoAplica(3) ? '' : 'none';
    document.getElementById('rev-card-evidencias').style.display = pasoAplica(5) ? '' : 'none';

    // Mostrar botón de PDF
    // botón "Guardar como PDF" eliminado del paso 6
}


/* ═══════════════════════════════════════════════════════════
   ENVÍO FINAL
   ═══════════════════════════════════════════════════════════ */

/**
 * Valida la declaración jurada y procesa el envío de la solicitud.
 * Genera el número de expediente y muestra la confirmación.
 */
function enviarSolicitud() {
    var acepta = document.getElementById('acepta-declaracion');
    var errDecl = document.getElementById('acepta-decl-err');

    if (!acepta.checked) {
        errDecl.classList.add('visible');
        acepta.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }
    errDecl.classList.remove('visible');

    // Guardar los señalados en el padrón local, para autocompletar
    // denuncias futuras contra el mismo señalado (por R.I.F.).
    guardarSenaladosEnPadron();

    // Generar número de expediente único (formato del manual: CMP-DAC-D-01-AA-CCC)
    var anio = String(new Date().getFullYear()).slice(-2);
    var correlativo = String(Math.floor(Math.random() * 900) + 100);
    var nroExpediente = 'CMP-DAC-D-01-' + anio + '-' + correlativo;

    // Mostrar en pantalla de confirmación
    document.getElementById('nro-expediente-display').textContent = nroExpediente;
    var confCorreo = document.getElementById('conf-correo');
    if (confCorreo) confCorreo.textContent = document.getElementById('cit-correo').value || '—';
    var confFecha = document.getElementById('conf-fecha');
    if (confFecha) confFecha.textContent = new Date().toLocaleString('es-VE');

    // Ocultar wizard, mostrar confirmación
    document.getElementById('barra-progreso').style.display = 'none';
    for (var i = 1; i <= TOTAL_PASOS; i++) {
        var paso = document.getElementById('paso-' + i);
        if (paso) paso.style.display = 'none';
    }
    var btnVolver = document.querySelector('#vista-wizard > .form-back-btn');
    if (btnVolver) btnVolver.style.display = 'none';
    document.getElementById('vista-confirmacion').style.display = 'block';

    document.getElementById('denuncias').scrollIntoView({ behavior: 'smooth', block: 'start' });
}


/* ═══════════════════════════════════════════════════════════
   PDF / IMPRESIÓN
   Usa window.print() con los estilos @media print del CSS
   ═══════════════════════════════════════════════════════════ */

/**
 * Abre el diálogo de impresión del navegador.
 * Los estilos @media print de denuncias1.css se encargan
 * del formato institucional del documento impreso.
 */
function generarPDF() {
    window.print();
}


/** Imprime el comprobante de confirmación */
function imprimirComprobante() {
    window.print();
}


/* ═══════════════════════════════════════════════════════════
   NUEVA SOLICITUD — RESETEAR EL FORMULARIO
   ═══════════════════════════════════════════════════════════ */

/**
 * Reinicia completamente el wizard para registrar una nueva solicitud.
 * Limpia todos los campos y vuelve a la vista de selección.
 */
function nuevaSolicitud() {
    // Limpiar todos los campos de texto, select y textarea
    document.querySelectorAll(
        '#vista-wizard input[type="text"], #vista-wizard input[type="email"],' +
        '#vista-wizard input[type="tel"], #vista-wizard input[type="number"],' +
        '#vista-wizard input[type="date"], #vista-wizard textarea'
    ).forEach(function (el) {
        el.value = '';
        el.classList.remove('valid', 'invalid');
    });

    document.querySelectorAll('#vista-wizard select').forEach(function (el) {
        el.selectedIndex = 0;
        el.classList.remove('valid', 'invalid');
    });

    document.querySelectorAll('#vista-wizard input[type="checkbox"], #vista-wizard input[type="radio"]').forEach(function (el) {
        el.checked = false;
    });

    // Resetear los campos de geografía a su valor inicial
    if (typeof inicializarGeografiaVenezuela === 'function') {
        inicializarGeografiaVenezuela();
    } else {
        var ciudad = document.getElementById('cit-ciudad');
        if (ciudad) ciudad.value = 'Acarigua';
        var municipio = document.getElementById('cit-municipio');
        if (municipio) municipio.value = 'Páez';
    }

    // Restaurar visibilidad de bloques condicionales
    document.getElementById('bloque-consulta-popular').style.display = 'none';
    window._cartaExposicionMostradaEnPaso4 = false;
    actualizarBloqueOtraInstancia();
    actualizarPanelCartaExposicion(false);
    document.getElementById('campo-cual-instancia').style.display = 'none';
    document.getElementById('bloque-proyecto-consulta').style.display = 'none';
    var avisoMenorEdadReset = document.getElementById('aviso-menor-edad');
    if (avisoMenorEdadReset) avisoMenorEdadReset.style.display = 'none';

    // Limpiar lista de señalados y dejar una tarjeta vacía
    document.getElementById('lista-senalados').innerHTML = '';
    contadorSenalados = 0;
    agregarSenalado();

    // Reiniciar la secuencia de evidencias (subida de documentos por partes)
    evidenciaIndiceActual = 0;
    evidenciaEditando = null;
    archivosPorDocumento = {};
    renderSecuenciaEvidencias();

    // Resetear contador de narración
    document.getElementById('narracion-contador').textContent = '0 / 20000 caracteres';
    document.getElementById('narracion-contador').className = 'contador-chars';

    // Mostrar de nuevo el botón volver
    var btnVolverNuevo = document.querySelector('#vista-wizard > .form-back-btn');
    if (btnVolverNuevo) btnVolverNuevo.style.display = '';

    // Ocultar confirmación
    document.getElementById('vista-confirmacion').style.display = 'none';

    // Volver a la selección
    volverSeleccion();
}


/* ═══════════════════════════════════════════════════════════
   VALIDACIÓN EN TIEMPO REAL
   Muestra los mismos avisos que ya existen al pulsar "Continuar",
   pero de inmediato: mientras se escribe (solo si hay un error de
   formato) y al salir del campo (también si está vacío y es
   obligatorio). Se aplica a todos los pasos del formulario.
   ═══════════════════════════════════════════════════════════ */

var RE_RIF = /^[JGVECjgvec]-?\d{8,9}-?\d?$/;
var RE_DOC_SENALADO = /^\d{5,10}$/;
// SITUR (Ministerio de las Comunas): comuna C-URB-2014-11-0001, circuito CEC-POR-015 / CEC-ZU-205, consejo comunal o territorial 18-04-0001.
var RE_SITUR = /^(?:C-(?:MIX|RUR|URB)-(?:19|20)\d{2}-(?:0[1-9]|1[0-2])-\d{4}|CC-(?:MIX|RUR|URB)-(?:19|20)\d{2}-\d{2,4}-\d{4}|CEC-[A-Z]{2,3}-\d{3,4}|(?:0[1-9]|1\d|2[0-5])-(?:0[1-9]|[1-9]\d)(?:-\d{2,4}){1,3})$/;
function msgSitur(v) {
    return !RE_SITUR.test(v.trim().toUpperCase()) ? 'Código SITUR no válido. Ej.: C-URB-2014-11-0001, CEC-POR-015 o 18-04-0001' : '';
}

/* ── Asistentes para selector de formato SITUR (Opción B) ── */
function formatearCuerpoComuna(val) {
    var nums = (val || '').replace(/\D/g, '');
    if (nums.length <= 4) return nums;
    if (nums.length <= 6) return nums.substring(0, 4) + '-' + nums.substring(4);
    return nums.substring(0, 4) + '-' + nums.substring(4, 6) + '-' + nums.substring(6, 10);
}

function actualizarPrefijoSitur(baseId) {
    var sel = document.getElementById(baseId + '-tipo');
    var inp = document.getElementById(baseId + '-num');
    var guia = document.getElementById(baseId + '-guia');
    if (!sel || !inp) return;

    var tipo = sel.value;
    if (tipo === 'C-URB-' || tipo === 'C-RUR-' || tipo === 'C-MIX-') {
        inp.placeholder = 'AAAA-MM-XXXX (ej. 2014-11-0001)';
        inp.maxLength = 12;
        if (guia) guia.textContent = 'Ingrese Año, Mes y Correlativo (ej. 2014-11-0001). Los guiones se insertan solos.';
    } else if (tipo === 'CEC-POR-') {
        inp.placeholder = '015 (3 o 4 dígitos)';
        inp.maxLength = 4;
        if (guia) guia.textContent = 'Ingrese el número del Circuito Comunal en Portuguesa (ej. 015).';
    } else if (tipo === 'CEC-') {
        inp.placeholder = 'EDO-XXX (ej. ZU-205)';
        inp.maxLength = 8;
        if (guia) guia.textContent = 'Ingrese el código de estado y número de circuito (ej. ZU-205).';
    } else if (tipo === '18-04-') {
        inp.placeholder = '0001 (Correlativo)';
        inp.maxLength = 10;
        if (guia) guia.textContent = 'Ingrese el correlativo del registro territorial en Páez (ej. 0001).';
    } else if (tipo === 'OTRO') {
        inp.placeholder = 'CÓDIGO COMPLETO (ej. C-URB-2014-11-0001)';
        inp.maxLength = 35;
        if (guia) guia.textContent = 'Escriba o pegue el código SITUR completo tal como aparece en su certificado.';
    } else {
        inp.placeholder = 'Seleccione formato o escriba...';
        inp.maxLength = 35;
        if (guia) guia.textContent = 'Elija el formato e ingrese solo los números correspondientes.';
    }

    manejarEntradaSitur(baseId);
}

function manejarEntradaSitur(baseId) {
    var sel = document.getElementById(baseId + '-tipo');
    var inp = document.getElementById(baseId + '-num');
    var hidden = document.getElementById(baseId);
    if (!inp || !hidden) return;

    var raw = inp.value.trim().toUpperCase();

    // Detección automática al pegar o escribir código completo
    if (/^C-(?:URB|RUR|MIX)-/i.test(raw)) {
        var pref = raw.substring(0, 6).toUpperCase();
        if (sel) sel.value = pref;
        var resto = raw.substring(6);
        inp.value = formatearCuerpoComuna(resto);
    } else if (/^CEC-POR-/i.test(raw)) {
        if (sel) sel.value = 'CEC-POR-';
        inp.value = raw.substring(8).replace(/\D/g, '').substring(0, 4);
    } else if (/^CEC-[A-Z]{2,3}-\d+/i.test(raw)) {
        if (sel) sel.value = 'CEC-';
        inp.value = raw.substring(4);
    } else if (/^18-04-/i.test(raw)) {
        if (sel) sel.value = '18-04-';
        inp.value = raw.substring(6);
    }

    var tipo = sel ? sel.value : '';
    var valInp = inp.value.toUpperCase();

    if (tipo === 'C-URB-' || tipo === 'C-RUR-' || tipo === 'C-MIX-') {
        valInp = formatearCuerpoComuna(valInp);
        inp.value = valInp;
        hidden.value = valInp ? (tipo + valInp) : '';
    } else if (tipo === 'CEC-POR-') {
        valInp = valInp.replace(/\D/g, '').substring(0, 4);
        inp.value = valInp;
        hidden.value = valInp ? (tipo + valInp) : '';
    } else if (tipo === '18-04-' || tipo === 'CEC-') {
        inp.value = valInp;
        hidden.value = valInp ? (tipo + valInp) : '';
    } else {
        hidden.value = valInp;
    }

    hidden.dispatchEvent(new Event('input', { bubbles: true }));
}

function validarSiturAlSalir(baseId) {
    var hidden = document.getElementById(baseId);
    if (hidden && typeof validarCampoVivo === 'function') {
        validarCampoVivo(hidden, true);
    }
}

function actualizarSiturDinamico(sel) {
    var grupo = sel.closest('.form-group');
    if (!grupo) return;
    var inp = grupo.querySelector('.situr-num-dinamico');
    if (inp) manejarSiturDinamico(inp);
}

function manejarSiturDinamico(inp) {
    var grupo = inp.closest('.form-group');
    if (!grupo) return;
    var sel = grupo.querySelector('.situr-tipo-dinamico');
    var hidden = grupo.querySelector('[data-campo="cm-situr"], [data-campo="cc-situr"]');
    if (!hidden) return;

    var raw = inp.value.trim().toUpperCase();

    // Detección automática al pegar
    if (/^C-(?:URB|RUR|MIX)-/i.test(raw)) {
        var pref = raw.substring(0, 6).toUpperCase();
        if (sel) sel.value = pref;
        var resto = raw.substring(6);
        inp.value = formatearCuerpoComuna(resto);
    } else if (/^18-04-/i.test(raw)) {
        if (sel) sel.value = '18-04-';
        inp.value = raw.substring(6);
    } else if (/^CC-(?:URB|RUR)-/i.test(raw)) {
        var prefCc = raw.substring(0, 7).toUpperCase();
        if (sel) sel.value = prefCc;
        inp.value = raw.substring(7);
    }

    var tipo = sel ? sel.value : '';
    var valInp = inp.value.toUpperCase();

    if (tipo === 'C-URB-' || tipo === 'C-RUR-' || tipo === 'C-MIX-') {
        valInp = formatearCuerpoComuna(valInp);
        inp.value = valInp;
        hidden.value = valInp ? (tipo + valInp) : '';
    } else if (tipo === '18-04-' || tipo === 'CC-URB-' || tipo === 'CC-RUR-') {
        inp.value = valInp;
        hidden.value = valInp ? (tipo + valInp) : '';
    } else {
        hidden.value = valInp;
    }

    hidden.dispatchEvent(new Event('input', { bubbles: true }));
}

function msgMinimo(n) {
    return function (v, final) {
        return (final && v.length < n) ? 'Debe tener al menos ' + n + ' caracteres.' : '';
    };
}

/**
 * Reglas por id de campo. req: obligatorio; check(v, final): devuelve un mensaje si hay error.
 * "final" es true al salir del campo o al cambiar el valor: ahí se exige que esté completo.
 * Mientras se escribe solo se avisan los caracteres que no corresponden (p. ej. letras en la cédula).
 */
var REGLAS_VIVO = {
    'cit-tipo-doc': { req: true },
    'cit-nro-doc': {
        req: true,
        check: function (v, final) {
            if (/\D/.test(v)) return 'Solo se permiten números, sin letras, puntos ni guiones.';
            if (final && v.length < 5) return 'El documento debe tener entre 5 y 10 dígitos.';
            return '';
        }
    },
    'cit-primer-nombre': { req: true, check: msgMinimo(2) },
    'cit-primer-apellido': { req: true, check: msgMinimo(2) },
    'cit-sexo': { req: true },
    'cit-fecha-nac': {
        req: true,
        check: function (v) {
            var edad = calcularEdad(v);
            if (edad === null || edad < 1 || edad > 120) return 'La fecha de nacimiento no es válida.';
            if (edad < 18) return 'Debe ser mayor de edad (18 años cumplidos).';
            return '';
        }
    },
    'cit-ecivil': { req: true },
    'cit-correo': {
        req: true,
        check: function (v, final) {
            if (/\s/.test(v)) return 'El correo no puede contener espacios.';
            if (!final) {
                var atIdx = v.indexOf('@');
                if (atIdx !== -1 && v.indexOf('.', atIdx) !== -1) {
                    var dom = v.slice(atIdx + 1).toLowerCase().trim();
                    if (dom && dom !== 'gmail.com' && !'gmail.com'.startsWith(dom)) {
                        return 'Por ley, el correo a utilizar debe ser Gmail (@gmail.com).';
                    }
                }
                return '';
            }
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Ingrese un correo válido. Ej.: ejemplo@gmail.com';
            if (!validarDominioCorreo(v)) return 'Por ley, el correo a utilizar debe ser Gmail (@gmail.com).';
            return '';
        }
    },
    'cit-correo2': {
        req: true,
        check: function (v, final) {
            if (!final) return '';
            return v !== document.getElementById('cit-correo').value.trim() ? 'Los correos no coinciden.' : '';
        }
    },
    'cit-telf-cel-num': {
        check: function (v, final) {
            if (/\D/.test(v)) return 'Solo se permiten números (7 dígitos).';
            if (!final) return '';
            if (v.length !== 7) return 'El número debe tener 7 dígitos.';
            if (!document.getElementById('cit-telf-cel-cod').value) return 'Seleccione el código de operadora.';
            return '';
        }
    },
    'cit-telf-hab-num': {
        check: function (v, final) {
            if (/\D/.test(v)) return 'Solo se permiten números (7 dígitos).';
            if (!final) return '';
            if (v.length !== 7) return 'El número debe tener 7 dígitos.';
            if (!document.getElementById('cit-telf-hab-cod').value) return 'Seleccione el código de área.';
            return '';
        }
    },
    'cit-telf-trab-num': {
        check: function (v, final) {
            if (/\D/.test(v)) return 'Solo se permiten números (7 dígitos).';
            if (!final) return '';
            if (v.length !== 7) return 'El número debe tener 7 dígitos.';
            if (!document.getElementById('cit-telf-trab-cod').value) return 'Seleccione el código de área.';
            return '';
        }
    },
    'cit-parroquia': { req: true },
    'cit-municipio': { req: true },
    'cit-ciudad': { req: true },
    'cit-direccion': { req: true, check: msgMinimo(10) },
    'sen-ubicacion': { req: true, check: msgMinimo(5) },
    'proy-nombre': { req: true, check: msgMinimo(4) },
    'proy-fecha': {
        req: true,
        check: function (v) {
            if (!v) return 'Seleccione la fecha estimada de aprobación.';
            var dHoy = new Date();
            var hoy = dHoy.getFullYear() + '-' + String(dHoy.getMonth() + 1).padStart(2, '0') + '-' + String(dHoy.getDate()).padStart(2, '0');
            var dMin = new Date(dHoy);
            dMin.setFullYear(dMin.getFullYear() - 5);
            var minFecha = dMin.getFullYear() + '-' + String(dMin.getMonth() + 1).padStart(2, '0') + '-' + String(dMin.getDate()).padStart(2, '0');

            if (v > hoy) return 'La fecha estimada de aprobación no puede ser una fecha futura.';
            if (v < minFecha) return 'La fecha estimada de aprobación no puede exceder los 5 años de antigüedad.';
            return '';
        }
    },
    'proy-monto': {
        req: true,
        check: function (v, final) {
            if (/[^\d.,]/.test(v)) return 'Solo se permiten números en formato Bolívares (Bs.). Ej.: 500.000,00';
            if (final && !/^(?:\d{1,3}(\.\d{3})*|\d+)(,\d{1,2})?$/.test(v)) return 'Ingrese un monto válido en Bolívares (Bs.). Ej.: 500.000,00';
            return '';
        }
    },
    'proy-financiador': { req: true, check: msgMinimo(3) },
    'proy-situr': { check: msgSitur },
    'narracion': {
        req: true,
        check: function (v, final) {
            return (final && v.length < 50) ? 'La narración debe tener al menos 50 caracteres.' : '';
        }
    },
    'cual-instancia': { req: true, check: msgMinimo(3) }
};

function normalizarRifSenalado(rif) {
    return (rif || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
}

function normalizarSiturSenalado(situr) {
    return (situr || '').trim().toUpperCase();
}

function normalizarDocSenalado(doc) {
    return (doc || '').replace(/\D/g, '');
}

function obtenerRifDeTarjeta(tarjeta) {
    if (!tarjeta) return null;
    var cPj = tarjeta.querySelector('[data-campo="pj-rif"]');
    if (cPj && cPj.value.trim() && RE_RIF.test(cPj.value.trim())) return { campo: cPj, valor: cPj.value.trim(), norm: normalizarRifSenalado(cPj.value.trim()) };
    var cOe = tarjeta.querySelector('[data-campo="oe-rif"]');
    if (cOe && cOe.value.trim() && RE_RIF.test(cOe.value.trim())) return { campo: cOe, valor: cOe.value.trim(), norm: normalizarRifSenalado(cOe.value.trim()) };
    var cCc = tarjeta.querySelector('[data-campo="cc-rif"]');
    if (cCc && cCc.value.trim() && RE_RIF.test(cCc.value.trim())) return { campo: cCc, valor: cCc.value.trim(), norm: normalizarRifSenalado(cCc.value.trim()) };
    var cOt = tarjeta.querySelector('[data-campo="ot-documento"]');
    if (cOt && cOt.value.trim() && RE_RIF.test(cOt.value.trim())) {
        return { campo: cOt, valor: cOt.value.trim(), norm: normalizarRifSenalado(cOt.value.trim()) };
    }
    return null;
}

function obtenerSiturDeTarjeta(tarjeta) {
    if (!tarjeta) return null;
    var cCm = tarjeta.querySelector('[data-campo="cm-situr"]');
    if (cCm && cCm.value.trim() && !msgSitur(cCm.value.trim())) return { campo: cCm, valor: cCm.value.trim(), norm: normalizarSiturSenalado(cCm.value.trim()) };
    var cCc = tarjeta.querySelector('[data-campo="cc-situr"]');
    if (cCc && cCc.value.trim() && !msgSitur(cCc.value.trim())) return { campo: cCc, valor: cCc.value.trim(), norm: normalizarSiturSenalado(cCc.value.trim()) };
    return null;
}

function obtenerDocDeTarjeta(tarjeta) {
    if (!tarjeta) return null;
    var cPn = tarjeta.querySelector('[data-campo="pn-nro-doc"]');
    if (cPn && cPn.value.trim()) {
        var tPn = tarjeta.querySelector('[data-campo="pn-tipo-doc"]');
        var digitsPn = normalizarDocSenalado(cPn.value.trim());
        if (digitsPn.length >= 5) {
            return { campo: cPn, valor: cPn.value.trim(), tipo: tPn ? tPn.value.trim() : '', norm: digitsPn };
        }
    }
    var cJp = tarjeta.querySelector('[data-campo="jp-nro-doc"]');
    if (cJp && cJp.value.trim()) {
        var tJp = tarjeta.querySelector('[data-campo="jp-tipo-doc"]');
        var digitsJp = normalizarDocSenalado(cJp.value.trim());
        if (digitsJp.length >= 5) {
            return { campo: cJp, valor: cJp.value.trim(), tipo: tJp ? tJp.value.trim() : '', norm: digitsJp };
        }
    }
    var cOt = tarjeta.querySelector('[data-campo="ot-documento"]');
    if (cOt && cOt.value.trim() && !/^[JjGgCc]/.test(cOt.value.trim())) {
        var digitsOt = normalizarDocSenalado(cOt.value.trim());
        if (digitsOt.length >= 5) {
            return { campo: cOt, valor: cOt.value.trim(), tipo: '', norm: digitsOt };
        }
    }
    return null;
}

function buscarDuplicadoDocSenalado(campo, v) {
    var tarjeta = campo ? campo.closest('.senalado-card') : null;
    if (!tarjeta) return '';
    var norm = normalizarDocSenalado(v);
    if (norm.length < 5) return '';
    var tipo = '';
    if (campo.dataset.campo === 'pn-nro-doc') {
        tipo = (tarjeta.querySelector('[data-campo="pn-tipo-doc"]')?.value || '').trim();
    } else if (campo.dataset.campo === 'jp-nro-doc') {
        tipo = (tarjeta.querySelector('[data-campo="jp-tipo-doc"]')?.value || '').trim();
    }
    var tarjetas = document.querySelectorAll('#lista-senalados .senalado-card');
    for (var i = 0; i < tarjetas.length; i++) {
        var otra = tarjetas[i];
        if (otra === tarjeta) continue;
        var info = obtenerDocDeTarjeta(otra);
        if (info && info.norm === norm && (!tipo || !info.tipo || tipo === info.tipo)) {
            return 'No puede existir el mismo número de documento entre señalados.';
        }
    }
    return '';
}

function buscarDuplicadoRifSenalado(campo, v) {
    var tarjeta = campo ? campo.closest('.senalado-card') : null;
    if (!tarjeta) return '';
    var norm = normalizarRifSenalado(v);
    if (norm.length < 8) return '';
    var tarjetas = document.querySelectorAll('#lista-senalados .senalado-card');
    for (var i = 0; i < tarjetas.length; i++) {
        var otra = tarjetas[i];
        if (otra === tarjeta) continue;
        var info = obtenerRifDeTarjeta(otra);
        if (info && info.norm === norm) {
            return 'No puede existir el mismo R.I.F. entre señalados.';
        }
    }
    return '';
}

function buscarDuplicadoSiturSenalado(campo, v) {
    var tarjeta = campo ? campo.closest('.senalado-card') : null;
    if (!tarjeta) return '';
    var norm = normalizarSiturSenalado(v);
    if (!norm) return '';
    var tarjetas = document.querySelectorAll('#lista-senalados .senalado-card');
    for (var i = 0; i < tarjetas.length; i++) {
        var otra = tarjetas[i];
        if (otra === tarjeta) continue;
        var info = obtenerSiturDeTarjeta(otra);
        if (info && info.norm === norm) {
            return 'No puede existir el mismo código SITUR entre señalados.';
        }
    }
    return '';
}

function revalidarCamposClaveOtrosSenalados(campoOrigen) {
    var campos = document.querySelectorAll(
        '#lista-senalados [data-campo="pn-nro-doc"], #lista-senalados [data-campo="jp-nro-doc"], ' +
        '#lista-senalados [data-campo="pj-rif"], #lista-senalados [data-campo="oe-rif"], ' +
        '#lista-senalados [data-campo="cc-rif"], #lista-senalados [data-campo="cm-situr"], ' +
        '#lista-senalados [data-campo="cc-situr"], #lista-senalados [data-campo="ot-documento"]'
    );
    campos.forEach(function (c) {
        if (c !== campoOrigen && c.value && c.value.trim()) {
            validarCampoVivo(c, true);
        }
    });
}

/** Campos opcionales del señalado: solo se validan si se llenan. */
var REGLAS_SENALADO_OPCIONAL = {
    'pn-nro-doc': function (v, final, campo) {
        if (/\D/.test(v)) return 'Solo se permiten números (entre 5 y 10 dígitos).';
        if (final && !RE_DOC_SENALADO.test(v)) return 'Debe tener entre 5 y 10 dígitos.';
        var elCitDoc = document.getElementById('cit-nro-doc');
        var citDoc = elCitDoc ? elCitDoc.value.trim() : '';
        if (citDoc && v === citDoc) {
            var elCitTipo = document.getElementById('cit-tipo-doc');
            var citTipo = elCitTipo ? elCitTipo.value.trim() : '';
            var tarjeta = campo ? campo.closest('.senalado-card') : (document.activeElement ? document.activeElement.closest('.senalado-card') : null);
            var senTipo = tarjeta ? (tarjeta.querySelector('[data-campo="pn-tipo-doc"]')?.value || '').trim() : '';
            if (!senTipo || !citTipo || senTipo === citTipo) {
                return 'El señalado no puede tener la misma cédula que el denunciante.';
            }
        }
        if (final && campo) {
            var dup = buscarDuplicadoDocSenalado(campo, v);
            if (dup) return dup;
        }
        return '';
    },
    'jp-nro-doc': function (v, final, campo) {
        if (/\D/.test(v)) return 'Solo se permiten números (entre 5 y 10 dígitos).';
        if (final && !RE_DOC_SENALADO.test(v)) return 'Debe tener entre 5 y 10 dígitos.';
        var elCitDoc = document.getElementById('cit-nro-doc');
        var citDoc = elCitDoc ? elCitDoc.value.trim() : '';
        if (citDoc && v === citDoc) {
            var elCitTipo = document.getElementById('cit-tipo-doc');
            var citTipo = elCitTipo ? elCitTipo.value.trim() : '';
            var tarjeta = campo ? campo.closest('.senalado-card') : (document.activeElement ? document.activeElement.closest('.senalado-card') : null);
            var senTipo = tarjeta ? (tarjeta.querySelector('[data-campo="jp-tipo-doc"]')?.value || '').trim() : '';
            if (!senTipo || !citTipo || senTipo === citTipo) {
                return 'El juez de paz señalado no puede tener la misma cédula que el denunciante.';
            }
        }
        if (final && campo) {
            var dup = buscarDuplicadoDocSenalado(campo, v);
            if (dup) return dup;
        }
        return '';
    },
    'pj-rif': function (v, final, campo) {
        if (final && !RE_RIF.test(v)) return 'Formato de R.I.F. no válido. Ej.: J-12345678-9';
        if (final && campo) {
            var dup = buscarDuplicadoRifSenalado(campo, v);
            if (dup) return dup;
        }
        return '';
    },
    'oe-rif': function (v, final, campo) {
        if (final && !RE_RIF.test(v)) return 'Formato de R.I.F. no válido. Ej.: G-20001628-0';
        if (final && campo) {
            var dup = buscarDuplicadoRifSenalado(campo, v);
            if (dup) return dup;
        }
        return '';
    },
    'cm-situr': function (v, final, campo) {
        var err = msgSitur(v);
        if (err) return err;
        if (final && campo) {
            var dup = buscarDuplicadoSiturSenalado(campo, v);
            if (dup) return dup;
        }
        return '';
    },
    'cc-situr': function (v, final, campo) {
        var err = msgSitur(v);
        if (err) return err;
        if (final && campo) {
            var dup = buscarDuplicadoSiturSenalado(campo, v);
            if (dup) return dup;
        }
        return '';
    },
    'cc-rif': function (v, final, campo) {
        if (final && !RE_RIF.test(v)) return 'Formato de R.I.F. no válido. Ej.: J-12345678-9';
        if (final && campo) {
            var dup = buscarDuplicadoRifSenalado(campo, v);
            if (dup) return dup;
        }
        return '';
    },
    'ot-documento': function (v, final, campo) {
        if (final && !(RE_DOC_SENALADO.test(v) || RE_RIF.test(v)))
            return 'Ingrese una cédula (solo números) o un R.I.F. válido. Ej.: J-12345678-9';
        var elCitDoc = document.getElementById('cit-nro-doc');
        var citDoc = elCitDoc ? elCitDoc.value.trim() : '';
        var num = v.replace(/\D/g, '');
        if (citDoc && num === citDoc && !/^[JjGgCc]/.test(v)) {
            return 'El documento del señalado no puede coincidir con la cédula del denunciante.';
        }
        if (final && campo) {
            if (RE_RIF.test(v)) {
                var dupR = buscarDuplicadoRifSenalado(campo, v);
                if (dupR) return dupR;
            } else {
                var dupD = buscarDuplicadoDocSenalado(campo, v);
                if (dupD) return dupD;
            }
        }
        return '';
    }
};

/** Devuelve el mensaje de error de un campo opcional del señalado lleno, o ''. */
function mensajeCampoOpcionalSenalado(campo) {
    var regla = REGLAS_SENALADO_OPCIONAL[campo.dataset.campo];
    var v = (campo.value || '').trim();
    return (regla && v) ? regla(v, true, campo) : '';
}

/** Localiza (o crea) el aviso de error de un campo. */
function obtenerAvisoVivo(campo) {
    var mapa = {
        'cit-telf-cel-num': 'cit-telf-cel-err',
        'cit-telf-hab-num': 'cit-telf-hab-err',
        'cit-telf-trab-num': 'cit-telf-trab-err'
    };
    if (campo.id) {
        var err = document.getElementById(mapa[campo.id] || (campo.id + '-err'));
        if (err) return err;
    }
    var grupo = campo.closest('.form-group');
    if (!grupo) return null;
    if (campo.dataset && campo.dataset.campo) {
        var errDinamico = grupo.querySelector('.error-msg[data-campo-err="' + campo.dataset.campo + '"]');
        if (errDinamico) return errDinamico;
    }
    var vivo = grupo.querySelector('.error-msg[data-vivo]') || grupo.querySelector('.error-msg');
    if (!vivo) {
        vivo = document.createElement('span');
        vivo.className = 'error-msg';
        vivo.setAttribute('data-vivo', '1');
        grupo.appendChild(vivo);
    }
    return vivo;
}

/** Muestra u oculta el aviso de un campo. mensaje: null = válido; '' = mensaje por defecto. */
function mostrarEstadoVivo(campo, mensaje) {
    if (campo.dataset && campo.dataset.errorLetras === '1' && mensaje === null) {
        return; // Preservar aviso de letras mientras esté activo el temporizador
    }
    var err = obtenerAvisoVivo(campo);
    if (err && err.dataset.orig === undefined) err.dataset.orig = err.textContent;
    var campoVis = campo.id ? document.getElementById(campo.id + '-num') : (campo.parentElement ? campo.parentElement.querySelector('.situr-num-dinamico') : null);
    if (mensaje === null) {
        campo.classList.remove('invalid');
        if (campoVis) campoVis.classList.remove('invalid');
        if (err) {
            err.classList.remove('visible');
            err.style.display = 'none';
        }
        return;
    }
    campo.classList.add('invalid');
    if (campoVis) campoVis.classList.add('invalid');
    if (err) {
        err.textContent = mensaje || err.dataset.orig || 'Revise este campo.';
        err.classList.add('visible');
        err.style.display = 'block';
    }
}

/** Sanitiza campos que solo admiten letras y muestra el aviso explicativo */
function aplicarSanitizacionSoloLetras(campo, permitirComa) {
    var regexInvalido = permitirComa ? /[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s,]/ : /[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]/;
    var regexLimpieza = permitirComa ? /[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s,]/g : /[^a-zA-ZáéíóúÁÉÍÓÚñÑüÜ\s]/g;
    var val = campo.value;

    if (regexInvalido.test(val)) {
        campo.value = val.replace(regexLimpieza, '');
        campo.dataset.errorLetras = '1';

        mostrarEstadoVivo(campo, 'No se aceptan números ni signos especiales. Solo se permiten letras.');

        if (campo._timerErrorLetras) clearTimeout(campo._timerErrorLetras);
        campo._timerErrorLetras = setTimeout(function () {
            delete campo.dataset.errorLetras;
            var vActual = (campo.value || '').trim();
            var min = campo.classList.contains('campo-dinamico-req') ? 3 : 2;
            if (vActual.length >= min || (!campo.classList.contains('campo-dinamico-req') && vActual.length === 0)) {
                mostrarEstadoVivo(campo, null);
            }
        }, 3500);
        return true;
    } else {
        var vActual = (campo.value || '').trim();
        var min = campo.classList.contains('campo-dinamico-req') ? 3 : 2;
        if (vActual.length >= min) {
            if (campo._timerErrorLetras) clearTimeout(campo._timerErrorLetras);
            delete campo.dataset.errorLetras;
            mostrarEstadoVivo(campo, null);
        }
    }
    return false;
}

/** Evalúa un campo y actualiza su aviso. alSalir: true al perder el foco o cambiar el valor. */
function validarCampoVivo(campo, alSalir) {
    var v = (campo.value || '').trim();
    var dinamico = campo.closest && campo.closest('#lista-senalados');

    if (dinamico) {
        if (campo.dataset.campo === 'pn-nombres' || campo.dataset.campo === 'jp-nombres' || campo.dataset.campo === 'pj-representante') {
            if (aplicarSanitizacionSoloLetras(campo, true)) return;
        }
        var opcional = REGLAS_SENALADO_OPCIONAL[campo.dataset.campo];
        if (opcional) {
            mostrarEstadoVivo(campo, v ? (opcional(v, alSalir, campo) || null) : null);
            if (!campo._revalidandoOtros && (
                campo.dataset.campo === 'pn-nro-doc' || campo.dataset.campo === 'jp-nro-doc' ||
                campo.dataset.campo === 'pj-rif' || campo.dataset.campo === 'oe-rif' ||
                campo.dataset.campo === 'cc-rif' || campo.dataset.campo === 'cm-situr' ||
                campo.dataset.campo === 'cc-situr' || campo.dataset.campo === 'ot-documento'
            )) {
                campo._revalidandoOtros = true;
                revalidarCamposClaveOtrosSenalados(campo);
                campo._revalidandoOtros = false;
            }
        } else if (campo.dataset.campo === 'pn-tipo-doc' || campo.dataset.campo === 'jp-tipo-doc') {
            var tarjeta = campo.closest('.senalado-card');
            var campoDoc = tarjeta ? tarjeta.querySelector('[data-campo="pn-nro-doc"], [data-campo="jp-nro-doc"]') : null;
            if (campoDoc && campoDoc.value.trim()) {
                validarCampoVivo(campoDoc, true);
            }
        } else if (campo.classList.contains('campo-dinamico-req')) {
            if (v === '') mostrarEstadoVivo(campo, alSalir ? 'Este campo es obligatorio.' : null);
            else mostrarEstadoVivo(campo, (alSalir && v.length < 3) ? 'Debe tener al menos 3 caracteres.' : null);
        }
        return;
    }

    if (campo.id === 'cit-nro-doc' || campo.id === 'cit-tipo-doc') {
        document.querySelectorAll('#lista-senalados [data-campo="pn-nro-doc"], #lista-senalados [data-campo="jp-nro-doc"], #lista-senalados [data-campo="ot-documento"]').forEach(function (cDoc) {
            if (cDoc.value.trim()) validarCampoVivo(cDoc, true);
        });
    }

    var camposCiudadanoTexto = ['cit-primer-nombre', 'cit-segundo-nombre', 'cit-primer-apellido', 'cit-segundo-apellido', 'cit-ocupacion'];
    if (camposCiudadanoTexto.indexOf(campo.id) !== -1) {
        if (aplicarSanitizacionSoloLetras(campo, false)) return;
    }

    var regla = REGLAS_VIVO[campo.id];
    if (!regla) return;
    if (v === '') {
        mostrarEstadoVivo(campo, (regla.req && alSalir) ? '' : null);
        return;
    }
    var msg = regla.check ? regla.check(v, alSalir) : '';
    mostrarEstadoVivo(campo, msg ? msg : null);
}

['input', 'change', 'focusout'].forEach(function (tipoEvento) {
    document.addEventListener(tipoEvento, function (e) {
        var el = e.target;
        if (!el || !el.closest || !el.closest('#vista-wizard')) return;
        var alSalir = tipoEvento !== 'input';

        // Los selectores de código revalidan el número de teléfono asociado
        if (el.id === 'cit-telf-cel-cod') el = document.getElementById('cit-telf-cel-num');
        if (el.id === 'cit-telf-hab-cod') el = document.getElementById('cit-telf-hab-num');
        if (el.id === 'cit-telf-trab-cod') el = document.getElementById('cit-telf-trab-num');

        validarCampoVivo(el, alSalir || el !== e.target);

        // Dependencias entre campos
        if (el.id === 'cit-correo') {
            var c2 = document.getElementById('cit-correo2');
            if (c2 && c2.value.trim()) validarCampoVivo(c2, true);
        }
    });
});


/** Una línea por señalado: "Tipo: Nombre". */
function obtenerLineasSenalados() {
    var lineas = [];
    document.querySelectorAll('#lista-senalados .senalado-card').forEach(function (t) {
        var m = t.querySelector('[data-campo="tipo-senalado"]:checked');
        var op = m ? TIPOS_SENALADO_OPCIONES.find(function (x) { return x.valor === m.value; }) : null;
        var nombre = valorCampoSenalado(t, 'pn-nombres') || valorCampoSenalado(t, 'pj-razon') ||
            valorCampoSenalado(t, 'oe-nombre') || valorCampoSenalado(t, 'cm-nombre') ||
            valorCampoSenalado(t, 'cc-nombre') || valorCampoSenalado(t, 'jp-nombres') ||
            valorCampoSenalado(t, 'ot-nombre');
        if (op || nombre) lineas.push((op ? op.etiqueta : 'Señalado') + (nombre ? ': ' + nombre : ''));
    });
    return lineas;
}

/* ═══════════════════════════════════════════════════════════
   UTILIDADES DE REVISIÓN Y EVIDENCIAS CARGADAS
   ═══════════════════════════════════════════════════════════ */

function escaparHtml(texto) {
    return String(texto).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

/** Lista todos los archivos cargados, con el nombre del documento al que pertenecen. */
function obtenerEvidenciasCargadas() {
    var items = [];
    var tipoTramiteEl = document.querySelector('input[name="tipo_tramite"]:checked');
    var tipoActual = tipoTramiteEl ? tipoTramiteEl.value : '';
    var esNoDenuncia = (tipoActual === 'peticion' || tipoActual === 'sugerencia');

    EVIDENCIAS_ITEMS.forEach(function (it) {
        var nombreDoc = it.etiqueta;
        if (esNoDenuncia && it.valor === 'ci_denunciante') {
            nombreDoc = 'Imagen C.I. del ciudadano';
        }
        (archivosPorDocumento[it.valor] || []).forEach(function (a) {
            items.push({ doc: nombreDoc, nombre: a.name });
        });
    });
    return { total: items.length, items: items };
}

/** Indica si un paso aplica según el tipo de trámite elegido. */
function pasoAplica(n) {
    var r = document.querySelector('input[name="tipo_tramite"]:checked');
    var tipo = r ? r.value : '';
    if (n === 3) return tipo === 'denuncia' || tipo === 'queja';
    if (n === 5) return tipo !== 'sugerencia';
    return true;
}

/* ═══════════════════════════════════════════════════════════
   EDICIÓN DESDE LA REVISIÓN
   "Editar" lleva al apartado elegido; al terminar, "Listo" valida
   y devuelve a la revisión con el resumen actualizado.
   ═══════════════════════════════════════════════════════════ */

var modoEdicionRevision = false;

function salirModoEdicionRevision() {
    modoEdicionRevision = false;
    document.querySelectorAll('.wizard-nav-edicion').forEach(function (e) { e.remove(); });
    document.querySelectorAll('#vista-wizard .wizard-nav').forEach(function (n) { n.style.display = ''; });
}

function editarDesdeRevision(paso) {
    salirModoEdicionRevision();
    modoEdicionRevision = true;
    pasoActual = paso;

    var pasoEl = document.getElementById('paso-' + paso);
    var navOriginal = pasoEl.querySelector('.wizard-nav');
    if (navOriginal) navOriginal.style.display = 'none';

    var barra = document.createElement('div');
    barra.className = 'wizard-nav wizard-nav-edicion';
    barra.style.justifyContent = 'space-between';
    barra.innerHTML =
        '<div class="nota-info" style="flex:1;min-width:220px;">Está corrigiendo este apartado desde la revisión. ' +
        'Al terminar, pulse <strong>Listo</strong> para volver al resumen.</div>' +
        '<button type="button" class="btn-submit" style="background:#1565c0;" onclick="finalizarEdicionRevision()">' +
        '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' +
        ' Listo</button>';
    pasoEl.appendChild(barra);

    mostrarPaso(paso);
    if (paso === 4 && typeof actualizarAvisoContexto === 'function') actualizarAvisoContexto();
}

function finalizarEdicionRevision() {
    var paso = pasoActual;
    if (!validarPaso(paso)) return;

    // Si el cambio afecta a otros apartados (p. ej. otro tipo de trámite), se revisan también
    for (var n = 2; n <= 5; n++) {
        if (n === paso || !pasoAplica(n)) continue;
        if (!validarPaso(n)) { editarDesdeRevision(n); return; }
    }

    salirModoEdicionRevision();
    poblarResumen();
    if (typeof actualizarResumenFinal === 'function') actualizarResumenFinal();
    pasoActual = 6;
    mostrarPaso(6);
}

/* Al indicar que la denuncia es sobre un proyecto de consulta popular, se muestran sus datos */
document.addEventListener('change', function (e) {
    if (e.target && e.target.name === 'es_consulta') {
        var bloque = document.getElementById('bloque-proyecto-consulta');
        if (bloque) bloque.style.display = (e.target.value === 'si') ? 'block' : 'none';
    }
});


/* ═══════════════════════════════════════════════════════════
   ACCESIBILIDAD — ACTIVAR CARDS CON TECLADO
   ═══════════════════════════════════════════════════════════ */
document.querySelectorAll('.tipo-card').forEach(function (tarjeta) {
    tarjeta.addEventListener('keydown', function (evento) {
        if (evento.key === 'Enter' || evento.key === ' ') {
            evento.preventDefault();
            tarjeta.click();
        }
    });
});


/* ═══════════════════════════════════════════════════════════
   SCROLL SUAVE PARA ANCLAS INTERNAS
   ═══════════════════════════════════════════════════════════ */
document.querySelectorAll('a[href^="#"]').forEach(function (enlace) {
    enlace.addEventListener('click', function (evento) {
        var destino = enlace.getAttribute('href');
        if (destino && destino !== '#' && document.querySelector(destino)) {
            evento.preventDefault();
            document.querySelector(destino).scrollIntoView({ behavior: 'smooth' });
        }
    });
});