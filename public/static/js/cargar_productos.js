document.addEventListener('DOMContentLoaded', () => {
  const fileInput = document.getElementById('productosFile');
  const uploadBtn = document.getElementById('uploadBtn');
  const msgDiv    = document.getElementById('uploadMsg');

  uploadBtn.addEventListener('click', async () => {
    msgDiv.textContent = '';
    msgDiv.className   = 'text-sm text-center';

    if (!fileInput.files.length) {
      msgDiv.textContent = '❌ Selecciona un archivo primero.';
      msgDiv.classList.add('text-red-600');
      return;
    }

    const file = fileInput.files[0];
    const formData = new FormData();
    formData.append('file', file);

    uploadBtn.disabled = true;
    uploadBtn.textContent = 'Procesando...';

    try {
      const res = await fetch('../app/controller/CargarProductosController.php', {
        method: 'POST',
        body: formData
      });
      if (!res.ok) throw new Error(`HTTP ${res.status}`);

      const result = await res.json();

      if (result.success) {
        msgDiv.textContent = '✅ ' + result.message;
        msgDiv.classList.add('text-green-600');
        fileInput.value = '';
      } else {
        msgDiv.textContent = '❌ ' + result.message;
        msgDiv.classList.add('text-red-600');
      }
    } catch (err) {
      console.error('Error subiendo archivo:', err);
      msgDiv.textContent = '❌ Error al procesar el archivo.';
      msgDiv.classList.add('text-red-600');
    } finally {
      uploadBtn.disabled = false;
      uploadBtn.textContent = 'Subir y Procesar';
    }
  });
});
