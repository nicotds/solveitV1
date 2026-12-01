// Funciones compartidas por el pizarrón, el historial y la página de un problema:
// convertir expresiones a LaTeX, dibujarlas con KaTeX y mostrar una solución.

// Crea un elemento con texto seguro (textContent nunca interpreta HTML)
function crear(etiqueta, clase, texto) {
  const el = document.createElement(etiqueta);
  if (clase) el.className = clase;
  if (texto !== undefined) el.textContent = texto;
  return el;
}

// Convierte nuestra sintaxis (2*x^2, sqrt(16)) a LaTeX para mostrarla con KaTeX.
function aLatex(expr) {
  let salida = '';
  const pila = [];              // qué cierra cada paréntesis: ')' o '}'
  for (let i = 0; i < expr.length; i++) {
    if (expr.startsWith('sqrt(', i)) {
      salida += '\\sqrt{'; pila.push('}'); i += 4;
    } else if (expr[i] === '^' && expr[i + 1] === '(') {
      salida += '^{'; pila.push('}'); i += 1;
    } else if (expr[i] === '^') {
      // potencia de un número o de x: 2^10 -> 2^{10}
      const m = expr.slice(i + 1).match(/^(-?\d+\.?\d*|x)/);
      if (m) { salida += '^{' + m[1] + '}'; i += m[1].length; } else { salida += '^'; }
    } else if (expr[i] === '(') {
      salida += '('; pila.push(')');
    } else if (expr[i] === ')') {
      salida += pila.length ? pila.pop() : ')';
    } else if (expr[i] === '*') {
      salida += '\\cdot ';
    } else {
      salida += expr[i];
    }
  }
  return salida;
}

function renderKatex(elemento, latex, modoBloque) {
  try {
    katex.render(latex, elemento, { throwOnError: false, displayMode: modoBloque });
  } catch (e) {
    elemento.textContent = latex;
  }
}

// La IA a veces envuelve el LaTeX en $...$; se lo quitamos
function limpiarLatex(l) {
  return String(l || '').replace(/^\s*(\$\$?|\\\()/, '').replace(/(\$\$?|\\\))\s*$/, '').trim();
}

// Dibuja una lista de expresiones (elementos con data-expr="2*x+3=11")
function renderizarExpresiones(selector) {
  document.querySelectorAll(selector).forEach(el => renderKatex(el, aLatex(el.dataset.expr), false));
}

// Rellena el panel de php/parcial_solucion.php. d = { resultado, pasos, resumen }
function mostrarSolucion(d) {
  const listaPasos = document.getElementById('listaPasos');
  listaPasos.innerHTML = '';

  d.pasos.forEach(p => {
    const li = crear('li');
    li.appendChild(crear('strong', '', p.titulo));
    if (p.latex) {
      const formula = crear('div', 'formula');
      renderKatex(formula, limpiarLatex(p.latex), true);
      li.appendChild(formula);
    }
    if (p.explicacion) li.appendChild(crear('p', 'explicacion', p.explicacion));
    listaPasos.appendChild(li);
  });

  document.getElementById('resultadoFinal').textContent = d.resultado;
  document.getElementById('resumenFinal').textContent = d.resumen;
  document.getElementById('panelSolucion').hidden = false;
}
