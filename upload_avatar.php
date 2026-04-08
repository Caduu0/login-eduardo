<?php
require_once 'bootstrap.php';

if (!isset($_SESSION['user_id'])) {  // Certifique-se que o login salva user_id na sessão
    header("Location: login.html");
    exit;
}

$user_id = $_SESSION['user_id'];
$uploadDir = 'uploads/avatars/';
$maxSize = 2 * 1024 * 1024; // 2MB

$conn = db_connect();
csrf_verify_or_die();

if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $fileTmpPath = $_FILES['avatar']['tmp_name'];
    $fileName = $_FILES['avatar']['name'];
    $fileSize = $_FILES['avatar']['size'];

    // Detecta mime type usando finfo (mais seguro que $_FILES['type'])
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $fileType = finfo_file($finfo, $fileTmpPath);
    finfo_close($finfo);

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];

    if (!in_array($fileType, $allowedTypes)) {
        $_SESSION['msg_error'] = "Tipo de arquivo inválido. Apenas JPG, PNG e GIF permitidos.";
        header("Location: perfil.php");
        exit;
    }

    if ($fileSize > $maxSize) {
        $_SESSION['msg_error'] = "Arquivo muito grande (máx. 2MB).";
        header("Location: perfil.php");
        exit;
    }

    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $newFileName = uniqid("avatar_") . '.' . $ext;
    $destPath = $uploadDir . $newFileName;

    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Pega avatar antigo para remover arquivo físico
    $stmt = $conn->prepare("SELECT avatar FROM users WHERE id = ?");
    if (!$stmt) {
        $_SESSION['msg_error'] = "Erro interno ao preparar consulta.";
        header("Location: perfil.php");
        exit;
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc();
    $stmt->close();

    if (!empty($user['avatar']) && file_exists($uploadDir . $user['avatar'])) {
        @unlink($uploadDir . $user['avatar']); // Suprimir erro se não conseguir apagar
    }

    if (move_uploaded_file($fileTmpPath, $destPath)) {
        $stmt = $conn->prepare("UPDATE users SET avatar = ? WHERE id = ?");
        if (!$stmt) {
            $_SESSION['msg_error'] = "Erro interno ao preparar atualização.";
            header("Location: perfil.php");
            exit;
        }
        $stmt->bind_param("si", $newFileName, $user_id);
        if ($stmt->execute()) {
            $_SESSION['msg_success'] = "Avatar atualizado com sucesso!";
        } else {
            $_SESSION['msg_error'] = "Erro ao atualizar avatar no banco de dados.";
            @unlink($destPath); // Apaga arquivo recém enviado para evitar lixo
        }
        $stmt->close();
    } else {
        $_SESSION['msg_error'] = "Erro ao mover o arquivo para o diretório final.";
    }
} else {
    $_SESSION['msg_error'] = "Nenhum arquivo enviado ou erro no envio.";
}

$conn->close();
header("Location: perfil.php");
exit;
