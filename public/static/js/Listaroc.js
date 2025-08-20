// public/static/js/listaroc.js
// Vista(JS) -> controlador PHP directo
(function () {
  const CTRL_URL = '/eventmatch/app/controller/listarocController.php';
  const CTRL_DET = '/eventmatch/app/controller/OCDetalleController.php'; // <-- NUEVO (detalle OC)

  // ---------- Refs ----------
  const $form       = document.getElementById('filtroForm');
  const $orden      = document.getElementById('filtroOrden');
  const $estado     = document.getElementById('filtroEstado');
  const $tbody      = document.getElementById('tablaAprobaciones');
  const $paginacion = document.getElementById('paginacion');

  // ---------- Estado ----------
  const state = { pagina: 1, totalPaginas: 1, orden: '', estado: '' };
  let pendingEstadoValue = '';

  // ---------- Utils ----------
  const fmtMoney = new Intl.NumberFormat('es-CO', {
    style: 'currency', currency: 'COP', maximumFractionDigits: 0
  });

  const badgeClass = (eRaw) => {
    const e = String(eRaw || '').toLowerCase();
    if (e === 'aprobado') return 'bg-green-100 text-green-800';
    if (e === 'pendiente') return 'bg-yellow-100 text-yellow-800';
    if (e === 'rechazado') return 'bg-red-100 text-red-800';
    // acepta “en estudio” y “en revisión”
    if (e === 'en estudio' || e === 'en revisión' || e === 'en revision') return 'bg-blue-100 text-blue-800';
    return 'bg-gray-100 text-gray-800';
  };

  const setLoading = () => $tbody.innerHTML =
    `<tr><td class="px-3 py-4 text-center text-gray-500" colspan="11">Cargando...</td></tr>`;
  const setEmpty = (m = 'Sin resultados') => $tbody.innerHTML =
    `<tr><td class="px-3 py-4 text-center text-gray-500" colspan="11">${m}</td></tr>`;

  const debounce = (fn, ms = 450) => { let t; return (...a)=>{ clearTimeout(t); t=setTimeout(()=>fn(...a), ms); }; };

  function updateURL() {
    const sp = new URLSearchParams(location.search);
    state.orden  ? sp.set('orden', state.orden)   : sp.delete('orden');
    state.estado ? sp.set('estado', state.estado) : sp.delete('estado');
    sp.set('pagina', String(state.pagina));
    history.replaceState(null, '', `${location.pathname}?${sp.toString()}`);
  }

  function syncFromURL() {
    const sp = new URLSearchParams(location.search);
    state.orden  = sp.get('orden')  || '';
    state.estado = sp.get('estado') || '';
    const p = parseInt(sp.get('pagina') || sp.get('page') || '1', 10);
    state.pagina = Number.isFinite(p) ? Math.max(1, p) : 1;

    if ($orden)  $orden.value  = state.orden;
    // $estado se aplica después de cargar opciones
    pendingEstadoValue = state.estado;
  }

  // ================= ESTADOS =================
  async function cargarEstados() {
    try {
      const res = await fetch(`${CTRL_URL}?estados=1`, { credentials: 'same-origin' });
      if (!res.ok) throw 0;
      const ct = res.headers.get('content-type') || '';
      if (!ct.includes('application/json')) throw 0;
      const j = await res.json();
      const lista = Array.isArray(j) ? j : (j.data ?? j.estados ?? j.items ?? []);
      $estado.innerHTML = '<option value="">Todos los estados</option>';
      if (Array.isArray(lista) && lista.length) {
        for (const e of lista) {
          const nombre = typeof e === 'string' ? e : (e.nombre || e.estado || '');
          if (!nombre) continue;
          const opt = document.createElement('option');
          opt.value = nombre; opt.textContent = nombre;
          $estado.appendChild(opt);
        }
      } else {
        throw 0;
      }
    } catch {
      $estado.innerHTML = '<option value="">Todos los estados</option>';
      ['Aprobado', 'Pendiente', 'Rechazado', 'En Revisión'].forEach(s => {
        const opt = document.createElement('option'); opt.value = s; opt.textContent = s; $estado.appendChild(opt);
      });
    } finally {
      if (pendingEstadoValue) $estado.value = pendingEstadoValue;
    }
  }

  // ================= LISTA =================
  async function cargarDatos() {
    setLoading();

    const params = new URLSearchParams({
      pagina: String(state.pagina),
      page:   String(state.pagina),
      estado: state.estado || '',
      orden:  state.orden  || ''
    });

    try {
      const res = await fetch(`${CTRL_URL}?${params.toString()}`, { credentials: 'same-origin' });
      if (res.status === 401) { setEmpty('No autenticado.'); renderPag(1); return; }
      if (!res.ok) { setEmpty(); renderPag(1); return; }

      const ct = res.headers.get('content-type') || '';
      if (!ct.includes('application/json')) { setEmpty('Respuesta inválida.'); renderPag(1); return; }

      const payload = await res.json();
      const items =
        payload.items ??
        payload.data?.items ??
        (Array.isArray(payload.data) ? payload.data : (Array.isArray(payload) ? payload : [])) ?? [];
      const totalPaginas =
        payload.total_paginas ?? payload.data?.total_paginas ?? payload.pagination?.total_pages ?? 1;

      renderRows(items);
      renderPag(Number(totalPaginas) || 1);
    } catch (e) {
      console.error(e);
      setEmpty('Error de conexión.');
      renderPag(1);
    }
  }

  // ================= RENDER TABLA =================
  function renderRows(items) {
    $tbody.innerHTML = '';
    if (!Array.isArray(items) || items.length === 0) { setEmpty(); return; }

    for (const item of items) {
      const tr = document.createElement('tr');
      // 11 columnas: #Orden, NIT, Cliente, Total, Moneda, Forma, Estado, Obs, Fecha, Aprobado por, Ver OC
      tr.innerHTML = `
        <td class="px-3 py-2 font-bold text-gray-800 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"></td> <!-- Moneda -->
        <td class="px-3 py-2 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"><span class="px-2 py-1 rounded-full text-xs font-semibold"></span></td>
        <td class="px-3 py-2 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"></td>
        <td class="px-3 py-2 whitespace-nowrap"></td> <!-- Ver OC -->
      `;
      const t = tr.querySelectorAll('td');

      const idOc   = item.id_oc ?? item.orden ?? item.oc_id ?? item.id ?? '';
      const orden  = (item.orden ?? item.id_oc ?? '').toString().trim();
      const nit    = item.nit ?? item.nit_cliente ?? '';
      const cli    = item.cliente ?? item.nombre_cliente ?? '';
      const monto  = item.monto ?? item.total ?? item.total_orden ?? item.Valor_total_oc ?? null;
      const moneda = item.Moneda ?? item.moneda ?? '';
      const forma  = item.forma_pago ?? item.metodo_pago ?? '';
      const estado = item.estado ?? item.estado_actual ?? '';
      const obsTot = item.observaciones_total ?? item.obs_total ?? 0;
      const fecha  = item.fecha ?? item.fecha_estado ?? item.fecha_creacion ?? '';
      const aprPor = item.aprobado_por ?? item.revisor ?? item.usuario ?? '';

      const obsBtn = `<button type="button"
                          class="px-3 py-1 text-xs rounded bg-slate-800 text-white hover:bg-slate-700 btn-ver-obs"
                          data-oc="${idOc}">Ver (${obsTot})</button>`;
      const verBtn = `<button type="button"
                          class="px-3 py-1 text-xs rounded bg-blue-600 text-white hover:bg-blue-700 btn-ver-oc"
                          data-oc="${idOc}">Ver</button>`;

      t[0].textContent = orden || idOc;
      t[1].textContent = nit;
      t[2].textContent = cli;
      t[3].textContent = (monto != null) ? fmtMoney.format(monto) : '—';
      t[4].textContent = moneda || '—'; // <-- MONEDA
      t[5].textContent = forma;

      const badge = t[6].querySelector('span');
      badge.textContent = estado || '—';
      badge.className = `px-2 py-1 rounded-full text-xs font-semibold ${badgeClass(estado)}`;

      t[7].innerHTML = obsBtn;
      t[8].textContent = fecha || '—';
      t[9].textContent = aprPor || '—';
      t[10].innerHTML = verBtn;

      $tbody.appendChild(tr);
    }
  }

  // ================= Paginación =================
  function renderPag(total) {
    state.totalPaginas = total;
    $paginacion.innerHTML = '';
    for (let i = 1; i <= total; i++) {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = `px-3 py-1 border rounded text-sm ${
        i === state.pagina ? 'bg-blue-600 text-white' : 'bg-white text-gray-800 hover:bg-gray-100'
      }`;
      btn.textContent = i;
      btn.addEventListener('click', () => {
        if (state.pagina === i) return;
        state.pagina = i;
        updateURL();
        cargarDatos();
      });
      $paginacion.appendChild(btn);
    }
  }

  // ================= MODAL OBSERVACIONES =================
  function ensureModalObs() {
    if (document.getElementById('modalObservaciones')) return;
    const modal = document.createElement('div');
    modal.id = 'modalObservaciones';
    modal.className = 'fixed inset-0 z-50 hidden';
    modal.innerHTML = `
      <div class="absolute inset-0 bg-black/40"></div>
      <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-2xl bg-white rounded-lg shadow-xl overflow-hidden">
          <div class="flex items-center justify-between px-4 py-3 border-b">
            <h3 class="font-semibold text-gray-800">Observaciones de la orden <span id="modalOcId" class="text-gray-500"></span></h3>
            <button id="btnCerrarModal" class="text-gray-500 hover:text-gray-800" title="Cerrar">&times;</button>
          </div>
          <div id="chatObs" class="p-4 h-96 overflow-y-auto bg-gray-50 space-y-3"></div>
        </div>
      </div>
    `;
    document.body.appendChild(modal);

    modal.querySelector('#btnCerrarModal').addEventListener('click', closeModalObs);
    modal.firstElementChild.addEventListener('click', closeModalObs);
  }

  function openModalObs(idOc) {
    ensureModalObs();
    document.getElementById('modalOcId').textContent = `#${idOc}`;
    const modal = document.getElementById('modalObservaciones');
    modal.classList.remove('hidden');
  }

  function closeModalObs() {
    const modal = document.getElementById('modalObservaciones');
    if (modal) modal.classList.add('hidden');
  }

  function renderChatSkeleton() {
    const $chat = document.getElementById('chatObs');
    $chat.innerHTML = `<div class="text-center text-sm text-gray-500 py-8">Cargando observaciones...</div>`;
  }

  function renderChat(items) {
    const $chat = document.getElementById('chatObs');
    $chat.innerHTML = '';
    if (!Array.isArray(items) || items.length === 0) {
      $chat.innerHTML = `<div class="text-center text-sm text-gray-500 py-8">Sin observaciones.</div>`;
      return;
    }
    for (const it of items) {
      const isVentas  = (it.origen || '').toLowerCase() === 'ventas';
      const wrapper = document.createElement('div');
      wrapper.className = `flex ${isVentas ? 'justify-end' : 'justify-start'}`;

      const bubble = document.createElement('div');
      bubble.className = `
        max-w-[80%] rounded-2xl px-4 py-2 shadow
        ${isVentas ? 'bg-blue-600 text-white rounded-br-sm' : 'bg-white text-gray-800 border rounded-bl-sm'}
      `;
      bubble.innerHTML = `
        <div class="text-xs opacity-80 mb-1">
          <span class="font-semibold">${it.usuario || (isVentas ? 'Ventas' : 'Cartera')}</span>
          • <span>${it.fecha || ''}</span>
        </div>
        <div class="text-sm whitespace-pre-wrap">${it.comentario || ''}</div>
      `;
      wrapper.appendChild(bubble);
      $chat.appendChild(wrapper);
    }
    $chat.scrollTop = $chat.scrollHeight;
  }

  async function abrirObservaciones(idOc) {
    openModalObs(idOc);
    renderChatSkeleton();
    try {
      const res = await fetch(`${CTRL_URL}?observaciones=${encodeURIComponent(idOc)}`, {
        credentials: 'same-origin'
      });
      if (!res.ok) throw 0;
      const ct = res.headers.get('content-type') || '';
      if (!ct.includes('application/json')) throw 0;
      const j = await res.json();
      const items = Array.isArray(j) ? j : (j.data ?? []);
      renderChat(items);
    } catch (e) {
      console.error(e);
      renderChat([]);
    }
  }

  // ================= MODAL DETALLE OC =================
  function ensureOCModal() {
    if (document.getElementById('modalOC')) return;
    const modal = document.createElement('div');
    modal.id = 'modalOC';
    modal.className = 'fixed inset-0 z-50 hidden';
    modal.innerHTML = `
      <div class="absolute inset-0 bg-black/40"></div>
      <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="w-full max-w-3xl bg-white rounded-lg shadow-xl overflow-hidden">
          <div class="flex items-center justify-between px-4 py-3 border-b">
            <h3 class="font-semibold text-gray-800">
              Detalle Orden <span id="ocTituloId" class="text-gray-500"></span>
            </h3>
            <button id="btnCerrarOC" class="text-gray-500 hover:text-gray-800" title="Cerrar">&times;</button>
          </div>

          <div id="ocResumen" class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-sm"></div>

          <div class="px-4 pb-4">
            <div class="overflow-x-auto border rounded-lg">
              <table class="min-w-full text-sm">
                <thead class="bg-gray-100">
                  <tr>
                    <th class="px-3 py-2">SKU</th>
                    <th class="px-3 py-2">Producto</th>
                    <th class="px-3 py-2">Total Producto</th>
                    <th class="px-3 py-2">IVA (%)</th>
                  </tr>
                </thead>
                <tbody id="ocItems" class="bg-white divide-y divide-gray-100"></tbody>
              </table>
            </div>
          </div>

        </div>
      </div>
    `;
    document.body.appendChild(modal);

    modal.querySelector('#btnCerrarOC').addEventListener('click', closeOCModal);
    modal.firstElementChild.addEventListener('click', closeOCModal);
  }

  function openOCSkeleton(idOc) {
    ensureOCModal();
    const $modal = document.getElementById('modalOC');
    $modal.classList.remove('hidden');
    document.getElementById('ocTituloId').textContent = `#${idOc}`;
    const $ocResumen = document.getElementById('ocResumen');
    const $ocItems   = document.getElementById('ocItems');
    $ocResumen.innerHTML = `<div class="col-span-1 md:col-span-2 text-center text-gray-500 py-6">Cargando...</div>`;
    $ocItems.innerHTML = '';
  }

  function closeOCModal() {
    const m = document.getElementById('modalOC');
    if (m) m.classList.add('hidden');
  }

  function renderOCDetalle(data) {
    const oc  = data?.oc || {};
    const its = Array.isArray(data?.items) ? data.items : [];

    const $ocResumen = document.getElementById('ocResumen');
    const $ocItems   = document.getElementById('ocItems');

    const rows = [
      ['Cliente', `${oc.cliente || '—'} (NIT ${oc.nit || '—'})`],
      ['Ejecutivo', oc.ejecutivo || '—'],
      ['Comprador', oc.comprador || '—'],
      ['Fecha', oc.fecha || '—'],
      ['Método de pago', oc.metodo_pago || '—'],
      ['Moneda', oc.Moneda || oc.moneda || '—'],
      ['Valor total', oc.Valor_total_oc != null ? fmtMoney.format(oc.Valor_total_oc) : '—'],
      ['IVA', oc.Valor_total_iva != null ? fmtMoney.format(oc.Valor_total_iva) : '—'],
      ['TRM', oc.TRM != null ? oc.TRM : '—'],
    ];

    $ocResumen.innerHTML = rows.map(([k, v]) => `
      <div class="grid grid-cols-3 gap-2">
        <div class="font-semibold text-gray-700 col-span-1">${k}</div>
        <div class="col-span-2">${v}</div>
      </div>
    `).join('');

    if (!its.length) {
      $ocItems.innerHTML = `<tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">Sin ítems</td></tr>`;
    } else {
      $ocItems.innerHTML = '';
      for (const it of its) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
          <td class="px-3 py-2">${it.sku || ''}</td>
          <td class="px-3 py-2">${it.nombre || it.producto || ''}</td>
          <td class="px-3 py-2">${fmtMoney.format(it.Total_producto || 0)}</td>
          <td class="px-3 py-2">${(it.iva ?? '') !== '' ? String(it.iva) : '—'}</td>
        `;
        $ocItems.appendChild(tr);
      }
    }
  }

  async function verOC(idOc) {
    openOCSkeleton(idOc);
    try {
      const r = await fetch(`${CTRL_DET}?id_oc=${encodeURIComponent(idOc)}`, { cache: 'no-store', credentials: 'same-origin' });
      const j = await r.json();
      if (!j?.success) throw new Error(j?.message || 'Error');
      renderOCDetalle(j.data);
    } catch (err) {
      console.error(err);
      const $ocResumen = document.getElementById('ocResumen');
      $ocResumen.innerHTML = `<div class="col-span-1 md:col-span-2 text-center text-red-600 py-6">
        No fue posible cargar el detalle de la OC.
      </div>`;
    }
  }

  // ================= Delegación de eventos =================
  // Botón “Ver (N)” observaciones
  $tbody.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.btn-ver-obs');
    if (!btn) return;
    const idOc = btn.getAttribute('data-oc');
    if (!idOc) return;
    abrirObservaciones(idOc);
  });

  // Botón “Ver” detalle OC
  $tbody.addEventListener('click', (ev) => {
    const btn = ev.target.closest('.btn-ver-oc');
    if (!btn) return;
    const idOc = btn.getAttribute('data-oc');
    if (!idOc) return;
    verOC(idOc);
  });

  // ================= Eventos filtros =================
  $form?.addEventListener('submit', (e) => {
    e.preventDefault();
    state.orden  = ($orden?.value || '').trim();
    state.estado = $estado?.value || '';
    state.pagina = 1;
    updateURL();
    cargarDatos();
  });

  $estado?.addEventListener('change', () => {
    state.estado = $estado.value || '';
    state.pagina = 1;
    updateURL();
    cargarDatos();
  });

  $orden?.addEventListener('input', debounce(() => {
    state.orden = ($orden.value || '').trim();
    state.pagina = 1;
    updateURL();
    cargarDatos();
  }, 500));

  // ================= Init =================
  window.addEventListener('DOMContentLoaded', async () => {
    syncFromURL();
    await cargarEstados();
    if (pendingEstadoValue && $estado.value !== pendingEstadoValue) $estado.value = pendingEstadoValue;
    cargarDatos();
  });
})();
