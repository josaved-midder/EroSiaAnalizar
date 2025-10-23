// auth-nav.js - consulta session_status.php y actualiza la nav en páginas HTML
fetch('session_status.php', {credentials: 'same-origin'})
  .then(r => r.json())
  .then(data => {
    if (!data.logged) return;
    // Reemplaza los enlaces de registro/login por el nombre y logout
    const nav = document.querySelector('nav ul');
    if (!nav) return;
    // eliminar posibles enlaces existentes de login/registro
    nav.querySelectorAll('a[href="login.php"], a[href="Registro.html"]').forEach(a => a.parentElement.remove());
    // Añadir enlace a correo y logout
    const liUser = document.createElement('li');
    liUser.innerHTML = `<a href="correo.php"><i class="fa fa-user"></i> ${escapeHtml(data.nombre || data.correo)}</a>`;
    const liLogout = document.createElement('li');
    liLogout.innerHTML = `<a href="logout.php"><i class="fa fa-sign-out-alt"></i> Cerrar sesión</a>`;
    nav.appendChild(liUser);
    nav.appendChild(liLogout);
  })
  .catch(()=>{});

function escapeHtml(s){ return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
