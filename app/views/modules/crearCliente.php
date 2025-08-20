<h2 class="text-3xl font-bold mb-6 text-gray-800">Registrar Cliente</h2>

<div id="mensajeCliente" class="mb-4"></div>

<form id="formCrearCliente" class="bg-white p-8 rounded shadow-md space-y-5 max-w-xl">
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
      <label class="block font-medium mb-1">NIT:</label>
      <input type="text" name="nit" class="w-full border border-gray-300 rounded px-3 py-2" required>
    </div>

    <div>
      <label class="block font-medium mb-1">Nombre Empresa:</label>
      <input type="text" name="nombre_empresa" class="w-full border border-gray-300 rounded px-3 py-2" required>
    </div>

    <div>
      <label class="block font-medium mb-1">Correo:</label>
      <input type="email" name="correo" class="w-full border border-gray-300 rounded px-3 py-2" required>
    </div>

    <div>
      <label class="block font-medium mb-1">Celular:</label>
      <input type="text" name="celular" class="w-full border border-gray-300 rounded px-3 py-2" required>
    </div>

    <div>
      <label class="block font-medium mb-1">Departamento:</label>
      <input type="text" name="departamento" class="w-full border border-gray-300 rounded px-3 py-2" required>
    </div>

    <div>
      <label class="block font-medium mb-1">Ciudad:</label>
      <input type="text" name="ciudad" class="w-full border border-gray-300 rounded px-3 py-2" required>
    </div>

    <div class="md:col-span-2">
      <label class="block font-medium mb-1">Dirección:</label>
      <input type="text" name="direccion" class="w-full border border-gray-300 rounded px-3 py-2" required>
    </div>
  </div>

  <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded w-full">
    Registrar Cliente
  </button>
</form>

<script src="static/js/cliente.js"></script>
