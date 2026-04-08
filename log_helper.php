<?php
function registrarLog($conn, $userEmail, $acao, $detalhes, $ip = null) {
    $ipAddress = $ip ?: ($_SERVER['REMOTE_ADDR'] ?? 'DESCONHECIDO');
    $stmt = $conn->prepare("INSERT INTO logs (user_email, acao, detalhes, ip_address) VALUES (?, ?, ?, ?)");
    if (!$stmt) {
        return;
    }
    $stmt->bind_param("ssss", $userEmail, $acao, $detalhes, $ipAddress);
    $stmt->execute();
    $stmt->close();
}
?>
