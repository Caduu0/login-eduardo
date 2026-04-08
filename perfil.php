<?php
require_once 'bootstrap.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$user_id = $_SESSION['user_id'];
$email = $_SESSION['usuario'];

$conn = db_connect();

$stmt = $conn->prepare("SELECT nome_usuario, email, avatar FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

$avatar = $user['avatar'] ?: 'default.png'; // imagem padrão

// Captura mensagem da sessão (sucesso ou erro)
$msgSuccess = $_SESSION['msg_success'] ?? '';
$msgError = $_SESSION['msg_error'] ?? '';
unset($_SESSION['msg_success'], $_SESSION['msg_error']);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Perfil do Usuário</title>
  <style>
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap');

  body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: linear-gradient(135deg, #1e293b, #0f172a);
    color: #e0e7ff;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    min-height: 100vh;
    padding: 30px 16px;
  }

  .container {
    background-color: #1e293b;
    padding: 2.5rem 2rem;
    border-radius: 16px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.3);
    max-width: 460px;
    width: 100%;
    box-sizing: border-box;
  }

  h2 {
    margin-top: 0;
    text-align: center;
    font-size: 2rem;
    color: #6366f1;
    margin-bottom: 2rem;
    letter-spacing: 1px;
    font-weight: 700;
  }

  .avatar-section {
    text-align: center;
    margin-bottom: 2rem;
  }

  .avatar-section img {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #475569;
    margin-bottom: 1rem;
    box-shadow: 0 2px 12px rgba(0,0,0,0.3);
    transition: box-shadow 0.3s ease;
  }
  .avatar-section img:hover {
    box-shadow: 0 4px 16px rgba(99, 102, 241, 0.7);
  }

  form {
    margin-bottom: 1rem;
  }

  label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #cbd5e1;
  }

  input[type="text"],
  input[type="email"],
  input[type="password"],
  input[type="file"] {
    width: 100%;
    padding: 0.75rem 1rem;
    background-color: #334155;
    border: none;
    border-radius: 12px;
    color: #e0e7ff;
    font-size: 1rem;
    margin-bottom: 0.8rem;
    transition: background-color 0.3s ease;
    box-sizing: border-box;
  }

  input:focus {
    outline: none;
    background-color: #475569;
  }

  button {
    background-color: #6366f1;
    color: white;
    font-weight: 700;
    font-size: 1rem;
    margin-bottom: 0px;
    padding: 12px;
    border: none;
    border-radius: 12px;
    width: 100%;
    box-shadow: 0 4px 15px rgba(99, 102, 241, 0.7);
    cursor: pointer;
    transition: background-color 0.3s ease, box-shadow 0.3s ease;
  }

  button:hover {
    background-color: #4f46e5;
    box-shadow: 0 6px 20px rgba(79, 70, 229, 0.9);
  }

  .btn-remove-avatar {
    background-color: #ef4444;
    margin-top: 0px;
  }

  .btn-remove-avatar:hover {
    background-color: #b91c1c;
  }

  a.back-link {
    display: block;
    text-align: center;
    margin-top: 1.5rem;
    color: #6366f1;
    font-weight: 700;
    text-decoration: none;
    transition: opacity 0.2s ease;
  }

  a.back-link:hover {
    opacity: 0.85;
  }

  /* Estilo pop-out para mensagens */
  .notification {
    position: fixed;
    bottom: 20px;
    right: 20px;
    min-width: 280px;
    max-width: 320px;
    padding: 15px 20px;
    border-radius: 12px;
    font-weight: 600;
    text-align: center;
    color: white;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    user-select: none;
    opacity: 0;
    transform: translateY(50px);
    animation-fill-mode: forwards;
    animation-duration: 0.4s;
    animation-timing-function: ease;
    z-index: 9999;
  }

  .notification.show {
    opacity: 1;
    transform: translateY(0);
  }

  .notification.success {
    background-color: #22c55e;
    box-shadow: 0 4px 20px rgba(34, 197, 94, 0.5);
  }

  .notification.error {
    background-color: #ef4444;
    box-shadow: 0 4px 20px rgba(239, 68, 68, 0.5);
  }

  /* Responsividade */
  @media (max-width: 500px) {
    .container {
      padding: 2rem 1.5rem;
    }

    h2 {
      font-size: 1.6rem;
    }

    button {
      font-size: 1rem;
    }
  }
  </style>
</head>
<body>
  <div class="container">
    <h2>Perfil do Usuário</h2>

    <div class="avatar-section">
      <img src="uploads/avatars/<?php echo htmlspecialchars($avatar); ?>" alt="Avatar do usuário" />
    </div>

    <form action="atualizar_perfil.php" method="POST" enctype="multipart/form-data">
      <?php echo csrf_input(); ?>
      <label for="avatar">Atualizar Avatar</label>
      <input type="file" name="avatar" id="avatar" accept="image/*" />

      <label for="nome_usuario">Nome de usuário</label>
      <input
        type="text"
        id="nome_usuario"
        name="nome_usuario"
        value="<?php echo htmlspecialchars($user['nome_usuario']); ?>"
        maxlength="30"
        pattern="[a-zA-Z0-9_]+"
        title="Apenas letras, números e underline"
      />

      <label for="novo_email">E-mail</label>
      <input
        type="email"
        id="novo_email"
        name="novo_email"
        value="<?php echo htmlspecialchars($user['email']); ?>"
      />

      <label for="senha_atual">Senha atual</label>
      <input
        type="password"
        id="senha_atual"
        name="senha_atual"
        placeholder="Digite sua senha atual para confirmar alterações"
      />

      <label for="nova_senha">Nova senha</label>
      <input
        type="password"
        id="nova_senha"
        name="nova_senha"
        minlength="6"
        placeholder="Nova senha (deixe em branco para não alterar)"
      />

      <button type="submit">Atualizar Perfil</button>
    </form>

    <form action="remover_avatar.php" method="POST" style="margin-top: 1rem;">
      <?php echo csrf_input(); ?>
      <button type="submit" class="btn-remove-avatar">Remover Avatar</button>
    </form>

    <a href="dashboard.php" class="back-link">← Voltar ao Painel</a>
  </div>

  <?php if ($msgSuccess): ?>
    <div id="notification" class="notification success"><?php echo htmlspecialchars($msgSuccess); ?></div>
  <?php elseif ($msgError): ?>
    <div id="notification" class="notification error"><?php echo htmlspecialchars($msgError); ?></div>
  <?php endif; ?>

  <script>
    // Exibir o pop-out com animação e sumir após 4 segundos
    window.addEventListener('DOMContentLoaded', () => {
      const notification = document.getElementById('notification');
      if (notification) {
        notification.classList.add('show');
        setTimeout(() => {
          notification.classList.remove('show');
        }, 4000);
      }
    });
  </script>
</body>
</html>

