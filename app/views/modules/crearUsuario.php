<h2 class="text-3xl font-bold mb-6 text-gray-800">Gestión de Usuarios</h2>

<div class="grid grid-cols-1 md:grid-cols-3 gap-8">
  <!-- Crear usuario -->
  <div class="bg-white p-8 rounded shadow-md">
    <h3 class="text-xl font-semibold mb-4 text-blue-700">Crear Nuevo Usuario</h3>

    <div id="mensaje" class="mb-4"></div>

    <form id="formCrearUsuario" class="space-y-5">
      <div>
        <label class="block mb-1 font-medium">Usuario:</label>
        <input type="text" name="user" class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <div>
        <label class="block mb-1 font-medium">Contraseña:</label>
        <input type="password" name="pws" class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <div>
        <label class="block mb-1 font-medium">Rol:</label>
        <select name="rol" id="selectRoles" class="w-full border border-gray-300 rounded px-3 py-2" required>
          <option value="">Cargando roles...</option>
        </select>
      </div>

      <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded w-full">
        Crear Usuario
      </button>
    </form>
  </div>

  <!-- Actualizar contraseña -->
  <div class="bg-white p-8 rounded shadow-md">
    <h3 class="text-xl font-semibold mb-4 text-indigo-700">Actualizar Contraseña</h3>

    <div id="mensajeActualizar" class="mb-4"></div>

    <form id="formActualizarPassword" class="space-y-5">
      <div>
        <label class="block mb-1 font-medium">Usuario:</label>
        <input type="text" name="usuario" class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <div>
        <label class="block mb-1 font-medium">Nueva Contraseña:</label>
        <input type="password" name="nueva" class="w-full border border-gray-300 rounded px-3 py-2" required>
      </div>

      <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded w-full">
        Actualizar Contraseña
      </button>
    </form>
  </div>

  <!-- Asignar Marcas -->
  <div class="bg-white p-8 rounded shadow-md">
    <h3 class="text-xl font-semibold mb-4 text-green-700">Asignar Marcas a Usuario</h3>

    <div id="mensajeMarcas" class="mb-4"></div>

    <form id="formBuscarMarcas" class="mb-4">
      <label class="block mb-2 font-medium">Usuario:</label>
      <div class="flex gap-2">
        <input type="text" name="usuario_marcas" id="usuarioMarcas" class="flex-1 border border-gray-300 rounded px-3 py-2" required>
        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">
          Buscar
        </button>
      </div>
    </form>

    <form id="formAsignarMarcas" class="space-y-4 hidden">
      <div id="contenedorMarcas" class="max-h-48 overflow-y-auto border rounded p-3 space-y-2 text-sm">
        <!-- Checkboxes se insertan por JS -->
      </div>

      <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">
        Asignar Marcas
      </button>
    </form>
  </div>
</div>

<script src="static/js/usuario.js"></script>
