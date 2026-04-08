<?php
require_once 'bootstrap.php';
require_once 'log_helper.php';

header('Content-Type: application/json; charset=utf-8');
$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_or_die();
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    if (!$email || empty($senha)) {
        echo json_encode(['status' => 'error', 'mensagem' => 'Email ou senha inválidos.']);
        exit;
    }

    // Buscar usuário com status
    $stmt = $conn->prepare("SELECT id, email, password, role, status FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($senha, $user['password'])) {
        // Verifica o status da conta
        if ($user['status'] === 'Pendente') {
            echo json_encode(['status' => 'error', 'mensagem' => 'Sua conta ainda não foi aprovada.']);
            exit;
        }

        if ($user['status'] === 'Rejeitado') {
            echo json_encode(['status' => 'error', 'mensagem' => 'Seu cadastro foi rejeitado.']);
            exit;
        }

        // Login permitido
        session_regenerate_on_login();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['usuario'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        // Atualizar status_online
        $updateStmt = $conn->prepare("UPDATE users SET status_online = 1 WHERE email = ?");
        $updateStmt->bind_param("s", $email);
        $updateStmt->execute();
        $updateStmt->close();

        registrarLog($conn, $email, "Login", "Usuário fez login com sucesso.");

        echo json_encode(['status' => 'ok']);
        exit;
    } else {
        echo json_encode(['status' => 'error', 'mensagem' => 'Email ou senha inválidos.']);
        exit;
    }
} else {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'mensagem' => 'Método não permitido.']);
    exit;
}
?>
