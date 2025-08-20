
(function () {
  const modal        = document.getElementById('modal');
  const modalTitle   = document.getElementById('modalTitle');
  const downloadLink = document.getElementById('downloadLink');
  const uploadForm   = document.getElementById('uploadForm');
  const uploadMsg    = document.getElementById('uploadMsg');

  let currentType = '';

  // Rutas de plantillas y endpoints
  const config = {
    productos:  { title: 'Cargar Productos',   link: 'assets/Plantilla_de_Productos.csv',   endpoint: '../app/controller/CargarProductosController.php' },
    clientes:   { title: 'Cargar Clientes',     link: 'assets/Plantilla_de_Clientes.csv',    endpoint: '../app/controller/CargarClientesController.php' },
    visitantes: { title: 'Cargar Visitantes',   link: 'assets/Plantilla_de_Visitantes.csv',  endpoint: '../app/controller/CargarVisitantesController.php' },
    submarcas:  { title: 'Cargar Submarcas',    link: 'assets/Plantilla_de_Submarcas.csv',   endpoint: '../app/controller/CargarSubmarcasController.php' },
    usuarios:   { title: 'Cargar Usuarios',     link: 'assets/Plantilla_de_Usuarios.csv',    endpoint: '../app/controller/CargarUsuariosController.php' }
  };

  function openModal(type) {
    currentType = type;
    modalTitle.textContent = config[type].title;
    downloadLink.href = config[type].link;
    modal.classList.remove('hidden');
  }

  function closeModal() {
    modal.classList.add('hidden');
    if (uploadForm) uploadForm.reset();
    uploadMsg.textContent = '';
    uploadMsg.className = 'text-sm text-center';
  }

  // ------- SUBMIT (único listener) -------
  async function handleSubmit(e) {
    e.preventDefault();
    const file = document.getElementById('csvFile').files[0];
    uploadMsg.textContent = '';
    if (!file) { uploadMsg.textContent = '❌ Selecciona un CSV.'; return; }

    try {
      const text = await file.text();
      const rows = parseCSV(text);

      const res  = await fetch(config[currentType].endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ rows })
      });
      const json = await res.json();

      const { imported = 0, inserted = 0, updated = 0, errors = [] } = json;

      if (errors.length === 0) {
        uploadMsg.className = 'text-green-600';
        uploadMsg.textContent = `✅ Importados ${imported} (insertados ${inserted}, actualizados ${updated}).`;
      } else {
        const detalle = renderErrorDetails(errors);
        const filas   = compactRanges(errors.map(e => e.row));
        uploadMsg.className = 'text-yellow-700';
        uploadMsg.innerHTML = `
          ✅ Importados ${imported} (insertados ${inserted}, actualizados ${updated}).<br>
          ❗ <b>${errors.length}</b> fila(s) no se importaron: ${filas}.
          <details class="mt-2">
            <summary class="cursor-pointer underline">Ver detalle</summary>
            <ul class="list-disc ml-5 mt-2">${detalle}</ul>
          </details>`;
      }

      uploadForm.reset();

    } catch (err) {
      uploadMsg.className = 'text-red-600';
      uploadMsg.textContent = '❌ ' + (err?.message || 'Error al procesar el archivo');
    }
  }

  // ------- Helpers -------
  function parseCSV(text) {
    const lines = text.split(/\r?\n/).filter(l => l.trim() !== '');
    if (lines.length === 0) return [];
    const header = lines.shift().split(',').map(h => h.trim());
    return lines.map(line => {
      const cols = line.split(',').map(c => c.trim());
      const obj = {};
      header.forEach((h, i) => obj[h] = cols[i] ?? '');
      return obj;
    });
  }

  function compactRanges(nums) {
    const a = [...new Set(nums)].sort((x, y) => x - y);
    if (a.length === 0) return '';
    const out = [];
    let start = a[0], prev = a[0];
    for (let i = 1; i < a.length; i++) {
      const n = a[i];
      if (n === prev + 1) { prev = n; continue; }
      out.push(start === prev ? `${start}` : `${start}-${prev}`);
      start = prev = n;
    }
    out.push(start === prev ? `${start}` : `${start}-${prev}`);
    return out.join(', ');
  }

  function renderErrorDetails(errors) {
    const byMsg = {};
    errors.forEach(e => {
      byMsg[e.error] = byMsg[e.error] || [];
      byMsg[e.error].push(e.row);
    });
    return Object.entries(byMsg)
      .map(([msg, rows]) => `<li>${msg}: ${compactRanges(rows)}</li>`)
      .join('');
  }

  // Registrar 1 solo listener
  if (uploadForm) uploadForm.addEventListener('submit', handleSubmit);

  // Exponer para onclick del HTML
  window.openModal = openModal;
  window.closeModal = closeModal;
})();

