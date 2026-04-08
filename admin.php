<?php
require_once 'bootstrap.php';
$conn = db_connect();

// Incluir helper de logs se quiser usar a função registrarLog
include_once 'log_helper.php';

if (!isset($_SESSION['usuario']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'master'])) {
    header("Location: dashboard.php");
    exit;
}

$usuarioEmail = $_SESSION['usuario'];
$usuarioRole = $_SESSION['role'];

$usuarioNome = '';
$stmt = $conn->prepare("SELECT nome_usuario FROM users WHERE email = ?");
$stmt->bind_param("s", $usuarioEmail);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $usuarioNome = $row['nome_usuario'] ?? '';
}
$stmt->close();

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_or_die();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconhecido';

    // Aprovação
    if (isset($_POST['aprovar_email'])) {
        $emailAprovar = $_POST['aprovar_email'];
        $stmt = $conn->prepare("UPDATE users SET status = 'Aprovado' WHERE email = ?");
        $stmt->bind_param("s", $emailAprovar);
        if ($stmt->execute()) {
            $detalhes = "Aprovou o usuário {$emailAprovar}.";
            $logStmt = $conn->prepare("INSERT INTO logs (user_email, acao, detalhes, ip_address) VALUES (?, 'Aprovação', ?, ?)");
            $logStmt->bind_param('sss', $usuarioEmail, $detalhes, $ip);
            $logStmt->execute();
            $logStmt->close();

            $mensagem = "Usuário aprovado com sucesso!";
        } else {
            $mensagem = "Erro ao aprovar usuário.";
        }
        $stmt->close();
    }

    // Rejeição
    if (isset($_POST['rejeitar_email'])) {
        $emailRejeitar = $_POST['rejeitar_email'];
        $stmt = $conn->prepare("UPDATE users SET status = 'Rejeitado' WHERE email = ?");
        $stmt->bind_param("s", $emailRejeitar);
        if ($stmt->execute()) {
            $detalhes = "Rejeitou o usuário {$emailRejeitar}.";
            $logStmt = $conn->prepare("INSERT INTO logs (user_email, acao, detalhes, ip_address) VALUES (?, 'Rejeição', ?, ?)");
            $logStmt->bind_param('sss', $usuarioEmail, $detalhes, $ip);
            $logStmt->execute();
            $logStmt->close();

            $mensagem = "Usuário rejeitado com sucesso!";
        } else {
            $mensagem = "Erro ao rejeitar usuário.";
        }
        $stmt->close();
    }

    // PROMOVER
    if (isset($_POST['promover_email'])) {
        $emailPromover = $_POST['promover_email'];
        if ($emailPromover === $usuarioEmail) {
            $mensagem = "Você já é admin/master.";
        } else {
            $stmt = $conn->prepare("SELECT role FROM users WHERE email = ?");
            $stmt->bind_param("s", $emailPromover);
            $stmt->execute();
            $result = $stmt->get_result();
            $userToPromote = $result->fetch_assoc();
            $stmt->close();

            if ($userToPromote && $userToPromote['role'] === 'master') {
                $mensagem = "Não é possível promover um usuário master via interface.";
            } else {
                $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
                $stmt->bind_param("s", $emailPromover);
                if ($stmt->execute()) {
                    registrarLog($conn, $usuarioEmail, "Promoção", "Promoveu $emailPromover a admin.", $ip);
                    $mensagem = "Usuário promovido a admin com sucesso!";
                } else {
                    $mensagem = "Erro ao promover usuário.";
                }
                $stmt->close();
            }
        }
    }

    // REMOVER ADMIN
    if (isset($_POST['remover_admin_email'])) {
        $emailRemover = $_POST['remover_admin_email'];
        if ($emailRemover === $usuarioEmail) {
            $mensagem = "Você não pode se remover como admin.";
        } else {
            $stmt = $conn->prepare("SELECT role FROM users WHERE email = ?");
            $stmt->bind_param("s", $emailRemover);
            $stmt->execute();
            $result = $stmt->get_result();
            $userToRemove = $result->fetch_assoc();
            $stmt->close();

            if ($userToRemove && $userToRemove['role'] === 'master') {
                $mensagem = "Não é possível remover o status de master via interface.";
            } else {
                $stmt = $conn->prepare("UPDATE users SET role = 'user' WHERE email = ?");
                $stmt->bind_param("s", $emailRemover);
                if ($stmt->execute()) {
                    registrarLog($conn, $usuarioEmail, "Rebaixamento", "Rebaixou $emailRemover para user.", $ip);
                    $mensagem = "Admin removido com sucesso!";
                } else {
                    $mensagem = "Erro ao remover admin.";
                }
                $stmt->close();
            }
        }
    }

    // EXCLUIR
    if (isset($_POST['excluir_email'])) {
        $emailExcluir = $_POST['excluir_email'];
        if ($emailExcluir === $usuarioEmail) {
            $mensagem = "Você não pode se excluir!";
        } else {
            $stmt = $conn->prepare("SELECT role FROM users WHERE email = ?");
            $stmt->bind_param("s", $emailExcluir);
            $stmt->execute();
            $result = $stmt->get_result();
            $userToDelete = $result->fetch_assoc();
            $stmt->close();

            if ($userToDelete && $userToDelete['role'] === 'master') {
                $mensagem = "Não é possível excluir um usuário master via interface.";
            } else {
                $stmt = $conn->prepare("DELETE FROM users WHERE email = ?");
                $stmt->bind_param("s", $emailExcluir);
                if ($stmt->execute()) {
                    registrarLog($conn, $usuarioEmail, "Exclusão", "Excluiu o usuário $emailExcluir.", $ip);
                    $mensagem = "Usuário excluído com sucesso!";
                } else {
                    $mensagem = "Erro ao excluir usuário.";
                }
                $stmt->close();
            }
        }
    }
}

// Buscar todos os usuários
$usuarios = [];
$result = $conn->query("
    SELECT email, nome_usuario, role FROM users
    ORDER BY
        CASE role
            WHEN 'master' THEN 0
            WHEN 'admin' THEN 1
            WHEN 'user' THEN 2
            ELSE 3
        END, email ASC
");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    $result->free();
}

// Buscar usuários pendentes
$pendentes = [];
$pendenteQuery = $conn->query("SELECT email, nome_usuario FROM users WHERE status = 'Pendente'");
if ($pendenteQuery) {
    while ($row = $pendenteQuery->fetch_assoc()) {
        $pendentes[] = $row;
    }
    $pendenteQuery->free();
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<title>Painel Admin</title>
<link rel="stylesheet" href="style.css" />
<style>
  body {
    margin: 0;
    background: linear-gradient(135deg, #1e293b, #0f172a);
    font-family: 'Inter', sans-serif;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-height: 100vh;
    color: #e0e7ff;
  }
  .container {
    width: 90%;
    max-width: 900px;
    margin-top: 3rem;
    background-color: #1e293b;
    border-radius: 16px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.3);
    padding: 2.5rem 3rem;
  }
  .header {
    text-align: center;
    margin-bottom: 2rem;
  }
  .header h1 {
    font-weight: 700;
    font-size: 2.8rem;
    color: #f87171;
    margin: 0 0 0.25rem 0;
    letter-spacing: 1px;
  }
  .header p {
    font-size: 1.1rem;
    color: #94a3b8;
    margin: 0;
  }
  .mensagem-popup {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background-color: #f87171;
    color: #fff;
    padding: 1rem 1.5rem;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.4);
    font-weight: 600;
    z-index: 9999;
    animation: slideIn 0.4s ease forwards;
    transition: opacity 0.5s ease, transform 0.5s ease;
  }
  @keyframes slideIn {
    from {
      opacity: 0;
      transform: translateY(40px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }
  table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 14px;
  }
  thead tr {
    background-color: transparent;
  }
  th {
    text-align: left;
    padding-bottom: 12px;
    font-weight: 600;
    font-size: 1.1rem;
    color: #cbd5e1;
    border-bottom: 2px solid #334155;
  }
  tbody tr {
    background: linear-gradient(90deg, #334155 0%, #3b4252 100%);
    box-shadow: 0 4px 6px rgba(0,0,0,0.3);
    border-radius: 14px;
    transition: transform 0.25s ease, box-shadow 0.25s ease;
    cursor: pointer;
  }
  tbody tr:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(248, 113, 113, 0.5);
  }
  td {
    padding: 15px 20px;
    vertical-align: middle;
    color: #e0e7ff;
  }
  td:first-child {
    font-weight: 600;
    font-size: 1.05rem;
  }
  td.role {
    text-transform: capitalize;
    font-weight: 600;
    width: 120px;
  }
  .actions {
    white-space: nowrap;
  }
  /* inicialmente oculta ações em todas as tabelas */
  tbody tr .actions form,
  tbody tr .actions span {
    display: none;
  }
  /* exibe ações do usuário ativo */
  tbody tr.active .actions form,
  tbody tr.active .actions span {
    display: inline-block;
  }
  button {
    cursor: pointer;
    font-weight: 600;
    border: none;
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 0.9rem;
    transition: background-color 0.3s ease;
    box-shadow: 0 2px 6px rgba(0,0,0,0.25);
  }
  button.promover-btn {
    background-color: #6366f1;
    color: white;
  }
  button.promover-btn:hover {
    background-color: #4f46e5;
    box-shadow: 0 4px 10px rgba(79, 70, 229, 0.6);
  }
  button.remover-btn {
    background-color: #fbbf24;
    color: #1e293b;
  }
  button.remover-btn:hover {
    background-color: #f59e0b;
    box-shadow: 0 4px 10px rgba(245, 158, 11, 0.6);
  }
  button.excluir-btn {
    background-color: #ef4444;
    color: white;
  }
  button.excluir-btn:hover {
    background-color: #dc2626;
    box-shadow: 0 4px 10px rgba(220, 38, 38, 0.7);
  }
  td.role {
    text-transform: capitalize;
    font-weight: 600;
    width: 120px;
    color: #818cf8;
  }
  .role.admin {
    color: #ef4444; /* vermelho */
    font-weight: 500;
    text-shadow: 0 0 6px #ef4444;
  }
  .role.master {
    color: #fbbf24; /* amarelo */
    font-weight: 500;
    text-shadow: 0 0 8px #fbbf24;
  }
  .button-main {
    padding: 12px 25px;
    border-radius: 12px;
    background-color: #6366f1;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    text-decoration: none;
    box-shadow: 0 4px 15px rgba(99, 102, 241, 0.7);
    transition: background-color 0.3s ease, box-shadow 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: none;
  }
  .button-main:hover {
    background-color: #4f46e5;
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.9);
  }
  .logout-btn {
    background-color: #ef4444;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.7);
  }
  .logout-btn:hover {
    background-color: #dc2626;
    box-shadow: 0 6px 20px rgba(220, 38, 38, 0.9);
  }
  .btn-group {
    display: flex;
    justify-content: center;
    gap: 1rem;
    margin-top: 1.5rem;
  }
</style>
</head>
<body>
  <div class="container">
    <div class="header">
      <h1>👑 Bem-vindo, <?php echo htmlspecialchars($usuarioNome ?: (($usuarioRole === 'master') ? 'Master Admin' : 'Admin')); ?>!</h1>
      <p>Email: <?php echo htmlspecialchars($usuarioEmail); ?></p>
    </div>

  <?php if ($mensagem): ?>
  <div class="mensagem-popup" id="popup-mensagem"><?php echo htmlspecialchars($mensagem); ?></div>

  <script>
    setTimeout(() => {
      const msg = document.getElementById('popup-mensagem');
      if (msg) {
        msg.style.opacity = '0';
        msg.style.transform = 'translateY(20px)';
        setTimeout(() => msg.remove(), 300);
      }
    }, 3000);
  </script>
  <?php endif; ?>

    <table>
      <thead>
        <tr>
          <th>Email</th>
          <th>Tipo</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $user): ?>
          <tr>
            <td>
              <?php
                $nome = $user['nome_usuario'] ?? '';
                $email = $user['email'];
                echo htmlspecialchars($nome ? "$nome ($email)" : $email);
              ?>
            </td>
            <td class="role <?php echo $user['role']; ?>">
              <?php echo htmlspecialchars($user['role']); ?>
              <?php if ($user['role'] === 'master') echo " 🔱"; ?>
            </td>
            <td class="actions">
              <?php if ($user['role'] === 'master'): ?>
                <span style="font-weight: 700; color: #fbbf24;">Master</span>
              <?php else: ?>
                <?php if ($user['role'] !== 'admin'): ?>
                  <form class="inline-form" method="post" action="admin.php" onsubmit="return confirm('Promover <?php echo htmlspecialchars($user['email']); ?> a admin?');">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="promover_email" value="<?php echo htmlspecialchars($user['email']); ?>" />
                    <button class="promover-btn" type="submit">Promover</button>
                  </form>
                <?php else: ?>
                  <?php if ($user['email'] !== $usuarioEmail): ?>
                    <form class="inline-form" method="post" action="admin.php" onsubmit="return confirm('Remover <?php echo htmlspecialchars($user['email']); ?> como admin?');">
                      <?php echo csrf_input(); ?>
                      <input type="hidden" name="remover_admin_email" value="<?php echo htmlspecialchars($user['email']); ?>" />
                      <button class="remover-btn" type="submit">Remover Admin</button>
                    </form>
                  <?php else: ?>
                    <span style="color:#ef4444; font-weight:bold;">Admin (Você)</span>
                  <?php endif; ?>
                <?php endif; ?>

                <?php if ($user['email'] !== $usuarioEmail): ?>
                  <form class="inline-form" method="post" action="admin.php" onsubmit="return confirm('Excluir usuário <?php echo htmlspecialchars($user['email']); ?>?');">
                    <?php echo csrf_input(); ?>
                    <input type="hidden" name="excluir_email" value="<?php echo htmlspecialchars($user['email']); ?>" />
                    <button class="excluir-btn" type="submit">Excluir</button>
                  </form>
                <?php else: ?>
                  <!-- <span style="color:#f87171; font-weight:bold;">Seu usuário</span> -->
                <?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  <?php if (!empty($pendentes)): ?>
    <h2 style="margin-top: 3rem; color: #f87171;">Usuários pendentes de aprovação</h2>
    <table>
      <thead>
        <tr>
          <th>Email</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pendentes as $pendente): ?>
          <tr>
            <td>
              <?php
                $nome = $pendente['nome_usuario'] ?? '';
                $email = $pendente['email'];
                echo htmlspecialchars($nome ? "$nome ($email)" : $email);
              ?>
            </td>
            <td class="actions">
              <form method="post" action="admin.php" onsubmit="return confirm('Aprovar <?php echo htmlspecialchars($email); ?>?');">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="aprovar_email" value="<?php echo htmlspecialchars($email); ?>">
                <button class="promover-btn" type="submit">Aprovar</button>
              </form>
              <form method="post" action="admin.php" onsubmit="return confirm('Rejeitar <?php echo htmlspecialchars($email); ?>?');">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="rejeitar_email" value="<?php echo htmlspecialchars($email); ?>">
                <button class="excluir-btn" type="submit">Rejeitar</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

  <div class="btn-group">
      <form action="dashboard.php" method="get" style="margin: 0;">
      <button class="button-main" type="submit">← Voltar para Dashboard</button>
      </form>

      <form action="logout.php" method="post" style="margin: 0;">
        <?php echo csrf_input(); ?>
        <button class="button-main logout-btn" type="submit">Sair</button>
      </form>
    </div>
  </div>

  </div>

  <script>
    // Controle para ativar/desativar linha clicada e mostrar ações
    document.querySelectorAll('tbody tr').forEach(row => {
      row.addEventListener('click', () => {
        if (row.classList.contains('active')) {
          row.classList.remove('active');
        } else {
          document.querySelectorAll('tbody tr').forEach(r => r.classList.remove('active'));
          row.classList.add('active');
        }
      });
    });
  </script>
</body>
</html>
