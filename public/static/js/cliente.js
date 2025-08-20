document.getElementById('formCrearCliente').addEventListener('submit', async function (e) {
  e.preventDefault();

  const form = e.target;
  const formData = new FormData(form);

  // Mostrar los datos enviados (debug opcional)
  // for (let [key, value] of formData.entries()) console.log(`${key}: ${value}`);

  try {
    const response = await fetch('app/controller/ClienteController.php', {
      method: 'POST',
      body: formData
    });

    const result = await response.json();

    const mensajeDiv = document.getElementById('mensajeCliente');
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
    console.error('Error al enviar datos al servidor:', error);
    document.getElementById('mensajeCliente').innerHTML =
      `<div class="p-3 rounded bg-red-100 text-red-800 border border-red-400">
        Error de conexión con el servidor.
      </div>`;
  }
});
