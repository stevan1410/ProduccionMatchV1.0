<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.tailwindcss.com"></script>

<style>
    html, body {
      height: 100%;
      margin: 0;
      padding: 0;
      background: linear-gradient(180deg, #FFFBE6, #F6F3DF);
      background-attachment: fixed;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    /* Campos auto-rellenados por el sistema */
    .auto-filled{
      background-color:#D9E0CE !important;
      color:#1f2937 !important;
      border-color:#024014 !important;
      font-weight:600;
    }

    /* Cabecera tabla */
    .table-header{ background-color:#024014; color:#fff; }

    /* Botones */
    .btn-primary{
      background:linear-gradient(180deg,#024014,#01300E); color:#fff; transition:.2s;
    }
    .btn-primary:hover{ transform:scale(1.05); box-shadow:0 4px 12px rgba(0,0,0,.2); }

    .btn-secondary{
      background:linear-gradient(180deg,#7B8E64,#5F6E4B); color:#fff; transition:.2s;
    }
    .btn-secondary:hover{ transform:scale(1.05); box-shadow:0 4px 12px rgba(0,0,0,.15); }

    /* Filas alternas y hover */
    #table-body tr:nth-child(even){ background-color:#F8F6EB; }
    #table-body tr:hover{ background-color:#EEEBD8; }

    /* Inputs */
    input, select{ transition:.2s; }
    input:hover, select:hover{ border-color:#024014 !important; }
  </style>


<div class="py-10 px-4">
    <div class="max-w-6xl mx-auto p-8 rounded-2xl shadow-2xl border border-[#AFA981] bg-white">

      <h1 class="text-3xl font-extrabold text-center mb-10 flex justify-center items-center gap-3 border-b-2 pb-4" style="color:#024014; border-color:#AFA981;">
        <i class="fas fa-file-alt" style="color:#024014;"></i>
        Formulario - Orden de Compra
      </h1>

      <form id="form-orden" method="POST" action="../app/controller/OrdenCompraController.php" class="space-y-8">

        <!-- Cabecera OC -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
          <!-- Ejecutivo (auto) -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Ejecutivo</label>
            <input
              type="text" id="ejecutivo" name="ejecutivo" readonly
              class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg auto-filled focus:ring-2 focus:ring-[#024014]"
              value="<?php echo htmlspecialchars($_SESSION['nombreperfil'] ?? ''); ?>"
            />
          </div>

          <!-- NIT -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">NIT</label>
            <div class="flex">
              <input
                type="text" id="nitInput" name="nit"
                class="flex-1 px-3 py-2 border-2 border-[#7B8E64] rounded-l-lg bg-[#F8F6EB] focus:ring-2 focus:ring-[#024014]"
                placeholder="Ingrese NIT..."
              />
              <button type="button" id="btnBuscarNit" class="px-4 border-2 border-[#7B8E64] rounded-r-lg btn-secondary">
                <i class="fa-solid fa-magnifying-glass"></i>
              </button>
            </div>
          </div>

          <!-- Comprador -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Comprador</label>
            <select
              id="compradorSelect" name="comprador"
              class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg bg-[#F8F6EB] focus:ring-2 focus:ring-[#024014]"
            >
              <option value="">-- Selecciona comprador --</option>
            </select>
          </div>

          <!-- Moneda -->
          <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Moneda</label>
            <select
              id="moneda" name="moneda"
              class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg bg-[#F8F6EB] focus:ring-2 focus:ring-[#024014]"
            >
              <option value="COP" selected>COP</option>
              <option value="USD">USD</option>
            </select>
          </div>

          <!-- TRM (solo USD) -->
          <div id="trmWrapper" class="hidden">
            <label class="block text-sm font-semibold text-gray-700 mb-1">TRM</label>
            <input
              type="number" step="0.01" id="trm" name="trm" placeholder="Tasa representativa del mercado"
              class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg bg-[#F8F6EB] focus:ring-2 focus:ring-[#024014]"
            />
          </div>

          <!-- Método de pago (auto desde cliente) -->
<div>
  <label class="block text-sm font-semibold text-gray-700 mb-1">Método de Pago</label>
  <input
    type="text"
    id="metodoPago"
    name="metodo_pago"
    class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg auto-filled focus:ring-2 focus:ring-[#024014]"
    placeholder=""
    readonly
  />
</div>


          <!-- Observaciones -->
          <div class="md:col-span-3">
            <label class="block text-sm font-semibold text-gray-700 mb-1">Observaciones</label>
            <textarea
              id="observacion" name="observacion" rows="3" placeholder="Notas adicionales para esta orden..."
              class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg bg-white focus:ring-2 focus:ring-[#024014]"></textarea>
          </div>
        </div>

        <!-- Tabla productos -->
        <div class="overflow-x-auto w-full rounded-lg border border-[#7B8E64] shadow-md">
          <table class="min-w-full text-sm text-left">
            <thead class="table-header uppercase text-xs">
              <tr>
                <th class="px-4 py-3">SKU</th>
                <th class="px-4 py-3">Nombre</th>
                <th class="px-4 py-3">Cantidad</th>
                <th class="px-4 py-3">IVA %</th>
                <th class="px-4 py-3">Valor Unitario</th>
                <th class="px-4 py-3">Subtotal Prod.</th>
                <th class="px-4 py-3">IVA</th>
                <th class="px-4 py-3 text-center">Eliminar</th>
              </tr>
            </thead>
            <tbody id="table-body"></tbody>
          </table>
        </div>

        <!-- Totales -->
        <div class="text-right font-bold text-xl" style="color:#024014;">
          Total Orden: <span id="totalOrden" style="color:#7B8E64;">$0.00</span>
        </div>

        <!-- Hidden totals -->
        <input type="hidden" id="valor_total_oc"  name="valor_total_oc"  value="0">
        <input type="hidden" id="valor_total_iva" name="valor_total_iva" value="0">

        <!-- Botones -->
        <div class="flex justify-between items-center flex-wrap gap-4">
          <button type="button" id="btnAddRow" class="px-6 py-2 rounded-full shadow-lg flex items-center gap-2 btn-secondary">
            <i class="fas fa-plus-circle"></i> Agregar Fila
          </button>

          <button type="button" id="btnGuardarOrden" class="px-8 py-2 rounded-full shadow-lg btn-primary">
            Guardar Orden
          </button>
        </div>

        <!-- Pago mixto -->
        <div id="pagoMixtoWrapper" class="rounded-lg border-2 border-[#7B8E64] shadow-md bg-[#F8F6EB] p-6 space-y-4 hidden">
          <h2 class="text-lg font-bold mb-4 flex items-center gap-2" style="color:#024014;">
            <i class="fas fa-wallet"></i> Distribución de pago (mixto)
          </h2>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
              <label class="block text-sm font-semibold mb-1" style="color:#024014;">Monto Contado (US$)</label>
              <input type="number" step="0.01"
                     class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg bg-white focus:ring-2 focus:ring-[#024014]"/>
            </div>
            <div>
              <label class="block text-sm font-semibold mb-1" style="color:#024014;">Monto Crédito (US$)</label>
              <input type="number" step="0.01"
                     class="w-full px-3 py-2 border-2 border-[#7B8E64] rounded-lg bg-white focus:ring-2 focus:ring-[#024014]"/>
            </div>
          </div>
        </div>

      </form>
    </div>
  </div>

<script src="static/js/orden_compra.js"></script>

