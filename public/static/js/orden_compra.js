// OC con moneda COP/USD (TRM), método de pago auto (por NIT) y pagos mixtos

document.addEventListener('DOMContentLoaded', () => {
  /* ================== refs UI ================== */
  const formOrden        = document.getElementById('form-orden');

  const ejecutivoInput   = document.getElementById('ejecutivo');

  const nitInput         = document.getElementById('nitInput');
  const btnBuscarNit     = document.getElementById('btnBuscarNit');

  const compradorSelect  = document.getElementById('compradorSelect');
  const compradorNombreH = document.getElementById('compradorNombre'); // puede no existir

  const metodoPagoInput  = document.getElementById('metodoPago'); // INPUT readonly

  const monedaSel        = document.getElementById('moneda');
  const trmWrapper       = document.getElementById('trmWrapper');
  const trmInput         = document.getElementById('trm');

  const btnAddRow        = document.getElementById('btnAddRow');
  const btnGuardarOrden  = document.getElementById('btnGuardarOrden');

  // totales ocultos
  const hiddenTotalOC    = document.getElementById('valor_total_oc');
  const hiddenTotalIVA   = document.getElementById('valor_total_iva');

  /* ================== util moneda ================== */
  const isUSD   = () => (monedaSel?.value || 'COP') === 'USD';
  const symbol  = () => (isUSD() ? 'US$' : '$');
  const trmVal  = () => parseFloat(trmInput?.value || '0') || 0;

  /* ================== Cargar ejecutivo ================== */
  fetch('../app/controller/ObtenerPerfilController.php')
    .then(res => res.ok ? res.json() : Promise.reject(`HTTP ${res.status}`))
    .then(json => { if (json.success && ejecutivoInput) ejecutivoInput.value = json.data?.nombreperfil || ''; })
    .catch(err => console.error('Error obteniendo perfil:', err));

  /* ================== Buscar compradores por NIT ================== */
  async function loadCompradores(nit) {
    if (!compradorSelect) return;
    compradorSelect.innerHTML = '<option>Cargando…</option>';
    try {
      const res  = await fetch(`../app/controller/VisitantePorNitController.php?nit=${encodeURIComponent(nit)}`);
      const json = await res.json();
      if (!json.success) throw new Error(json.message);

      compradorSelect.innerHTML = '<option value="">-- Selecciona comprador --</option>';
      (json.data || []).forEach(v => {
        const opt = document.createElement('option');
        opt.value = v.cedula;
        opt.textContent = v.nombre_completo;
        compradorSelect.appendChild(opt);
      });
    } catch (e) {
      console.error('Error cargando compradores:', e);
      compradorSelect.innerHTML = '<option>Error al cargar</option>';
    }
  }

  // Guardar el nombre visible del comprador (si existe el hidden)
  compradorSelect?.addEventListener('change', () => {
    if (!compradorNombreH) return;
    const opt = compradorSelect.options[compradorSelect.selectedIndex];
    compradorNombreH.value = opt ? opt.textContent : '';
  });

  /* ================== Método de pago por NIT ================== */
  async function loadMetodoPago(nit) {
    if (!metodoPagoInput) return;
    try {
      const res  = await fetch(`../app/controller/ClienteMetodoPagoController.php?nit=${encodeURIComponent(nit)}`);
      const json = await res.json();
      if (!json.success) throw new Error(json.message || 'No se pudo obtener método de pago');
      metodoPagoInput.value = (json.metodo_pago || '').toLowerCase(); // 'contado'|'credito'|'mixto'|''
      refreshPagoUI(); // muestra/oculta UI de mixto según valor
    } catch (e) {
      console.error('Metodo de pago:', e);
      metodoPagoInput.value = '';
      refreshPagoUI();
    }
  }

  // Buscar por tipeo (3+ dígitos)
  let debounce;
  nitInput?.addEventListener('input', () => {
    clearTimeout(debounce);
    const term = nitInput.value.trim();
    if (term.length < 3) return;
    debounce = setTimeout(() => {
      loadCompradores(term);
      loadMetodoPago(term);
    }, 300);
  });

  // Buscar por botón
  btnBuscarNit?.addEventListener('click', () => {
    const term = nitInput.value.trim();
    if (term.length < 3) return alert('Ingresa al menos 3 dígitos de NIT.');
    loadCompradores(term);
    loadMetodoPago(term);
  });

  /* ================== Moneda / TRM ================== */
  function initMonedaUI() {
    monedaSel?.addEventListener('change', () => {
      if (isUSD()) trmWrapper.classList.remove('hidden');
      else { trmWrapper.classList.add('hidden'); trmInput.value = ''; }

      document.querySelectorAll('.monedaTag').forEach(s => s.textContent = symbol());
      calcularTotalOrden();
    });
    trmInput?.addEventListener('input', () => {
      if (!isUSD()) return;
      calcularTotalOrden();
    });
  }

  /* ================== Pagos (mixto) ================== */
  let mixtoBox, inpContado, inpCredito, lblSumError;

  function refreshPagoUI() {
    if (!metodoPagoInput) return;
    if (metodoPagoInput.value !== 'mixto') {
      if (mixtoBox) mixtoBox.remove();
      mixtoBox = null;
      return;
    }
    if (!mixtoBox) {
      mixtoBox = document.createElement('div');
      mixtoBox.className = 'mt-3 p-3 border rounded bg-gray-50 space-y-2';
      mixtoBox.innerHTML = `
        <div class="font-medium text-gray-700">Distribución de pago (mixto)</div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
          <label class="block text-sm">
            <span>Monto Contado (<span class="monedaTag">${symbol()}</span>)</span>
            <input id="monto_contado" type="number" min="0" step="0.01" class="w-full mt-1 px-3 py-2 border rounded" />
          </label>
          <label class="block text-sm">
            <span>Monto Crédito (<span class="monedaTag">${symbol()}</span>)</span>
            <input id="monto_credito" type="number" min="0" step="0.01" class="w-full mt-1 px-3 py-2 border rounded" />
          </label>
        </div>
        <div id="mixto_error" class="text-sm text-red-600 hidden">La suma debe ser igual al total de la orden.</div>
      `;
      formOrden.appendChild(mixtoBox);
      inpContado  = document.getElementById('monto_contado');
      inpCredito  = document.getElementById('monto_credito');
      lblSumError = document.getElementById('mixto_error');

      const sync = () => validarMixto();
      inpContado.addEventListener('input', sync);
      inpCredito.addEventListener('input', sync);
    }
    // Sugerir 50/50
    const { totalMoneda } = totalesActuales();
    inpContado.value = (totalMoneda / 2).toFixed(2);
    inpCredito.value = (totalMoneda / 2).toFixed(2);
    validarMixto();
  }

  function validarMixto() {
    if (!mixtoBox) return true;
    const { totalMoneda } = totalesActuales();
    const c = parseFloat(inpContado.value || '0') || 0;
    const r = parseFloat(inpCredito.value || '0') || 0;
    const ok = Math.abs((c + r) - totalMoneda) < 0.01;
    lblSumError.classList.toggle('hidden', ok);
    return ok;
  }

  function initPagosUI() {
    refreshPagoUI(); // depende del valor cargado desde el cliente
  }

  /* ================== Filas de detalle ================== */
  function addRow() {
    const tbody = document.getElementById('table-body');
    if (!tbody) return;

    const tr = document.createElement('tr');
    tr.className = 'border border-black';
    tr.innerHTML = `
      <td class="border border-black px-2 py-1">
        <div class="flex gap-1">
          <input name="sku[]" class="sku w-full px-1 py-1 border border-black rounded"
                 onkeydown="if(event.key==='Enter'){event.preventDefault(); window.__buscarSKU(this)}"/>
          <button type="button" onclick="window.__buscarSKU(this)"
                  class="px-2 border border-black rounded bg-gray-100 hover:bg-gray-200">🔍</button>
        </div>
      </td>
      <td class="border border-black px-2 py-1">
        <input name="nombre[]" readonly class="w-full px-1 py-1 border border-black rounded bg-gray-100"/>
      </td>
      <td class="border border-black px-2 py-1">
        <input name="cantidad[]" type="number" min="1" value="1"
               class="w-16 px-1 py-1 border border-black rounded"
               oninput="window.__updateRowSubtotals(this)"/>
      </td>
      <td class="border border-black px-2 py-1">
        <select name="iva[]" class="w-16 px-1 py-1 border border-black rounded"
                onchange="window.__updateRowSubtotals(this)">
          <option value="19">19%</option>
          <option value="0">0%</option>
        </select>
      </td>
      <td class="border border-black px-2 py-1">
        <div class="flex items-center gap-1">
          <input name="valor_unitario[]" type="number" min="0" step="0.01" value="0.00"
                 class="w-24 px-1 py-1 border border-black rounded"
                 oninput="window.__updateRowSubtotals(this)"/>
          <span class="text-xs monedaTag">${symbol()}</span>
        </div>
      </td>
      <td class="border border-black px-2 py-1 text-right">
        <span class="subtotal-producto">0.00</span> <span class="text-xs monedaTag">${symbol()}</span>
      </td>
      <td class="border border-black px-2 py-1 text-right">
        <span class="subtotal-iva">0.00</span> <span class="text-xs monedaTag">${symbol()}</span>
      </td>
      <td class="border border-black px-2 py-1 text-center">
        <button type="button" onclick="window.__removeRow(this)"
                class="px-2 border border-black rounded text-red-600 hover:text-red-800">🗑️</button>
      </td>
    `;
    tbody.appendChild(tr);
    calcularTotalOrden();
  }

  function buscarSKU(el) {
    const row = el.closest('tr');
    const skuInput = row?.querySelector('.sku');
    if (!row || !skuInput) return;

    const sku = skuInput.value.trim();
    if (!sku) return alert('Por favor ingresa un SKU.');

    fetch(`../app/controller/ProductoController.php?sku=${encodeURIComponent(sku)}`)
      .then(res => res.ok ? res.json() : Promise.reject(`HTTP ${res.status}`))
      .then(json => {
        if (!json.success) throw new Error(json.message || 'Producto no encontrado');
        const p = json.data;
        row.querySelector('input[name="nombre[]"]').value         = p.nombre;
        row.querySelector('input[name="valor_unitario[]"]').value = parseFloat(p.valor_unitario || '0').toFixed(2);
        updateRowSubtotals(row.querySelector('input[name="valor_unitario[]"]'));
      })
      .catch(err => {
        console.error(err);
        alert(err.message || 'Producto no encontrado.');
      });
  }

  function updateRowSubtotals(el) {
    const row    = el.closest('tr');
    if (!row) return;

    const qty    = parseFloat(row.querySelector('input[name="cantidad[]"]').value) || 0;
    const val    = parseFloat(row.querySelector('input[name="valor_unitario[]"]').value) || 0;
    const ivaPct = parseFloat(row.querySelector('select[name="iva[]"]').value) || 0;

    const base = qty * val;
    const iva  = base * (ivaPct / 100);

    row.querySelector('.subtotal-producto').textContent = base.toFixed(2);
    row.querySelector('.subtotal-iva').textContent      = iva.toFixed(2);

    calcularTotalOrden();
  }

  function removeRow(btn) {
    const tr = btn.closest('tr');
    if (tr) tr.remove();
    calcularTotalOrden();
  }

  /* ================== Totales ================== */
  function totalesActuales() {
    let sumBase = 0, sumIva = 0;
    document.querySelectorAll('#table-body tr').forEach(row => {
      const base = parseFloat(row.querySelector('.subtotal-producto').textContent) || 0;
      const iva  = parseFloat(row.querySelector('.subtotal-iva').textContent) || 0;
      sumBase += base; sumIva += iva;
    });
    const totalMoneda = sumBase + sumIva;                   // en USD o COP según selección
    const totalCOP    = isUSD() ? totalMoneda * trmVal() : totalMoneda;
    const ivaCOP      = isUSD() ? sumIva * trmVal() : sumIva;
    const baseCOP     = isUSD() ? sumBase * trmVal() : sumBase;
    return { sumBase, sumIva, totalMoneda, baseCOP, ivaCOP, totalCOP };
  }

  function calcularTotalOrden() {
    const totalEl = document.getElementById('totalOrden');
    if (!totalEl) return;

    if (isUSD() && trmVal() <= 0) {
      totalEl.textContent = 'TRM requerida';
      syncTotalesHiddenInputs(0, 0);
      return;
    }

    const { totalMoneda, sumIva, totalCOP, ivaCOP } = totalesActuales();

    if (isUSD()) {
      totalEl.textContent = `US$ ${totalMoneda.toFixed(2)}  (~ $${totalCOP.toFixed(2)} COP)`;
      syncTotalesHiddenInputs(totalMoneda, sumIva); // guardamos en moneda seleccionada
    } else {
      totalEl.textContent = `$${totalCOP.toFixed(2)}`;
      syncTotalesHiddenInputs(totalCOP, ivaCOP);    // guardamos en COP
    }

    if (metodoPagoInput?.value === 'mixto' && mixtoBox) {
      const half = (totalMoneda / 2).toFixed(2);
      if (!document.activeElement || (document.activeElement !== inpContado && document.activeElement !== inpCredito)) {
        inpContado.value = half;
        inpCredito.value = half;
      }
      validarMixto();
    }

    document.querySelectorAll('.monedaTag').forEach(s => s.textContent = symbol());
  }

  function syncTotalesHiddenInputs(totOrden = 0, totIVA = 0) {
    if (hiddenTotalOC)  hiddenTotalOC.value  = Number(totOrden).toFixed(2);
    if (hiddenTotalIVA) hiddenTotalIVA.value = Number(totIVA).toFixed(2);
  }

  /* ================== Envío ================== */
  async function enviarFormulario() {
    if (isUSD() && trmVal() <= 0) {
      alert('Debe ingresar la TRM para órdenes en USD.');
      trmInput?.focus();
      return;
    }
    if (metodoPagoInput && metodoPagoInput.value === 'mixto' && !validarMixto()) {
      alert('La suma de Contado + Crédito debe ser igual al total de la orden.');
      return;
    }

    const btn = btnGuardarOrden;
    if (btn) { btn.disabled = true; btn.textContent = 'Guardando…'; }

    // Construir pagos_json
    const pagos = [];
    const { totalMoneda } = totalesActuales();
    const trmActual = isUSD() ? trmVal() : 1;

    const pushPago = (tipo, montoMoneda) => {
      pagos.push({
        tipo_pago: tipo,                                 // 'contado' | 'credito'
        monto: Number(montoMoneda),                      // en moneda seleccionada
        moneda: isUSD() ? 'USD' : 'COP',
        trm: trmActual,
        monto_cop: Number(isUSD() ? montoMoneda * trmActual : montoMoneda)
      });
    };

    const metodo = (metodoPagoInput?.value || '').toLowerCase();
    if (!metodo) {
      alert('El método de pago del cliente no está definido.');
      if (btn) { btn.disabled = false; btn.textContent = 'Guardar Orden'; }
      return;
    }

    switch (metodo) {
      case 'contado':
        pushPago('contado', totalMoneda);
        break;
      case 'credito':
        pushPago('credito', totalMoneda);
        break;
      case 'mixto': {
        const contado = parseFloat(inpContado?.value || '0') || 0;
        const credito = parseFloat(inpCredito?.value || '0') || 0;
        pushPago('contado', contado);
        pushPago('credito', credito);
        break;
      }
      default:
        alert('Método de pago no válido.');
        if (btn) { btn.disabled = false; btn.textContent = 'Guardar Orden'; }
        return;
    }

    // FormData + pagos_json
    const fd = new FormData(formOrden);
    fd.append('pagos_json', JSON.stringify(pagos));

    try {
      const res  = await fetch('../app/controller/OrdenCompraController.php', { method: 'POST', body: fd });
      const json = await res.json();

      if (!json?.success) {
        alert('Error: ' + (json?.message || 'No se pudo crear la orden.'));
        if (btn) { btn.disabled = false; btn.textContent = 'Guardar Orden'; }
        return;
      }

      // Registrar pagos
      const idOc = json.id_oc || json.data?.id_oc;
      if (idOc && Array.isArray(pagos) && pagos.length) {
        const fdPag = new FormData();
        fdPag.append('id_oc', String(idOc));
        fdPag.append('pagos_json', JSON.stringify(pagos));

        const resPag = await fetch('../app/controller/PagoOrdenCompraController.php', { method: 'POST', body: fdPag });
        const jPag   = await resPag.json();

        if (!jPag?.success) {
          alert('Orden creada, pero los pagos no se guardaron: ' + (jPag?.message || ''));
          if (btn) { btn.disabled = false; btn.textContent = 'Guardar Orden'; }
          return;
        }
      }

      alert(json.message || 'Orden creada y pagos registrados.');
      // location.href = '...?mod=ordenes';
    } catch (e) {
      console.error(e);
      alert('Error de conexión o respuesta inválida.');
    } finally {
      if (btn) { btn.disabled = false; btn.textContent = 'Guardar Orden'; }
    }
  }

  /* ================== Enlaces de UI (¡lo que faltaba!) ================== */
  btnAddRow?.addEventListener('click', addRow);
  btnGuardarOrden?.addEventListener('click', enviarFormulario);

  // Si alguien hace submit al form (Enter), evitamos POST normal y usamos JS:
  formOrden?.addEventListener('submit', (e) => {
    e.preventDefault();
    enviarFormulario();
  });

  /* ================== Inicialización ================== */
  initMonedaUI();
  initPagosUI();
  addRow();
  calcularTotalOrden();

  /* ================== Exponer funciones al HTML (si usas inline) ================== */
  window.addRow                   = addRow;
  window.enviarFormulario         = enviarFormulario;
  window.__buscarSKU              = buscarSKU;         // llamados desde los botones de fila
  window.__updateRowSubtotals     = updateRowSubtotals;
  window.__removeRow              = removeRow;
});
