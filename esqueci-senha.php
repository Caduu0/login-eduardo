<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Recuperar Senha</title>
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
      <h2>Recuperar Senha 🔒</h2>

      <!-- MENSAGEM -->
      <div id="mensagem"></div>

      <form id="formReset">
        <label for="email">Email cadastrado</label>
        <input type="email" id="email" name="email" required placeholder="seu@email.com" />

        <button type="submit">Enviar link de recuperação</button>
      </form>

      <p class="register">Lembrou da senha? <a href="login.html">Voltar ao login</a></p>
    </div>
  </div>

  <script>
    const form = document.getElementById("formReset");
    const mensagem = document.getElementById("mensagem");

    form.addEventListener("submit", async (e) => {
      e.preventDefault();

      const email = document.getElementById("email").value;
      const formData = new FormData();
      formData.append("email", email);
      const csrfResp = await fetch("csrf_token.php");
      const csrfData = await csrfResp.json();
      formData.append("_csrf", csrfData.token);

      const response = await fetch("enviar-reset.php", {
        method: "POST",
        body: formData,
      });

      const text = await response.text();

      mensagem.textContent = text;
      mensagem.classList.add("show");

      if (text.toLowerCase().includes("erro") || text.toLowerCase().includes("não")) {
        mensagem.classList.add("erro");
      } else {
        mensagem.classList.remove("erro");
      }

      setTimeout(() => {
        mensagem.classList.remove("show");
        mensagem.textContent = "";
      }, 4000);
    });
  </script>
</body>
</html>
