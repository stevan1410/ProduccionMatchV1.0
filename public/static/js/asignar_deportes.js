document.addEventListener('DOMContentLoaded', () => {
  const formBuscar    = document.getElementById('formBuscarRegistro');
  const inputCedula   = document.getElementById('cedulaBuscar');
  const msgBuscar     = document.getElementById('msgBuscar');

  const formAsignar   = document.getElementById('formAsignarDeportes');
  const inputIdReg    = document.getElementById('idRegistro');
  const selectDeps    = document.getElementById('selectDeportes');
  const inputNovedad  = document.getElementById('novedad');
  const msgAsignar    = document.getElementById('msgAsignar');

  // 1) Cargar lista de deportes en el <select>
  fetch('../app/controller/DeporteController.php')
    .then(res => res.json())
    .then(list => {
      list.forEach(d => {
        const opt = document.createElement('option');
        opt.value = d.id_deporte;  // Correcto: el valor debe ser el id_deporte
        opt.text  = d.nom_deporte; // Correcto: el texto debe ser el nom_deporte
        selectDeps.append(opt);
      });
    })
    .catch(console.error);

  // 2) Buscar id_registro por cédula
  formBuscar.addEventListener('submit', async e => {
    e.preventDefault();
    msgBuscar.textContent = '';
    formAsignar.style.display = 'none';
    inputIdReg.value = '';
    try {
      const ced = inputCedula.value.trim();
      const res = await fetch(`../app/controller/ObtenerRegistroController.php?cedula=${encodeURIComponent(ced)}`);
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const json = await res.json();
      if (!json.success) throw new Error(json.message);

      // llenamos el campo y mostramos el form de deportes
      inputIdReg.value = json.data.id_registro;
      formAsignar.style.display = 'block';
    } catch (err) {
      msgBuscar.textContent = '❌ ' + err.message;
    }
  });

  // 3) Enviar asignación de deportes
  formAsignar.addEventListener('submit', async e => {
    e.preventDefault();
    msgAsignar.textContent = '';

    const id_registro = inputIdReg.value;
    const selected    = Array.from(selectDeps.selectedOptions).map(o => o.value);  // Esto obtiene los ID de los deportes seleccionados
    const novedad     = inputNovedad.value.trim();

    if (!id_registro || selected.length === 0) {
      msgAsignar.textContent = '❌ Debes seleccionar el registro y al menos un deporte.';
      return;
    }

    try {
      const res = await fetch('../app/controller/AsignarDeporteController.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id_registro, deportes: selected, novedad })
      });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);
      const json = await res.json();
      if (!json.success) throw new Error(json.message);

      msgAsignar.className = 'text-green-600';
      msgAsignar.textContent = '✅ ' + json.message;
      formAsignar.reset();
      formAsignar.style.display = 'none';
    } catch (err) {
      msgAsignar.className = 'text-red-600';
      msgAsignar.textContent = '❌ ' + err.message;
    }
  });
});
