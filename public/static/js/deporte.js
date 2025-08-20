// public/static/js/deportes.js
document.addEventListener('DOMContentLoaded', () => {
  const cedulaInput   = document.querySelector('#formDeportes input[name="cedula_participante"]');
  const buscarBtn     = document.querySelector('#buscarRegistroBtn');
  const idRegInput    = document.querySelector('#formDeportes input[name="id_registro"]');
  const selectDeportes= document.getElementById('selectDeportes');
  const novedadInput  = document.querySelector('#formDeportes input[name="novedad"]');
  const msgDiv        = document.getElementById('mensajeDeporte');
  const form          = document.getElementById('formDeportes');

  // 1) Carga lista de deportes
  fetch('../app/controller/DeporteController.php')
    .then(r => r.json())
    .then(arr => {
      arr.forEach(d => {
        const opt = document.createElement('option');
        opt.value   = d.id_deporte;
        opt.textContent = d.nombre;
        selectDeportes.appendChild(opt);
      });
    })
    .catch(() => {
      msgDiv.textContent = '❌ No se pudieron cargar los deportes.';
    });

  // 2) Buscar ID registro por cédula
  buscarBtn.addEventListener('click', async () => {
    const ced = cedulaInput.value.trim();
    msgDiv.textContent = '';
    if (!ced) return msgDiv.textContent = '❌ Ingresa una cédula.';

    try {
      const res  = await fetch(`../app/controller/ObtenerRegistroController.php?cedula=${encodeURIComponent(ced)}`);
      const json = await res.json();
      if (!json.success) throw new Error(json.message);
      idRegInput.value = json.id_registro;
      form.querySelector('button[type="submit"]').disabled = false;
    } catch (err) {
      msgDiv.textContent = `❌ ${err.message}`;
    }
  });

  // 3) Enviar asignación de deportes
  form.addEventListener('submit', async e => {
    e.preventDefault();
    msgDiv.textContent = '';

    const ced       = cedulaInput.value.trim();
    const deportes  = Array.from(selectDeportes.selectedOptions).map(o => o.value);
    const novedad   = novedadInput.value.trim();

    if (!ced || deportes.length === 0) {
      return msgDiv.textContent = '❌ Debes indicar cédula y al menos un deporte.';
    }

    try {
      const res  = await fetch('../app/controller/RegistroDeporteController.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ cedula, deportes, novedad })
      });
      const json = await res.json();
      if (!json.success) throw new Error(json.message);
      msgDiv.textContent = '✅ Deportes guardados correctamente.';
      form.reset();
      selectDeportes.selectedIndex = -1;
      form.querySelector('button[type="submit"]').disabled = true;
    } catch (err) {
      msgDiv.textContent = `❌ ${err.message}`;
    }
  });

  // Deshabilita el botón hasta que tengamos un registro
  form.querySelector('button[type="submit"]').disabled = true;
});
