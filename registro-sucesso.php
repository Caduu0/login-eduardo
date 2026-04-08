<?php
session_start();
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Registro Concluído</title>
  <link rel="stylesheet" href="style.css" />
  <style>
    .progress-container {
      width: 80%;
      background-color: #ddd;
      border-radius: 20px;
      margin: 20px auto;
      height: 20px;
      overflow: hidden;
      box-shadow: 0 2px 5px rgba(0,0,0,0.2);
    }

    .progress-bar {
      height: 100%;
      width: 0%;
      background: linear-gradient(90deg, #f87171, #ef4444);
      border-radius: 20px 0 0 20px;
      animation: load 5s linear forwards;
    }

    @keyframes load {
      from { width: 0%; }
      to { width: 100%; }
    }
  </style>

  <script>
    setTimeout(() => {
      window.location.href = "login.html";
    }, 5000);
  </script>
</head>
<body>
  <div class="container">
    <div class="card" style="text-align:center;">
      <h2>Registro realizado com sucesso!</h2>
      <p>Você será redirecionado para a página de login em 5 segundos.</p>

      <div class="progress-container">
        <div class="progress-bar"></div>
      </div>

      <p><a href="login.html">Clique aqui para entrar agora</a></p>
    </div>
  </div>
</body>
</html>
