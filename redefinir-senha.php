<?php
require_once 'bootstrap.php';
if (!isset($_GET['token'])) {
  echo "Token inválido.";
  exit;
}
$token = $_GET['token'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Nova Senha</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    #mensagem {
      position: fixed;
      bottom: 20px;
      right: 20px;
      background-color: #4ade80;
      color: white;
      font-weight: 700;
      padding: 12px 20px;
      border-radius: 10px;
      box-shadow: 0 4px 12px rgba(74, 222, 128, 0.7);
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.3s ease;
      max-width: 300px;
      z-index: 1000;
    }

    #mensagem.erro {
      background-color: #f87171;
      box-shadow: 0 4px 12px rgba(248, 113, 113, 0.7);
    }

    #mensagem.show {
      opacity: 1;
      pointer-events: auto;
    }

    h2 {
      text-align: center;
      margin-bottom: 20px;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="card">
      <div class="logo">
        <img src="logo.gif" alt="Logo" class="logo" />
      </div>
      <h2>Redefinir Senha 🔑</h2>

      <!-- MENSAGEM -->
      <div id="mensagem"></div>

      <form id="formSenha">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>" />
        <input type="hidden" name="_csrf" value="<?php echo htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8'); ?>" />

        <label for="senha">Nova senha</label>
        <input type="password" id="senha" name="senha" required placeholder="Digite sua nova senha" />

        <button type="submit">Atualizar senha</button>
      </form>

      <p class="register">Lembrou da senha? <a href="login.html">Voltar ao login</a></p>
    </div>
  </div>

  <script>
    const form = document.getElementById("formSenha");
    const mensagem = document.getElementById("mensagem");

    form.addEventListener("submit", async (e) => {
      e.preventDefault();

      const formData = new FormData(form);
      const response = await fetch("atualizar-senha.php", {
        method: "POST",
        body: formData,
      });

      const text = await response.text();
      mensagem.textContent = text;
      mensagem.classList.add("show");

      if (text.toLowerCase().includes("sucesso")) {
        mensagem.classList.remove("erro");
        setTimeout(() => {
          window.location.href = "login.html";
        }, 2500);
      } else {
        mensagem.classList.add("erro");
      }

      setTimeout(() => {
        mensagem.classList.remove("show");
        mensagem.textContent = "";
      }, 4000);
    });
  </script>
</body>
</html>
