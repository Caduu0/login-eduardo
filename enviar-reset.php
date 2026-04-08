<?php
// enviar-reset.php - Gera token e envia e-mail com PHPMailer

require_once 'bootstrap.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';
require 'PHPMailer/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = db_connect();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo "Método não permitido.";
    exit;
}
csrf_verify_or_die();

$email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
if (!$email) {
    echo "Email inválido.";
    exit;
}

// Verifica se o email existe no banco
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    echo "Se o email existir, enviaremos o link de recuperação.";
    $stmt->close();
    exit;
}
$stmt->close();

// Gera token seguro para reset de senha (armazenando somente hash no banco)
$token = bin2hex(random_bytes(32));
$tokenHash = hash('sha256', $token);
$expires = date('Y-m-d H:i:s', strtotime('+1 hour')); // válido por 1 hora

// Remove tokens antigos não usados para o email
$stmt = $conn->prepare("DELETE FROM password_resets WHERE email = ? AND used = 0");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->close();

// Insere o novo token
$stmt = $conn->prepare("INSERT INTO password_resets (email, token, expires_at, used) VALUES (?, ?, ?, 0)");
$stmt->bind_param("sss", $email, $tokenHash, $expires);
if (!$stmt->execute()) {
    echo "Erro ao gerar token de recuperação.";
    $stmt->close();
    exit;
}
$stmt->close();

// Configura o PHPMailer para enviar o email
$mail = new PHPMailer(true);

try {
    // Configurações SMTP — ajuste conforme seu servidor
    $mail->isSMTP();
    $mail->Host = app_env('SMTP_HOST', 'smtp.gmail.com');
    $mail->SMTPAuth = true;
    $mail->Username = app_env('SMTP_USER', '');
    $mail->Password = app_env('SMTP_PASS', '');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = (int) app_env('SMTP_PORT', '587');

    // Remetente e destinatário
    $mail->setFrom(app_env('SMTP_FROM', $mail->Username), app_env('SMTP_FROM_NAME', 'Tela de Login'));
    $mail->addAddress($email);

    // Conteúdo do email
    $mail->isHTML(true);
    $mail->Subject = 'Recuperação de senha';
    $appUrl = rtrim(app_env('APP_URL', 'http://localhost/login'), '/');
    $resetLink = $appUrl . "/redefinir-senha.php?token=$token";

    $mail->Body = "
        <p>Olá,</p>
        <p>Você solicitou a recuperação de senha. Clique no link abaixo para criar uma nova senha:</p>
        <p><a href='$resetLink'>$resetLink</a></p>
        <p>O link é válido por 1 hora.</p>
        <p>Se você não solicitou, ignore este email.</p>
        <p>Atenciosamente,<br>Equipe Cadu Dev's</p>
    ";

    $mail->send();
    echo "Se o email existir, enviaremos o link de recuperação.";
} catch (Exception $e) {
    error_log("Erro ao enviar email: {$mail->ErrorInfo}");
    echo "Se o email existir, enviaremos o link de recuperação.";
}

$conn->close();
?>
