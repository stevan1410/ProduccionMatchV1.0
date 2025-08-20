// =======================
// Llenar select de roles
// =======================
document.addEventListener('DOMContentLoaded', async () => {
  const selectRoles = document.getElementById('selectRoles');
  try {
    const res  = await fetch('/eventmatch/app/controller/RolesController.php');
    const data = await res.json();

    if (data.success) {
      selectRoles.innerHTML = '<option value="">-- Selecciona un rol --</option>';
      data.roles.forEach(rol => {
        const option = document.createElement('option');
        option.value       = rol.id_rol;
        option.textContent = rol.rol;
        selectRoles.appendChild(option);
      });
    } else {
      selectRoles.innerHTML = '<option disabled>Error al cargar roles</option>';
    }
  } catch (err) {
    console.error('Error al cargar roles:', err);
    selectRoles.innerHTML = '<option disabled>Error de conexión</option>';
  }
});

// ===================
// Crear nuevo usuario
// ===================
document.getElementById('formCrearUsuario').addEventListener('submit', async function (e) {
  e.preventDefault();
  const form     = e.target;
  const formData = new FormData(form);

  try {
    const response = await fetch('/eventmatch/app/controller/UsuarioController.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    const mensajeDiv = document.getElementById('mensaje');

    mensajeDiv.innerHTML = `<div class="p-3 rounded ${
      result.success
        ? 'bg-green-100 text-green-800 border border-green-400'
        : 'bg-red-100 text-red-800 border border-red-400'
    }">${result.message}</div>`;

    if (result.success) {
      form.reset();
      setTimeout(() => mensajeDiv.innerHTML = '', 3000);
    }
  } catch (error) {
    document.getElementById('mensaje').innerHTML =
      `<div class="p-3 rounded bg-red-100 text-red-800 border border-red-400">
         Error al procesar la respuesta del servidor.
       </div>`;
    console.error('Error al convertir a JSON:', error);
  }
});

// =========================
// Actualizar contraseña
// =========================
document.getElementById('formActualizarPassword').addEventListener('submit', async function (e) {
  e.preventDefault();
  const form     = e.target;
  const formData = new FormData(form);

  try {
    const response = await fetch('/eventmatch/app/controller/UsuarioActualizarPassword.php', {
      method: 'POST',
      body: formData
    });
    const result = await response.json();
    const mensajeDiv = document.getElementById('mensajeActualizar');

    mensajeDiv.innerHTML = `<div class="p-3 rounded ${
      result.success
        ? 'bg-green-100 text-green-800 border border-green-400'
        : 'bg-red-100 text-red-800 border border-red-400'
    }">${result.message}</div>`;

    if (result.success) {
      form.reset();
      setTimeout(() => mensajeDiv.innerHTML = '', 3000);
    }
  } catch (error) {
    document.getElementById('mensajeActualizar').innerHTML =
      `<div class="p-3 rounded bg-red-100 text-red-800 border border-red-400">
         Error al procesar la respuesta del servidor.
       </div>`;
    console.error('Error en JS:', error);
  }
});
// ==============================
// Buscar usuario y cargar submarcas (por NOMBRE, no por ID)
// ==============================
document.addEventListener('DOMContentLoaded', () => {
  const formBuscar   = document.getElementById('formBuscarMarcas');
  const formAsignar  = document.getElementById('formAsignarMarcas');
  const contenedor   = document.getElementById('contenedorMarcas');
  const mensaje      = document.getElementById('mensajeMarcas');
  const inputUsuario = document.getElementById('usuarioMarcas');

  if (!formBuscar || !formAsignar || !contenedor || !mensaje || !inputUsuario) return;

  formBuscar.addEventListener('submit', async (e) => {
    e.preventDefault();
    const usuario = inputUsuario.value.trim();
    if (!usuario) {
      mensaje.innerHTML = `<div class="text-red-600 text-sm">Debe ingresar un usuario válido.</div>`;
      return;
    }

    try {
      // El controlador index() ahora devuelve:
      // { success:true, submarcas:[{nombre, marca?, unidad?}, ...], asignadas:["Submarca X", ...] }
      const res    = await fetch(`/eventmatch/app/controller/AsignarSubmarcaController.php?usuario=${encodeURIComponent(usuario)}`);
      const result = await res.json();

      contenedor.innerHTML = '';
      mensaje.innerHTML    = '';

      if (result.success && Array.isArray(result.submarcas)) {
        const asignadas = Array.isArray(result.asignadas) ? result.asignadas : [];

        // crea un checkbox por cada submarca (value = NOMBRE)
        result.submarcas.forEach((sm, idx) => {
          const nombre = sm.nombre;                // <- pk real
          const pretty = sm.nombre;                // puedes armar "sm.nombre - sm.unidad" si quieres
          const idDom  = `submarca-${idx}`;

          const cb  = document.createElement('input');
          cb.type   = 'checkbox';
          cb.name   = 'submarcas[]';
          cb.value  = nombre;                      // <- enviamos el nombre
          cb.id     = idDom;
          if (asignadas.includes(nombre)) cb.checked = true;

          const label = document.createElement('label');
          label.htmlFor = idDom;
          label.className = 'flex items-center gap-2 my-1';
          label.appendChild(cb);
          label.appendChild(document.createTextNode(pretty));

          contenedor.appendChild(label);
        });

        formAsignar.classList.remove('hidden');
      } else {
        mensaje.innerHTML = `<div class="text-red-600 text-sm">${
          result.message || 'No se encontraron submarcas.'
        }</div>`;
      }
    } catch (err) {
      console.error('Error en JS:', err);
      mensaje.innerHTML = `<div class="text-red-600 text-sm">❌ Error de conexión o respuesta inválida.</div>`;
    }
  });

  // ===========================
  // Enviar asignación de submarcas (por NOMBRE)
  // ===========================
  formAsignar.addEventListener('submit', async (e) => {
    e.preventDefault();
    const usuario = inputUsuario.value.trim();
    if (!usuario) return;

    const formData = new FormData(formAsignar);
    formData.append('usuario_submarcas', usuario);

    try {
      const response = await fetch('/eventmatch/app/controller/AsignarSubmarcaController.php', {
        method: 'POST',
        body: formData
      });
      const result = await response.json();

      mensaje.innerHTML = `<div class="p-3 rounded ${
        result.success
          ? 'bg-green-100 text-green-800 border border-green-400'
          : 'bg-red-100 text-red-800 border border-red-400'
      }">${result.message}</div>`;

      if (result.success) {
        setTimeout(() => (mensaje.innerHTML = ''), 3000);
      }
    } catch (err) {
      console.error('Error al asignar submarcas:', err);
      mensaje.innerHTML =
        `<div class="p-3 rounded bg-red-100 text-red-800 border border-red-400">
           No se pudo asignar submarcas.
         </div>`;
    }
  });
});
