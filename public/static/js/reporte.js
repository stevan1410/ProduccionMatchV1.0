document.addEventListener('DOMContentLoaded', async () => {
  const tbody = document.getElementById('bodyClientes');
  let registros = [];

  try {
    const res = await fetch(`../app/controller/clienteReporteController.php?marca_id=${marcaId}`);

    registros = await res.json();

    registros.slice(0, 10).forEach(reg => {
      const row = document.createElement('tr');
      row.innerHTML = `
        <td class="border px-2 py-1">${reg.cedula}</td>
        <td class="border px-2 py-1">${reg.nombre_apellidos}</td>
        <td class="border px-2 py-1">${reg.empresa}</td>
        <td class="border px-2 py-1">${reg.nit}</td>
        <td class="border px-2 py-1">${reg.cargo}</td>
        <td class="border px-2 py-1">${reg.deporte}</td>
        <td class="border px-2 py-1">${reg.celular}</td>
        <td class="border px-2 py-1">${reg.correo}</td>
        <td class="border px-2 py-1">${reg.fecha_asignacion}</td>
      `;
      tbody.appendChild(row);
    });

    document.getElementById('btnExportar').addEventListener('click', () => exportarCSV(registros));

  } catch (err) {
    alert("Error cargando datos del servidor.");
    console.error(err);
  }
});

function exportarCSV(datos) {
  const headers = ["Cedula", "Nombre", "Empresa", "NIT", "Cargo", "Deporte", "Celular", "Correo", "Fecha Registro"];
  const filas = datos.map(d => [
    d.cedula, d.nombre_apellidos, d.empresa, d.nit, d.cargo,
    d.deporte, d.celular, d.correo, d.fecha_asignacion
  ]);

  const contenido = [headers, ...filas].map(f => f.map(c => `"${(c ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
  const blob = new Blob([contenido], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);

  const a = document.createElement('a');
  a.href = url;
  a.download = `clientes_marca_${marcaId}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
}
