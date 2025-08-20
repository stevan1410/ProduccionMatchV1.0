// public/static/js/registro_visitante.js
document.addEventListener('DOMContentLoaded', () => {
  const deporteSel  = document.getElementById('deporteSelect');
  const nitInput    = document.getElementById('nitVisitante');
  const nitList     = document.getElementById('nitVisitanteSuggestions');
  const formVisit   = document.getElementById('formVisitante');
  const msgVisit    = document.getElementById('msgVisitante');
  const tallaSel    = document.getElementById('tallaSelect');
  let debounceTimer;

  // Tipos de documento (por NOMBRE)
  async function populateTipoDocumento() {
    try {
      const res = await fetch('../app/controller/TipoDocumentoNombreController.php');
      const items = await res.json(); // ["Cédula...", "Pasaporte", ...]
      const sel = document.getElementById('tipoDocumentoSelect');
      items.forEach(n => {
        const opt = document.createElement('option');
        opt.value = n; opt.textContent = n;
        sel.appendChild(opt);
      });
    } catch (e) { console.error(e); }
  }

  // Deportes (solo nombres)
  async function populateDeportes() {
    try {
      const res = await fetch('../app/controller/DeporteNombreController.php');
      const list = await res.json(); // ["Atletismo", "Billar", ...]
      list.forEach(nombre => {
        const opt = document.createElement('option');
        opt.value = nombre; opt.textContent = nombre;
        deporteSel.appendChild(opt);
      });
    } catch (e) { console.error(e); }
  }

  // Init combos
  populateTipoDocumento();
  populateDeportes();

  // Reglas talla para Atletismo
  deporteSel.addEventListener('change', () => {
    if ((deporteSel.value || '').toLowerCase() === 'atletismo') {
      tallaSel.disabled = false; tallaSel.required = true;
    } else {
      tallaSel.disabled = true; tallaSel.required = false; tallaSel.value = '';
    }
  });

  // Autocomplete NIT
  nitInput.addEventListener('input', () => {
    const term = nitInput.value.trim();
    clearTimeout(debounceTimer); nitList.innerHTML = '';
    if (term.length < 3) { nitList.classList.add('hidden'); return; }
    debounceTimer = setTimeout(async () => {
      try {
        const res = await fetch(`../app/controller/ClienteController.php?q=${encodeURIComponent(term)}`);
        const items = await res.json();
        if (!items.length) { nitList.classList.add('hidden'); return; }
        items.forEach(c => {
          const li = document.createElement('li');
          li.textContent = `${c.nit} – ${c.nombre_empresa}`;
          li.className   = 'px-4 py-2 hover:bg-gray-200 cursor-pointer';
          li.addEventListener('mousedown', () => { nitInput.value = c.nit; nitList.classList.add('hidden'); });
          nitList.appendChild(li);
        });
        nitList.classList.remove('hidden');
      } catch (e) { console.error(e); }
    }, 300);
  });
  nitInput.addEventListener('blur', () => setTimeout(() => nitList.classList.add('hidden'), 100));

  // Envío Visitante (forzamos null en campos removidos)
  formVisit.addEventListener('submit', async e => {
    e.preventDefault();
    msgVisit.textContent = '';
    msgVisit.className   = 'text-center text-sm mt-2';

    const data = {};
    new FormData(formVisit).forEach((v,k) => data[k]=v);

    // Campos removidos -> enviar explícitamente como null
    data.como_llegara     = null;
    data.tipo_usuario     = null;
    data.canal_autorizado = null;

    // Si NO es Atletismo, talla null
    if ((data.deporte || '').toLowerCase() !== 'atletismo') {
      data.talla_camiseta = null;
    }

    try {
      const res  = await fetch('../app/controller/DetalleVisitanteController.php', {
        method:  'POST',
        headers: {'Content-Type':'application/json'},
        body:    JSON.stringify(data)
      });
      const json = await res.json();
      msgVisit.textContent = json.message || (json.success ? 'OK' : 'Error');
      msgVisit.classList.add(json.success ? 'text-green-600' : 'text-red-600');
      if (json.success) { formVisit.reset(); tallaSel.disabled = true; }
    } catch (err) {
      msgVisit.textContent = 'Error de comunicación.';
      msgVisit.classList.add('text-red-600');
      console.error(err);
    }
  });
});
