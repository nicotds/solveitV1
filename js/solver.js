// Flujo del pizarrón: Leer (IA) -> confirmar o corregir -> Resolver (IA).
// Usa Pizarron (pizarron.js) y las funciones de solucion.js.

const btnLeer = document.getElementById('btnLeer');
const btnTeclado = document.getElementById('btnTeclado');
const btnResolver = document.getElementById('btnResolver');
const avisoLectura = document.getElementById('avisoLectura');
const avisoResolver = document.getElementById('avisoResolver');
const panelConfirmar = document.getElementById('panelConfirmar');
const panelSolucion = document.getElementById('panelSolucion');
const campoExpresion = document.getElementById('campoExpresion');
const vistaPrevia = document.getElementById('vistaPrevia');
const listaDudas = document.getElementById('listaDudas');
const errorCampo = document.getElementById('errorCampo');

// Imagen de la última lectura (se guarda en el historial). null si se usó el teclado.
let imagenLeida = null;

// ---------- Utilidades ----------

function mostrarAviso(elemento, texto) {
  elemento.textContent = texto;
  elemento.hidden = texto === '';
}

// Cambia el botón a "cargando" (o lo devuelve a la normalidad)
function ponerCargando(boton, cargando, texto) {
  boton.disabled = cargando;
  boton.classList.toggle('cargando', cargando);
  boton.textContent = texto;
}

// Envía datos en JSON a un archivo PHP y devuelve su respuesta
async function enviar(url, datos) {
  try {
    const resp = await fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(datos)
    });
    if (resp.status === 401) window.location = 'login.php';   // la sesión expiró
    return await resp.json();
  } catch (err) {
    return { ok: false, mensaje: 'No se pudo contactar con el servidor. Revisa que Apache y MySQL estén encendidos.' };
  }
}

// Lo que escribió el usuario, sin espacios
function expresionActual() {
  return campoExpresion.value.replace(/\s+/g, '');
}

// Misma regla que php/validar.php: dígitos, x, + - * / ^ ( ) . = y sqrt
function expresionValida(expr) {
  const sinSqrt = expr.replace(/sqrt/g, '');
  return expr.length <= 100 &&
         /^[0-9x+\-*\/^().=]+$/.test(sinSqrt) &&
         (expr.match(/=/g) || []).length <= 1;
}

// ---------- Panel de confirmación ----------

function actualizarVistaPrevia() {
  const expr = expresionActual();
  const valida = expresionValida(expr);

  mostrarAviso(errorCampo, expr === '' || valida ? '' : 'Solo se permiten números, x, + - * / ^ ( ) . = y sqrt (máximo 100 caracteres).');
  btnResolver.disabled = !valida;
  renderKatex(vistaPrevia, aLatex(expr), true);
}

function abrirPanel(expresion, dudas) {
  campoExpresion.value = expresion;
  listaDudas.innerHTML = '';
  dudas.forEach(d => listaDudas.appendChild(crear('li', '', d)));
  document.getElementById('cajaDudas').hidden = dudas.length === 0;
  mostrarAviso(avisoResolver, '');
  panelConfirmar.hidden = false;
  panelSolucion.hidden = true;
  actualizarVistaPrevia();
  campoExpresion.focus();
}

campoExpresion.addEventListener('input', () => {
  actualizarVistaPrevia();
  panelSolucion.hidden = true;   // la solución mostrada ya no corresponde a lo escrito
});

// ---------- Botón Leer ----------

btnLeer.addEventListener('click', async () => {
  mostrarAviso(avisoLectura, '');
  if (Pizarron.estaVacio()) {
    mostrarAviso(avisoLectura, 'Primero escribe algo en el pizarrón.');
    return;
  }

  const imagen = Pizarron.exportarPNG();
  ponerCargando(btnLeer, true, 'Leyendo…');
  const datos = await enviar('php/leer.php', { imagen });
  ponerCargando(btnLeer, false, 'Leer');

  if (datos.ok) {
    imagenLeida = imagen;
    abrirPanel(datos.expresion, datos.dudas);
  } else {
    panelConfirmar.hidden = true;
    panelSolucion.hidden = true;
    mostrarAviso(avisoLectura, datos.mensaje);
  }
});

// Alternativa: escribir la expresión con el teclado
btnTeclado.addEventListener('click', () => {
  mostrarAviso(avisoLectura, '');
  imagenLeida = null;
  abrirPanel('', []);
});

// "Resolver de nuevo" desde el historial: la expresión llega en la URL (?e=2*x+3=11)
const expresionUrl = new URLSearchParams(window.location.search).get('e');
if (expresionUrl && expresionValida(expresionUrl)) {
  abrirPanel(expresionUrl, []);
}

// ---------- Botón Resolver ----------

btnResolver.addEventListener('click', async () => {
  mostrarAviso(avisoResolver, '');
  campoExpresion.readOnly = true;   // que no cambie mientras se resuelve
  ponerCargando(btnResolver, true, 'Resolviendo…');
  const datos = await enviar('php/resolver.php', { expresion: expresionActual(), imagen: imagenLeida });
  ponerCargando(btnResolver, false, 'Resolver');
  campoExpresion.readOnly = false;

  if (!datos.ok) {
    panelSolucion.hidden = true;
    mostrarAviso(avisoResolver, datos.mensaje);
    return;
  }

  mostrarSolucion(datos);

  const estado = document.getElementById('estadoGuardado');
  if (datos.id) {
    estado.textContent = '✓ Guardado en tu historial. ';
    const enlace = crear('a', '', 'Abrirlo');
    enlace.href = 'problema.php?id=' + datos.id;
    estado.appendChild(enlace);
  } else {
    estado.textContent = 'No se pudo guardar en el historial.';
  }
  panelSolucion.scrollIntoView({ behavior: 'smooth', block: 'start' });
});
