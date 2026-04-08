<?php
require_once 'bootstrap.php';

$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_or_die();
    $email = trim($_POST['email']);
    $senha = $_POST['password'];

    // Verifica se email já existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $_SESSION['erro_registro'] = "Email já está registrado.";
        header("Location: register.html");
        exit;
    }
    $stmt->close();

    // Insere novo usuário com status pendente
    $hashSenha = password_hash($senha, PASSWORD_BCRYPT);
    $status = 'Pendente';

    $stmt = $conn->prepare("INSERT INTO users (email, password, status) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $email, $hashSenha, $status);

    if ($stmt->execute()) {
        header("Location: registro-sucesso.php");
        exit;
    } else {
        $_SESSION['erro_registro'] = "Erro ao registrar usuário.";
        header("Location: register.html");
        exit;
    }
} else {
    header("Location: register.html");
    exit;
}
?>
