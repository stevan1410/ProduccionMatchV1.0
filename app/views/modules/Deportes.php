<!-- Fuente moderna -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">

<h2 class="titulo-pagina">
  <span class="icono">🏅</span> Asignar Deportes a Participante
</h2>

<form id="formBuscarRegistro" class="tarjeta">
  <label class="block">
    <span class="text-sm text-gray-700">Cédula del Participante:</span>
    <div class="input-wrapper">
      <span class="icono-input">🔍</span>
      <input type="text" id="cedulaBuscar" placeholder="Escribe la cédula" required>
    </div>
  </label>

  <button type="submit" class="btn-principal">
    Buscar
  </button>

  <p id="msgBuscar" class="mensaje"></p>
</form>

<form id="formAsignarDeportes" class="tarjeta hidden">
  <label class="block">
    <span class="text-sm text-gray-700">ID Registro:</span>
    <input type="text" id="idRegistro" readonly>
  </label>

  <label class="block">
    <span class="text-sm text-gray-700">Selecciona Deportes:</span>
    <select id="selectDeportes" multiple required></select>
    <small class="text-gray-500">Usa Ctrl o Cmd para seleccionar varios</small>
  </label>

  <label class="block">
    <span class="text-sm text-gray-700">Novedad (opcional):</span>
    <input type="text" id="novedad" placeholder="Alguna observación…">
  </label>

  <button type="submit" class="btn-principal">
    Guardar Deportes
  </button>

  <p id="msgAsignar" class="mensaje"></p>
</form>

<style>
  html, body {
    margin: 0;
    padding: 0;
    height: 100%;
    min-height: 100%;
    background: linear-gradient(to bottom, #F9F6F9, #DCC5D5);
    background-attachment: fixed;
    font-family: 'Poppins', sans-serif;
  }

  #app, .main-wrapper, .content-wrapper {
    background: transparent !important;
    min-height: 100%;
  }

  .titulo-pagina {
    text-align: center;
    font-size: 2rem;
    font-weight: 600;
    color: #83536F; /* tono medio de la paleta */
    margin-bottom: 2rem;
    margin-top: 1rem;
  }

  .titulo-pagina .icono {
    font-size: 1.5rem;
    margin-right: 0.5rem;
    color: #9B6787; /* color de acento */
  }

  .tarjeta {
    max-width: 500px;
    margin: 1rem auto;
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0px 4px 12px rgba(0,0,0,0.08);
    border: 1px solid #EBDFE8;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }

  .tarjeta:hover {
    transform: translateY(-2px);
    box-shadow: 0px 6px 16px rgba(0,0,0,0.12);
  }

  .input-wrapper {
    position: relative;
    margin-top: 0.5rem;
  }

  .input-wrapper input,
  select {
    width: 100%;
    padding: 0.6rem 0.8rem 0.6rem 2rem;
    border: 1px solid #EBDFE8;
    border-radius: 8px;
    font-size: 0.95rem;
    outline: none;
    transition: border-color 0.2s;
  }

  .input-wrapper input:focus,
  select:focus {
    border-color: #AA7799;
  }

  .icono-input {
    position: absolute;
    top: 50%;
    left: 0.6rem;
    transform: translateY(-50%);
    font-size: 1rem;
    color: #9B6787;
  }

  .btn-principal {
    background-color: #AA7799;
    color: white;
    padding: 0.7rem 1rem;
    border-radius: 8px;
    font-weight: 600;
    width: 100%;
    margin-top: 1rem;
    border: none;
    cursor: pointer;
    transition: background-color 0.2s;
  }

  .btn-principal:hover {
    background-color: #83536F;
  }

  .mensaje {
    text-align: center;
    font-size: 0.85rem;
    color: #666;
    margin-top: 0.5rem;
  }
</style>
<script>
  document.addEventListener("DOMContentLoaded", () => {
  const cedulaInput = document.getElementById("cedulaBuscar");
  const msgBuscar = document.getElementById("msgBuscar");

  cedulaInput.addEventListener("input", function () {
    // Elimina cualquier carácter que no sea número y limita a 15 dígitos
    this.value = this.value.replace(/\D/g, "").slice(0, 15);

    // Mensaje de error si intenta ingresar letras o caracteres especiales
    if (this.value.length < this.maxLength && /\D/.test(this.value)) {
      msgBuscar.textContent = "Solo se permiten números.";
      msgBuscar.style.color = "red";
    } else {
      msgBuscar.textContent = "";
    }
  });
});

</script>
<script src="static/js/asignar_deportes.js"></script>
