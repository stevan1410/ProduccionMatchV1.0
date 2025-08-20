// public/static/js/oc-listado.js
(() => {
  const CTRL = '../app/controller/OCListadoController.php';

  const $form       = document.getElementById('filtrosForm');
  const $tbody      = document.getElementById('tabla-aprobaciones');
  const $paginacion = document.getElementById('paginacion');

  let currentPage = 1;

  const fmtCOP = (n) =>
    new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 })
      .format(Number(n || 0));

  function getFilters() {
    const fd = new FormData($form);
    return {
      filtro_orden: (fd.get('filtro_orden') || '').trim(),
      nit: (fd.get('nit') || '').trim(),
      estado: (fd.get('estado') || '').trim(), // vacío = todos
      orden: (fd.get('orden') || 'desc').trim(),
    };
  }

  function estadoToBadgeClasses(estado) {
    const e = String(estado || '').toLowerCase();
    if (e === 'aprobado')   return 'bg-green-100 text-green-800';
    if (e === 'pendiente')  return 'bg-yellow-100 text-yellow-800';
    if (e === 'en estudio') return 'bg-blue-100 text-blue-800';
    return 'bg-red-100 text-red-800'; // rechazado u otros
  }

  function renderRows(items) {
    $tbody.innerHTML = '';

    if (!Array.isArray(items) || !items.length) {
      $tbody.innerHTML = `
        <tr><td colspan="10" class="px-3 py-4 text-center text-gray-500">Sin resultados</td></tr>`;
      return;
    }

    for (const it of items) {
      const id_oc   = it.id_oc ?? it.oc_id ?? it.id ?? '';
      const orden   = `OC-${id_oc}`;
      const nit     = it.nit ?? '';
      const cliente = it.cliente ?? it.nombre_cliente ?? '—';

      // soporta distintos nombres que pueden venir del controller
      const monto   = it.monto ?? it.total ?? it.Valor_total_oc ?? 0;
      const forma   = it.forma_pago ?? it.metodo_pago ?? '—';
      const estado  = String(it.estado || '').toLowerCase();
      const aprPor  = (it.aprobado_por ?? it.usuario ?? it.user ?? '').toString().trim();
      const fecha   = it.fecha ?? it.fecha_aprobacion ?? '—';

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="px-3 py-1 font-bold">${orden}</td>
        <td class="px-3 py-1">${nit || '—'}</td>
        <td class="px-3 py-1">${cliente}</td>
        <td class="px-3 py-1">${fmtCOP(monto)}</td>
        <td class="px-3 py-1">${forma}</td>
        <td class="px-3 py-1">
          <span class="px-2 py-1 rounded-full text-xs font-semibold ${estadoToBadgeClasses(estado)}">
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
        <td class="px-3 py-1">${aprPor || '—'}</td>
        <td class="px-3 py-1">${fecha}</td>
        <td class="px-3 py-1 text-center">—</td>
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
    const f  = getFilters();
    const qs = new URLSearchParams({
      action: 'list',
      page: String(currentPage),
      filtro_orden: f.filtro_orden,
      nit: f.nit,
      estado: f.estado,
      orden: f.orden,
    });

    try {
      const res  = await fetch(`${CTRL}?${qs.toString()}`, { cache: 'no-store' });
      const json = await res.json();
      if (!json?.success) throw new Error(json?.message || 'Error');

      const d = json.data || {};
      renderRows(d.items || []);
      renderPagination({
        page: Number(d.page || 1),
        total: Number(d.total || 0),
        per_page: Number(d.per_page || 15),
      });
    } catch (err) {
      console.error(err);
      renderRows([]);
      renderPagination({ page: 1, total: 0, per_page: 15 });
    }
  }

  $form?.addEventListener('submit', (e) => {
    e.preventDefault();
    currentPage = 1;
    loadTable();
  });

  // Primera carga
  loadTable();
})();
