<?php
require_once 'bootstrap.php';
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'master'])) {
    header("Location: login.html");
    exit;
}

$conn = db_connect();
include 'log_helper.php';

// Primeiro, pegar os usuários que têm logs (únicos)
$usuariosLogs = [];
$result = $conn->query("
  SELECT DISTINCT l.user_email, u.nome_usuario 
  FROM logs l 
  LEFT JOIN users u ON l.user_email = u.email 
  ORDER BY l.user_email ASC
");
$usuariosLogs = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $usuariosLogs[] = [
            'email' => $row['user_email'],
            'nome' => $row['nome_usuario']
        ];
    }
    $result->free();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<title>Logs do Sistema por Usuário</title>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap');

  body {
    margin: 0;
    background: linear-gradient(135deg, #1e293b, #0f172a);
    font-family: 'Inter', sans-serif;
    color: #e0e7ff;
    min-height: 100vh;
    padding: 2rem 1rem;
    display: flex;
    justify-content: center;
  }

  .container {
    width: 100%;
    max-width: 900px;
  }

  h1 {
    font-weight: 700;
    font-size: 2.8rem;
    color: #f87171;
    margin-bottom: 1.5rem;
    text-align: center;
  }

  .user-list {
    list-style: none;
    padding: 0;
    margin: 0 0 2rem 0;
  }

  .user-list li {
    background: #334155;
    margin-bottom: 8px;
    padding: 14px 20px;
    border-radius: 14px;
    font-weight: 600;
    font-size: 1.1rem;
    cursor: pointer;
    box-shadow: 0 4px 6px rgba(0,0,0,0.3);
    transition: background-color 0.3s ease;
  }

  .user-list li:hover {
    background-color: #4f46e5;
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.8);
  }

  .user-list li.active {
    background-color: #6366f1;
    box-shadow: 0 8px 24px rgba(99, 102, 241, 0.9);
    color: white;
  }

  .logs-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
  display: table;
  background-color: #1e293b;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 8px 24px rgba(0,0,0,0.3);
    }

    .logs-table thead {
      background-color: #334155;
    }

    .logs-table th,
    .logs-table td {
      padding: 12px 16px;
      text-align: left;
    }

    .logs-table tbody tr {
      transition: background-color 0.2s;
    }

    .logs-table tbody tr:hover {
      background-color: #475569;
    }
    
  thead tr {
    background-color: #334155;
  }

  th {
    text-align: left;
    padding: 15px 20px;
    font-weight: 600;
    font-size: 1rem;
    color: #cbd5e1;
  }

  tbody tr {
    background: linear-gradient(90deg, #334155 0%, #3b4252 100%);
    box-shadow: 0 4px 6px rgba(0,0,0,0.3);
    border-radius: 14px;
    cursor: default;
  }

  tbody tr:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 16px rgba(248, 113, 113, 0.4);
  }

  td {
    padding: 14px 20px;
    vertical-align: middle;
    color: #e0e7ff;
    font-size: 0.95rem;
  }

  td:nth-child(4),
  td:nth-child(5),
  td:nth-child(6) {
    max-width: 180px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  /* Pop-out notification container */
    #popout-notification {
      position: fixed;
      top: 20px;
      right: 20px;
      min-width: 280px;
      padding: 15px 20px;
      border-radius: 12px;
      font-weight: 600;
      color: white;
      box-shadow: 0 4px 15px rgba(0,0,0,0.3);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.4s ease, transform 0.4s ease;
      transform: translateX(100%);
      z-index: 10000;
      font-family: 'Inter', sans-serif;
      user-select: none;
    }
    /* Show notification */
    #popout-notification.show {
      opacity: 1;
      pointer-events: auto;
      transform: translateX(0);
    }
    /* Success style */
    #popout-notification.success {
      background-color: #22c55e; /* verde */
    }
    /* Error style */
    #popout-notification.error {
      background-color: #ef4444; /* vermelho */
    }
</style>
</head>
<body>
  <div class="container">
    <h1>📜 Logs do Sistema por Usuário</h1>

    <ul class="user-list" id="userList">
      <?php foreach ($usuariosLogs as $user): ?>
        <li data-email="<?= htmlspecialchars($user['email']) ?>">
          <?= htmlspecialchars($user['nome'] ? "{$user['nome']} ({$user['email']})" : $user['email']) ?>
        </li>
      <?php endforeach; ?>
    </ul>

    <!-- Botão e filtros começam escondidos -->
    <button id="toggle-filtros" style="display:none; margin-bottom: 10px; background-color: #6366f1; color: white; border: none; padding: 8px 16px; border-radius: 8px; font-weight: 600; cursor: pointer;">
      🔽 Filtros e Exportação
    </button>

    <form id="form-filtros" style="display: none; margin-bottom: 1rem;">
      <input type="hidden" name="email" value="">
      <input type="text" name="acao" placeholder="Filtrar por ação" value="">
      <input type="text" name="ip" placeholder="Filtrar por IP" value="">
      <button type="submit">🔍 Filtrar</button>
      <button type="submit" name="export" value="csv">⬇️ Exportar CSV</button>
    </form>

    <div id="popout-notification"></div>

    <div id="logsContainer">
      <!-- As tabelas de logs de cada usuário serão carregadas via JS -->
    </div>

<script>
const csrfToken = "<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>";
const userList = document.getElementById('userList');
const logsContainer = document.getElementById('logsContainer');
const toggleBtn = document.getElementById('toggle-filtros');
const formFiltros = document.getElementById('form-filtros');
let activeUser = null;

userList.addEventListener('click', async (e) => {
  if (e.target.tagName !== 'LI') return;

  const clickedUser = e.target.getAttribute('data-email');

  if (activeUser === clickedUser) {
    e.target.classList.remove('active');
    logsContainer.innerHTML = '';

    // Esconder botão e filtros ao desmarcar
    toggleBtn.style.display = 'none';
    formFiltros.style.display = 'none';
    toggleBtn.textContent = '🔽 Filtros e Exportação';

    activeUser = null;
    return;
  }

  // Atualiza highlight
  userList.querySelectorAll('li').forEach(li => li.classList.remove('active'));
  e.target.classList.add('active');
  activeUser = clickedUser;

  // Atualiza o campo hidden do formulário e limpa filtros
  formFiltros.email.value = activeUser;
  formFiltros.acao.value = '';
  formFiltros.ip.value = '';

  // Mostrar botão e esconder formulário inicialmente
  toggleBtn.style.display = 'inline-block';
  formFiltros.style.display = 'none';
  toggleBtn.textContent = '🔽 Filtros e Exportação';

  await carregarLogs(activeUser);
});

// Toggle do formulário de filtros
toggleBtn.addEventListener('click', () => {
  const isVisible = formFiltros.style.display === 'block';
  formFiltros.style.display = isVisible ? 'none' : 'block';
  toggleBtn.textContent = isVisible ? '🔽 Filtros e Exportação' : '🔼 Ocultar Filtros';
});

formFiltros.addEventListener('submit', async (e) => {
  // Se for exportar CSV deixa o form submeter normalmente
  if (e.submitter && e.submitter.name === 'export' && e.submitter.value === 'csv') {
    return;
  }
  e.preventDefault();

  const formData = new FormData(formFiltros);
  const queryString = new URLSearchParams(formData).toString();

  await carregarLogs(formData.get('email'), '&' + queryString);
});

async function carregarLogs(email, extraParams = '') {
  logsContainer.innerHTML = `<p style="color:#f87171; font-weight:600; text-align:center;">Carregando logs de ${email}...</p>`;
  try {
    const response = await fetch(`fetch_logs.php?email=${encodeURIComponent(email)}${extraParams}`);
    if (!response.ok) throw new Error('Erro ao buscar logs');
    const html = await response.text();
    logsContainer.innerHTML = html;
    ativarPaginacaoEFiltros();
  } catch (error) {
    logsContainer.innerHTML = `<p style="color:#ef4444; font-weight:700; text-align:center;">${error.message}</p>`;
  }
}

function ativarPaginacaoEFiltros() {
  // Paginação via fetch
  logsContainer.querySelectorAll('a').forEach(link => {
    link.addEventListener('click', async (e) => {
      e.preventDefault();
      const url = new URL(link.href);
      const params = url.searchParams;
      const queryString = '&' + [...params.entries()]
        .filter(([k]) => k !== 'email')
        .map(([k,v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`)
        .join('&');
      await carregarLogs(activeUser, queryString);
    });
  });

  // Filtros via fetch
  const form = logsContainer.querySelector('form');
  if (form) {
    form.addEventListener('submit', async (e) => {
      // Se for exportar CSV, deixa submeter normalmente
      if (e.submitter && e.submitter.name === 'export' && e.submitter.value === 'csv') {
        return;
      }
      e.preventDefault();
      const formData = new FormData(form);
      const query = [...formData.entries()]
        .filter(([k]) => k !== 'email')
        .map(([k,v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`)
        .join('&');
      await carregarLogs(activeUser, '&' + query);
    });
  }
}

// Função para deletar log no escopo global para botoes dinâmicos
window.deletarLog = async function(id, btn) {
  if (!confirm('Deseja realmente deletar este log?')) return;
  btn.disabled = true;
  btn.textContent = 'Deletando...';

  const popout = document.getElementById('popout-notification');

  function showPopout(message, type = 'success', duration = 3500) {
    popout.textContent = message;
    popout.className = '';
    popout.classList.add(type, 'show');
    setTimeout(() => {
      popout.classList.remove('show');
    }, duration);
  }

  try {
    const resp = await fetch('delete_log.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken
      },
      body: JSON.stringify({ id })
    });

    const data = await resp.json();

    if (data.success) {
      btn.closest('tr').remove();
      showPopout('Log deletado com sucesso!', 'success');
    } else {
      showPopout('Erro ao deletar log: ' + (data.message || 'Erro desconhecido.'), 'error');
      btn.disabled = false;
      btn.textContent = '🗑️';
    }
  } catch (err) {
    showPopout('Erro na requisição: ' + err.message, 'error');
    btn.disabled = false;
    btn.textContent = '🗑️';
  }
};
</script>

    <!-- Botão de voltar ao final da container -->
    <div style="text-align:center; margin-top: 3rem;">
      <form action="dashboard.php" method="get">
        <button style="
          padding: 12px 25px;
          border-radius: 12px;
          background-color: #6366f1;
          color: white;
          font-weight: 700;
          font-size: 1.1rem;
          text-decoration: none;
          box-shadow: 0 4px 15px rgba(99, 102, 241, 0.7);
          transition: background-color 0.3s ease, box-shadow 0.3s ease;
          border: none;
          cursor: pointer;
        " type="submit">← Voltar para Dashboard</button>
      </form>
    </div>

  </div>
</body>
</html>
