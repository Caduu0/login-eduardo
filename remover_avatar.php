<?php
require_once 'bootstrap.php';

// Verifica sessão
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

// Dados do usuário logado
$user_id = $_SESSION['user_id'];
$email = $_SESSION['usuario'] ?? 'desconhecido';
$uploadDir = 'uploads/avatars/';

// Conexão
$conn = db_connect();
csrf_verify_or_die();

// Inclui helper de log
require_once 'log_helper.php';

// Obtém avatar atual
$stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
if (!$stmt) {
    $_SESSION['msg_error'] = "Erro ao preparar consulta.";
    header("Location: perfil.php");
    exit;
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

$avatarRemovido = false;

// Remove arquivo físico, se existir
if (!empty($user['avatar']) && file_exists($uploadDir . $user['avatar'])) {
    if (@unlink($uploadDir . $user['avatar'])) {
        $avatarRemovido = true;
    }
}

// Atualiza banco (avatar = NULL)
$stmt = $conn->prepare("UPDATE users SET avatar = NULL WHERE id = ?");
if (!$stmt) {
    $_SESSION['msg_error'] = "Erro ao preparar atualização.";
    header("Location: perfil.php");
    exit;
}
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    $_SESSION['msg_success'] = "Avatar removido com sucesso!";

    // Registrar log apenas se foi removido de fato
    if ($avatarRemovido) {
        registrarLog($conn, $email, "Remoção de Avatar", "O usuário removeu seu avatar.");
    }
} else {
    $_SESSION['msg_error'] = "Erro ao atualizar dados no banco.";
}

$stmt->close();
$conn->close();

header("Location: perfil.php");
exit;
?>
