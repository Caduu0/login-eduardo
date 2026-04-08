<?php
require_once 'bootstrap.php';

// Verifica se está logado (qualquer usuário)
if (!isset($_SESSION['usuario']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$usuarioEmail = $_SESSION['usuario'];
$usuarioRole = $_SESSION['role'];

// Conecta ao banco
$conn = db_connect();

if (!in_array($usuarioRole, ['admin', 'master'], true)) {
    header("Location: dashboard.php");
    exit;
}

// Busca o nome de usuário (caso tenha cadastrado)
$usuarioNome = '';
$stmt = $conn->prepare("SELECT nome_usuario FROM users WHERE email = ?");
$stmt->bind_param("s", $usuarioEmail);
$stmt->execute();
$result = $stmt->get_result();
if ($row = $result->fetch_assoc()) {
    $usuarioNome = $row['nome_usuario'] ?? '';
}
$stmt->close();

// Lista de todos os usuários
$usuarios = [];
$result = $conn->query("SELECT email, nome_usuario, role FROM users ORDER BY 
  CASE role 
    WHEN 'master' THEN 1 
    WHEN 'admin' THEN 2 
    WHEN 'user' THEN 3 
    ELSE 4 
  END, email ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $usuarios[] = $row;
    }
    $result->free();
}

$conn->close();
?>


<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<title>Usuários Cadastrados</title>
<link rel="stylesheet" href="style.css" />
<style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap');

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
    color: #6366f1;
    margin: 0 0 0.25rem 0;
    letter-spacing: 1px;
  }

  .header p {
    font-size: 1.1rem;
    color: #94a3b8;
    margin: 0;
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
  }
  tbody tr:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(99, 102, 241, 0.5);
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
      <h1>Usuários Cadastrados</h1>
      <p>Logado como: <strong><?php echo htmlspecialchars($usuarioNome ?: $usuarioEmail); ?></strong></p>
    </div>

    <table>
      <thead>
        <tr>
          <th>Email</th>
          <th>Tipo</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $user): ?>
          <tr>
            <!-- <td>
              <?php echo htmlspecialchars( ($user['nome_usuario'] ?: 'Sem Nome') . ' (' . $user['email'] . ')' ); ?>
            </td> -->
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
              <!-- <?php if ($user['role'] === 'admin') echo " 👑"; ?> -->
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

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
</body>
</html>
