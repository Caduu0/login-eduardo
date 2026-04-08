<?php
require_once 'bootstrap.php';

if (!isset($_SESSION['usuario']) || !isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

$usuarioEmail = $_SESSION['usuario'];
$usuarioRole = $_SESSION['role'];

$conn = db_connect();

$user_id = $_SESSION['user_id'] ?? 0;
$avatar = 'default.png';
$usuarioNome = '';

if ($user_id) {
    // Pega avatar
    $stmt = $conn->prepare("SELECT avatar, nome_usuario FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $userData = $result->fetch_assoc();
    if ($userData) {
        if (!empty($userData['avatar'])) {
            $avatar = $userData['avatar'];
        }
        if (!empty($userData['nome_usuario'])) {
            $usuarioNome = $userData['nome_usuario'];
        }
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<title>Dashboard</title>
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
    max-width: 600px;
    margin-top: 5rem;
    background-color: #1e293b;
    border-radius: 16px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.3);
    padding: 2rem 2.5rem;
    text-align: center;
  }

  h1 {
    font-weight: 700;
    font-size: 2.8rem;
    color: #f87171;
    margin-bottom: 1rem;
  }

  p {
    font-size: 1.1rem;
    color: #94a3b8;
    margin-bottom: 2rem;
  }

  a {
    display: inline-block;
    margin: 1rem 0;
    padding: 12px 25px;
    border-radius: 12px;
    background-color: #6366f1;
    color: white;
    font-weight: 700;
    font-size: 1.1rem;
    text-decoration: none;
    box-shadow: 0 4px 15px rgba(99, 102, 241, 0.7);
    transition: background-color 0.3s ease;
  }

  a:hover {
    background-color: #4f46e5;
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.9);
  }

  form {
    margin-top: 2rem;
  }

  button.logout-btn {
    background-color: #ef4444;
    color: white;
    border-radius: 12px;
    padding: 12px 0;
    font-weight: 700;
    font-size: 1.1rem;
    width: 100%;
    max-width: 180px;
    cursor: pointer;
    border: none;
    box-shadow: 0 4px 15px rgba(239, 68, 68, 0.7);
    transition: background-color 0.3s ease;
  }

  button.logout-btn:hover {
    background-color: #dc2626;
    box-shadow: 0 6px 20px rgba(220, 38, 38, 0.9);
  }

  /* Bolinha do avatar no canto superior direito */
  .user-avatar {
    position: fixed;
    top: 15px;
    right: 15px;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    overflow: hidden;
    border: 2.5px solid #6366f1;
    cursor: pointer;
    box-shadow: 0 0 8px rgba(99, 102, 241, 0.8);
    transition: box-shadow 0.3s ease, transform 0.2s ease;
    z-index: 10000;
    background-color: #1e293b;
    display: inline-block;
  }

  .user-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    border-radius: 50%;
  }

  .user-avatar:hover {
    box-shadow: 0 0 15px rgba(99, 102, 241, 1);
    transform: scale(1.1);
  }
</style>
</head>
<body>

  <!-- Avatar do usuário clicável -->
  <a href="perfil.php" class="user-avatar" title="Perfil do Usuário">
    <img src="uploads/avatars/<?php echo htmlspecialchars($avatar); ?>" alt="Avatar do Usuário" />
  </a>

  <div class="container">
    <h1>Olá, <?php echo htmlspecialchars($usuarioNome ?: $usuarioEmail); ?>!</h1>
    <p>Você está logado como <strong><?php echo htmlspecialchars($usuarioRole); ?></strong>.</p>

    <?php if (in_array($usuarioRole, ['admin', 'master'])): ?>
      <a href="logs.php">Ver Logs</a>
      <a href="admin.php">Painel Admin</a>
    <?php endif; ?>

    <a href="usuarios.php">Ver usuários</a>

    <form action="logout.php" method="post">
      <?php echo csrf_input(); ?>
      <button class="logout-btn" type="submit">Sair</button>
    </form>
  </div>
</body>
</html>
