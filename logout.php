<?php
require_once 'bootstrap.php';

csrf_verify_or_die();

// Verifica se o usuário está logado para pegar o email antes de destruir a sessão
if (!isset($_SESSION['usuario'])) {
    // Se não estiver logado, redireciona direto para login
    header("Location: login.html");
    exit;
}

$usuarioEmail = $_SESSION['usuario'];

$conn = db_connect();
if ($conn->connect_error) {
    // Se der erro na conexão, tenta seguir logout mesmo assim
    // Poderia registrar erro em log aqui, se desejar
} else {
    include 'log_helper.php';

    // Atualiza status_online para 0 com prepared statement
    $stmt = $conn->prepare("UPDATE users SET status_online = 0 WHERE email = ?");
    $stmt->bind_param("s", $usuarioEmail);
    $stmt->execute();
    $stmt->close();

    // Registra log de logout
    registrarLog($conn, $usuarioEmail, "Logout", "Usuário saiu da conta.");

    $conn->close();
}

// Agora destrói a sessão
session_unset();
session_destroy();

// Redireciona para login
header("Location: login.html");
exit;
?>
