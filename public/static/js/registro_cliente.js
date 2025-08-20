// public/static/js/registro_visitante.js
// Ajustado a FK por NOMBRE: tipo_cliente y tipo_documento.
// Cambios clave:
//  - TipoCliente => usa nombres (value = nombre_cliente)
//  - TipoDocumento => usa nombres (value = nombre_documento)
//  - POST Cliente => envia "tipo_cliente" (no id_tipo_cliente)
//  - POST Visitante => apunta a DetalleVisitanteController.php

document.addEventListener('DOMContentLoaded', () => {
  const tipoSel     = document.getElementById('tipoClienteSelect');
  const deporteSel  = document.getElementById('deporteSelect');
  const nitVisInput = document.getElementById('nitVisitante');
  const nitVisList  = document.getElementById('nitVisitanteSuggestions');
  const formCliente = document.getElementById('formCliente');
  const msgCliente  = document.getElementById('msgCliente');
  const formVisit   = document.getElementById('formVisitante');
  const msgVisit    = document.getElementById('msgVisitante');
  const tallaSel    = document.getElementById('tallaSelect');
  let debounceTimer;

  // ---------- Poblar Tipo de Documento (por nombre) ----------
  async function populateTipoDocumento() {
    try {
      const res = await fetch('../app/controller/TipoDocumentoNombreController.php');
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const items = await res.json(); // e.g. ["Cédula de ciudadanía", "Pasaporte", ...]
      const tipoDocSelect = document.getElementById('tipoDocumentoSelect');
      items.forEach(nombre => {
        const opt = document.createElement('option');
        opt.value       = nombre;  // value = nombre_documento
        opt.textContent = nombre;
        tipoDocSelect.appendChild(opt);
      });
    } catch (err) {
      console.error('Error cargando tipos de documento:', err);
    }
  }

  // ---------- Poblar Tipo de Cliente (por nombre) ----------
  async function populateTipoCliente() {
    try {
      const res = await fetch('../app/controller/TipoClienteNombreController.php');
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const items = await res.json(); // e.g. ["Canal Distribuidor","Prensa","Fabricante"]
      items.forEach(nombre => {
        const opt = document.createElement('option');
        opt.value       = nombre;  // value = nombre_cliente
        opt.textContent = nombre;
        tipoSel.appendChild(opt);
      });
    } catch (err) {
      console.error('Error cargando tipos de cliente:', err);
    }
  }

  // ---------- Poblar Deportes (solo nombres) ----------
  async function populateDeportes() {
    try {
      const res = await fetch('../app/controller/DeporteNombreController.php');
      if (!res.ok) throw new Error(`HTTP ${res.status}: ${res.statusText}`);
      const list = await res.json(); // ["Atletismo","Billar",...]
      list.forEach(nombre => {
        const opt = document.createElement('option');
        opt.value       = nombre;
        opt.textContent = nombre;
        deporteSel.appendChild(opt);
      });
    } catch (err) {
      console.error('Error cargando deportes:', err);
    }
  }

  // Inicializar combos
  populateTipoDocumento();
  populateTipoCliente();
  populateDeportes();

  // ---------- Reglas de talla para Atletismo ----------
  deporteSel.addEventListener('change', () => {
    if ((deporteSel.value || '').toLowerCase() === 'atletismo') {
      tallaSel.disabled = false;
      tallaSel.required = true;
    } else {
      tallaSel.disabled = true;
      tallaSel.required = false;
      tallaSel.value    = '';
    }
  });

  // ---------- Sugerencias NIT (autocompletar) ----------
  nitVisInput.addEventListener('input', () => {
    const term = nitVisInput.value.trim();
    clearTimeout(debounceTimer);
    nitVisList.innerHTML = '';

    if (term.length < 3) {
      nitVisList.classList.add('hidden');
      return;
    }

    debounceTimer = setTimeout(async () => {
      try {
        const res = await fetch(`../app/controller/ClienteController.php?q=${encodeURIComponent(term)}`);
        if (!res.ok) throw new Error(res.statusText);
        const items = await res.json();
        if (!items.length) {
          nitVisList.classList.add('hidden');
          return;
        }
        items.forEach(c => {
          const li = document.createElement('li');
          li.textContent = `${c.nit} – ${c.nombre_empresa}`;
          li.className = 'px-4 py-2 hover:bg-gray-200 cursor-pointer';
          li.addEventListener('mousedown', () => {
            nitVisInput.value = c.nit;
            nitVisList.classList.add('hidden');
          });
          nitVisList.appendChild(li);
        });
        nitVisList.classList.remove('hidden');
      } catch (err) {
        console.error('Error fetch NITs:', err);
      }
    }, 300);
  });

  nitVisInput.addEventListener('blur', () => {
    setTimeout(() => nitVisList.classList.add('hidden'), 100);
  });

  // ---------- Envío Cliente (usa tipo_cliente por nombre) ----------
  formCliente.addEventListener('submit', async e => {
    e.preventDefault();
    msgCliente.textContent = '';
    msgCliente.className   = 'text-center text-sm mt-2';

    const payload = {
      nit:             formCliente.nit.value.trim(),
      nombre_empresa:  formCliente.nombre_empresa.value.trim(),
      departamento:    formCliente.departamento.value.trim(),
      ciudad:          formCliente.ciudad.value.trim(),
      direccion:       formCliente.direccion.value.trim(),
      metodo_pago:     formCliente.metodo_pago ? formCliente.metodo_pago.value.trim() : '',
      // CAMBIO: enviar "tipo_cliente" (nombre), no "id_tipo_cliente"
      tipo_cliente:    formCliente.tipo_cliente.value
    };

    try {
      const res  = await fetch('../app/controller/ClienteController.php', {
        method:  'POST',
        headers: {'Content-Type':'application/json'},
        body:    JSON.stringify(payload)
      });
      const json = await res.json();
      msgCliente.textContent = json.message;
      msgCliente.classList.add(json.success ? 'text-green-600' : 'text-red-600');
      if (json.success) formCliente.reset();
    } catch (err) {
      msgCliente.textContent = 'Error de comunicación.';
      msgCliente.classList.add('text-red-600');
      console.error(err);
    }
  });

  // ---------- Envío Visitante (apunta a DetalleVisitanteController) ----------
  formVisit.addEventListener('submit', async e => {
    e.preventDefault();
    msgVisit.textContent = '';
    msgVisit.className   = 'text-center text-sm mt-2';

    const deporteVal = (deporteSel.value || '').toLowerCase();
    if (deporteVal === 'atletismo' && !tallaSel.value) {
      msgVisit.textContent = 'La talla de camiseta es obligatoria para Atletismo.';
      msgVisit.classList.add('text-red-600');
      return;
    }

    const data = {};
    new FormData(formVisit).forEach((val, key) => data[key] = val);

    try {
      const res  = await fetch('../app/controller/DetalleVisitanteController.php', {
        method:  'POST',
        headers: {'Content-Type':'application/json'},
        body:    JSON.stringify(data)
      });
      const json = await res.json();
      msgVisit.textContent = json.message;
      msgVisit.classList.add(json.success ? 'text-green-600' : 'text-red-600');
      if (json.success) {
        formVisit.reset();
        tallaSel.disabled = true;
        tallaSel.value    = '';
      }
    } catch (err) {
      msgVisit.textContent = 'Error de comunicación.';
      msgVisit.classList.add('text-red-600');
      console.error(err);
    }
  });
});
