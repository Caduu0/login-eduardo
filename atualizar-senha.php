<?php
// atualizar-senha.php
require_once 'bootstrap.php';
require_once 'log_helper.php';

$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify_or_die();
    $token = trim($_POST['token'] ?? '');
    $novaSenha = trim($_POST['senha'] ?? '');

    if (!$token || !$novaSenha) {
        echo "Token ou senha inválidos.";
        exit;
    }

    if (strlen($novaSenha) < 6) {
        echo "A senha deve ter no mínimo 6 caracteres.";
        exit;
    }

    $tokenHash = hash('sha256', $token);
    $stmt = $conn->prepare("SELECT email, expires_at, used FROM password_resets WHERE token = ?");
    $stmt->bind_param("s", $tokenHash);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if (!$row) {
        echo "Token inválido.";
        exit;
    }

    if ($row['used'] == 1) {
        echo "Este link de redefinição já foi usado.";
        exit;
    }

    if (strtotime($row['expires_at']) < time()) {
        echo "Token expirado. Solicite uma nova redefinição.";
        exit;
    }

    $email = $row['email'];
    $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);

    // Transação para garantir atomicidade
    $conn->begin_transaction();

    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->bind_param("ss", $senhaHash, $email);
    if (!$stmt->execute() || $stmt->affected_rows === 0) {
        $conn->rollback();
        echo "Erro ao atualizar a senha.";
        exit;
    }
    $stmt->close();

    $stmt = $conn->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
    $stmt->bind_param("s", $tokenHash);
    if (!$stmt->execute()) {
        $conn->rollback();
        echo "Erro ao marcar token como usado.";
        exit;
    }
    $stmt->close();

    registrarLog($conn, $email, "Mudança de senha", "Usuário alterou a senha via reset.");

    $conn->commit();

    echo "Senha atualizada com sucesso.";
} else {
    echo "Método inválido.";
}

$conn->close();
