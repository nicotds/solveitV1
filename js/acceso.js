// Inicio de sesión y registro: solo mejora la experiencia. La validación de verdad la hace PHP.

// ---------- 1. Mostrar u ocultar la contraseña ----------
document.querySelectorAll('.ver-clave').forEach(boton => {
  const campo = document.getElementById(boton.dataset.campo);
  boton.addEventListener('click', () => {
    const mostrar = campo.type === 'password';
    campo.type = mostrar ? 'text' : 'password';
    boton.textContent = mostrar ? 'Ocultar' : 'Ver';
  });
});

// ---------- 2. Registro: avisar si las contraseñas coinciden ----------
const nota = document.getElementById('notaClaves');
if (nota) {
  const clave = document.getElementById('clave');
  const clave2 = document.getElementById('clave2');

  const revisar = () => {
    if (clave2.value === '') {
      nota.textContent = '';
    } else {
      nota.textContent = clave.value === clave2.value ? '✓ Las contraseñas coinciden.' : 'Todavía no coinciden.';
    }
  };
  clave.addEventListener('input', revisar);
  clave2.addEventListener('input', revisar);
}
