// public/static/js/aprobaciones.js
(() => {
  const CTRL = '/eventmatch/app/controller/AprobacionesController.php';
  const OBS_CTRL = '/eventmatch/app/controller/ObservacionesController.php'; // ← asumido

  const $form       = document.getElementById('filtrosForm');
  const $tbody      = document.getElementById('tabla-aprobaciones');
  const $paginacion = document.getElementById('paginacion');

  // Modal elementos
  const $modal        = document.getElementById('modalObservaciones');
  const $modalOcId    = document.getElementById('modalOcId');
  const $btnCerrar    = document.getElementById('btnCerrarModal');
  const $chatObs      = document.getElementById('chatObs');
  const $obsIdOc      = document.getElementById('obsIdOc'); // hidden del form (aunque no se usa en Cartera)

  let currentPage = 1;
  let estadosPosibles = ['aprobado', 'en estudio', 'rechazado'];

  // Estados visibles en la tabla
  const VISIBLE_STATES = new Set(['pendiente', 'en estudio']);

  const fmtCOP = (n) =>
    new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 })
      .format(Number(n || 0));

  function getFilters() {
    const fd = new FormData($form);
    return {
      filtro_orden: (fd.get('filtro_orden') || '').trim(),
      nit:          (fd.get('nit') || '').trim(),
      estado:       (fd.get('estado') || '').trim(),
      orden:        (fd.get('orden') || 'desc').trim()
    };
  }

  function estadoToBadgeClasses(estado) {
    const e = String(estado || '').toLowerCase();
    if (e === 'aprobado')   return 'bg-green-100 text-green-800';
    if (e === 'pendiente')  return 'bg-yellow-100 text-yellow-800';
    if (e === 'en estudio') return 'bg-blue-100 text-blue-800';
    return 'bg-red-100 text-red-800';
  }

  function renderRows(items) {
    $tbody.innerHTML = '';

    // ⚠️ solo mostramos pendiente / en estudio
    const visibles = (items || []).filter(it => {
      const est = String(it.estado || '').toLowerCase();
      return VISIBLE_STATES.has(est);
    });

    if (!visibles.length) {
      $tbody.innerHTML = `
        <tr><td colspan="11" class="px-3 py-4 text-center text-gray-500">Sin resultados</td></tr>`;
      return;
    }

    for (const it of visibles) {
      const id_oc   = it.id_oc ?? it.oc_id ?? it.id ?? 0;
      const orden   = it.orden ?? `OC-${id_oc}`;
      const nit     = it.nit ?? '';
      const cliente = it.cliente ?? it.nombre_cliente ?? '';
      const monto   = it.monto ?? it.total ?? 0;
      const forma   = it.forma_pago ?? it.metodo_pago ?? '';
      const estado  = (it.estado || '').toLowerCase();
      const aprPor  = it.aprobado_por ?? it.usuario ?? '';
      const fecha   = it.fecha ?? it.fecha_aprobacion ?? '';

      const selectEstados = `
        <select data-id="${id_oc}" class="estado-select text-xs font-semibold px-2 py-1 rounded bg-purple-100 text-purple-800">
          ${estadosPosibles.map(opt => `
            <option value="${opt}" ${opt === estado ? 'selected' : ''}>
              ${opt.charAt(0).toUpperCase() + opt.slice(1)}
            </option>`).join('')}
        </select>`;

      const tr = document.createElement('tr');
      tr.dataset.idoc = String(id_oc);

      tr.innerHTML = `
        <td class="px-3 py-1 font-bold">${orden}</td>
        <td class="px-3 py-1">${nit}</td>
        <td class="px-3 py-1">${cliente}</td>
        <td class="px-3 py-1">${fmtCOP(monto)}</td>
        <td class="px-3 py-1">${forma}</td>
        <td class="px-3 py-1">
          <span class="estado-label px-2 py-1 rounded-full text-xs font-semibold ${estadoToBadgeClasses(estado)}">
            ${estado ? estado.charAt(0).toUpperCase() + estado.slice(1) : '—'}
          </span>
        </td>

        <td class="px-3 py-1">
          <button type="button"
                  class="btn-ver-obs text-xs bg-slate-100 hover:bg-slate-200 border rounded px-3 py-1"
                  data-oc="${id_oc}">
            Ver
          </button>
        </td>

        <td class="px-3 py-1">${selectEstados}</td>
        <td class="px-3 py-1">${aprPor || '—'}</td>
        <td class="px-3 py-1">${fecha || '—'}</td>

        <td class="px-3 py-1 text-center">
          <input type="text"
                 class="nota-correo border rounded px-2 py-1 text-xs w-44 mb-1"
                 placeholder="Nota para correo (opcional)">
          <br>
          <button data-id="${id_oc}"
                  class="btn-guardar-estado bg-blue-600 text-white text-xs px-3 py-1 rounded hover:bg-blue-700">
            Guardar
          </button>
        </td>
      `;

      $tbody.appendChild(tr);
    }
  }

  function renderPagination({ page, total, per_page }) {
    $paginacion.innerHTML = '';
    if (!total || !per_page) return;

    const totalPages = Math.ceil(total / per_page);
    if (totalPages <= 1) return;

    for (let p = 1; p <= totalPages; p++) {
      const b = document.createElement('button');
      b.textContent = p;
      b.className = `px-3 py-1 rounded ${p === page ? 'bg-blue-600 text-white' : 'bg-gray-200 hover:bg-gray-300'}`;
      b.addEventListener('click', () => {
        currentPage = p;
        loadTable();
      });
      $paginacion.appendChild(b);
    }
  }

  async function loadTable() {
    const f = getFilters();
    const qs = new URLSearchParams({
      action: 'list',
      page: String(currentPage),
      filtro_orden: f.filtro_orden,
      nit: f.nit,
      estado: f.estado,
      orden: f.orden
    });

    try {
      const res = await fetch(`${CTRL}?${qs.toString()}`, { cache: 'no-store', credentials: 'same-origin' });
      const json = await res.json();
      if (!json?.success) throw new Error(json?.message || 'Error al consultar aprobaciones');

      const data = json.data || {};
      estadosPosibles = data.estados_posibles || estadosPosibles;

      renderRows(data.items || []);
      renderPagination({
        page: Number(data.page || 1),
        total: Number(data.total || 0),
        per_page: Number(data.per_page || 15)
      });
    } catch (err) {
      console.error(err);
      renderRows([]);
      renderPagination({ page: 1, total: 0, per_page: 10 });
    }
  }

  // ---------- Observaciones (solo lectura) ----------
  function openModal(idOc) {
    if (!$modal) return;
    $modal.classList.remove('hidden');
    $modalOcId.textContent = `#${idOc}`;
    if ($obsIdOc) $obsIdOc.value = idOc; // por compatibilidad
    loadObservaciones(idOc);
  }

  function closeModal() {
    if (!$modal) return;
    $modal.classList.add('hidden');
    $modalOcId.textContent = '';
    $chatObs.innerHTML = '';
  }

  async function loadObservaciones(idOc) {
    // Lista de observaciones de la OC
    try {
      const qs = new URLSearchParams({ action: 'list', id_oc: String(idOc) });
      const res = await fetch(`${OBS_CTRL}?${qs.toString()}`, { cache: 'no-store', credentials: 'same-origin' });
      const j = await res.json();
      if (!j?.success) throw new Error(j?.message || 'No se pudieron cargar observaciones');

      const items = j.data?.items || [];
      renderObservaciones(items);
    } catch (e) {
      console.error(e);
      $chatObs.innerHTML = `<div class="text-sm text-gray-500">No fue posible cargar las observaciones.</div>`;
    }
  }

  function renderObservaciones(items) {
    $chatObs.innerHTML = '';
    if (!items.length) {
      $chatObs.innerHTML = `<div class="text-sm text-gray-500">Sin observaciones.</div>`;
      return;
    }
    const frag = document.createDocumentFragment();
    for (const it of items) {
      const who = it.usuario ?? it.origen ?? '—';
      const when = it.fecha ?? it.created_at ?? '';
      const text = it.comentario ?? it.mensaje ?? '';
      const bubble = document.createElement('div');
      bubble.className = 'bg-white border rounded-lg p-3 shadow-sm';
      bubble.innerHTML = `
        <div class="text-xs text-gray-500 mb-1">${who} • ${when}</div>
        <div class="text-sm text-gray-800 whitespace-pre-wrap">${text}</div>
      `;
      frag.appendChild(bubble);
    }
    $chatObs.appendChild(frag);
    // Scroll al final
    $chatObs.scrollTop = $chatObs.scrollHeight;
  }

  // Agrega una observación al backend (usado cuando guardas “nota-correo”)
  async function addObservacionDesdeNota(idOc, comentario) {
    try {
      const fd = new FormData();
      fd.append('action', 'add');
      fd.append('id_oc', String(idOc));
      fd.append('comentario', comentario);
      fd.append('origen', 'cartera');

      const r = await fetch(OBS_CTRL, { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();
      if (!j?.success) throw new Error(j?.message || 'No se pudo registrar la observación');

      // Si el modal abierto corresponde a esta OC, agregamos visualmente sin recargar
      if (!$modal.classList.contains('hidden') && $obsIdOc?.value === String(idOc)) {
        const item = j.data?.item || {
          usuario: 'cartera',
          fecha: new Date().toISOString().slice(0, 19).replace('T', ' '),
          comentario
        };
        const actual = Array.from($chatObs.children).length > 0;
        if (!actual || $chatObs.textContent.includes('Sin observaciones')) $chatObs.innerHTML = '';
        const bubble = document.createElement('div');
        bubble.className = 'bg-white border rounded-lg p-3 shadow-sm';
        bubble.innerHTML = `
          <div class="text-xs text-gray-500 mb-1">${item.usuario ?? 'cartera'} • ${item.fecha ?? ''}</div>
          <div class="text-sm text-gray-800 whitespace-pre-wrap">${item.comentario ?? comentario}</div>
        `;
        $chatObs.appendChild(bubble);
        $chatObs.scrollTop = $chatObs.scrollHeight;
      }

      return true;
    } catch (e) {
      console.warn('Observación no registrada:', e);
      return false;
    }
  }

  // ---------- Listeners ----------
  if ($form) {
    $form.addEventListener('submit', (e) => { e.preventDefault(); currentPage = 1; loadTable(); });
    $form.addEventListener('keypress', (e) => { if (e.key === 'Enter') { e.preventDefault(); currentPage = 1; loadTable(); } });
  }

  // Delegación de eventos
  document.addEventListener('click', async (ev) => {
    // Abrir modal observaciones
    const verBtn = ev.target.closest('.btn-ver-obs');
    if (verBtn) {
      const idOc = verBtn.getAttribute('data-oc');
      if (idOc) openModal(idOc);
      return;
    }

    // Cerrar modal
    if (ev.target === $btnCerrar || ev.target === $modal) {
      closeModal();
      return;
    }

    // Guardar estado
    const btn = ev.target.closest('.btn-guardar-estado');
    if (!btn) return;

    const tr          = btn.closest('tr');
    const idOc        = parseInt(tr?.dataset?.idoc || '0', 10);
    const estadoNuevo = tr.querySelector('.estado-select')?.value || '';
    const notaCorreo  = (tr.querySelector('.nota-correo')?.value || '').trim();

    if (!idOc || !estadoNuevo) return;

    if (!confirm(`¿Actualizar OC #${idOc} a estado "${estadoNuevo}" y notificar por correo?`)) return;

    btn.disabled = true;

    try {
      const fd = new FormData();
      fd.append('action',  'update');
      fd.append('id_oc',   String(idOc));
      fd.append('estado',  estadoNuevo);
      fd.append('message', notaCorreo);

      const r = await fetch(CTRL, { method: 'POST', body: fd, credentials: 'same-origin' });
      const j = await r.json();

      if (!j?.success) {
        alert(j?.message || 'No se pudo actualizar el estado.');
        return;
      }

      // Si hay nota, la registramos también como observación (para que se vea en el modal)
      if (notaCorreo) {
        await addObservacionDesdeNota(idOc, notaCorreo);
      }

      // Si quedó en aprobado o rechazado, quitamos la fila
      const eLower = estadoNuevo.toLowerCase();
      if (eLower === 'aprobado' || eLower === 'rechazado') {
        tr.remove();
        return;
      }

      // Si sigue visible (pendiente / en estudio), actualizamos la pill
      const lbl = tr.querySelector('.estado-label');
      if (lbl) {
        lbl.textContent = estadoNuevo.charAt(0).toUpperCase() + estadoNuevo.slice(1);
        lbl.className = 'estado-label px-2 py-1 rounded-full text-xs font-semibold ' + estadoToBadgeClasses(eLower);
      }

      // Limpia la nota
      const nota = tr.querySelector('.nota-correo');
      if (nota) nota.value = '';

      // Log de correo
      if (j.mail?.attempted) {
        console.log(j.mail.sent ? `Correo enviado a ${j.mail.to}.` : 'Se intentó enviar correo pero falló.');
      }
    } catch (err) {
      console.error(err);
      alert('Error de conexión.');
    } finally {
      btn.disabled = false;
    }
  });

  // Cerrar modal al presionar Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !$modal.classList.contains('hidden')) {
      closeModal();
    }
  });

  document.addEventListener('DOMContentLoaded', loadTable);
  if (document.readyState === 'complete' || document.readyState === 'interactive') {
    loadTable();
  }
})();
