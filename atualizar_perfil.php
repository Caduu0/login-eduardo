<?php
require_once 'bootstrap.php';
require 'log_helper.php'; // Supondo que sua função registrarLog está aqui

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$conn = db_connect();
csrf_verify_or_die();

$user_id = $_SESSION['user_id'];
$emailSessao = $_SESSION['usuario'];

// Buscar dados atuais do usuário para comparar mudanças
$stmt = $conn->prepare("SELECT nome_usuario, email, avatar FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$usuarioAtual = $result->fetch_assoc();
$stmt->close();

$nomeAtual = $usuarioAtual['nome_usuario'];
$emailAtual = $usuarioAtual['email'];
$avatarAtual = $usuarioAtual['avatar'];

// Receber dados do formulário
$novoNome = trim($_POST['nome_usuario'] ?? '');
$novoEmail = trim($_POST['novo_email'] ?? '');
$senhaAtual = $_POST['senha_atual'] ?? '';
$novaSenha = $_POST['nova_senha'] ?? '';
$avatarNovo = $_FILES['avatar'] ?? null;

// Função para validar senha atual (básica)
$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($hashSenha);
$stmt->fetch();
$stmt->close();

if (!password_verify($senhaAtual, $hashSenha)) {
    $_SESSION['msg_error'] = "Senha atual incorreta.";
    header('Location: perfil.php');
    exit;
}

// Atualizações que serão feitas
$alteracoes = [];

// Atualizar nome se mudou
if ($novoNome && $novoNome !== $nomeAtual) {
    $alteracoes[] = "nome_usuario = ?";
}

// Atualizar email se mudou
if ($novoEmail && $novoEmail !== $emailAtual) {
    $alteracoes[] = "email = ?";
}

// Atualizar senha se foi preenchida
if (!empty($novaSenha)) {
    $alteracoes[] = "password = ?";
}

// Atualizar avatar se foi enviado um arquivo válido
$avatarAtualizado = false;
if ($avatarNovo && isset($avatarNovo['tmp_name']) && is_uploaded_file($avatarNovo['tmp_name'])) {
    // Validação forte: MIME real via finfo + tamanho
    $tiposPermitidos = ['image/jpeg', 'image/png', 'image/gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeReal = finfo_file($finfo, $avatarNovo['tmp_name']);
    finfo_close($finfo);
    if (in_array($mimeReal, $tiposPermitidos, true) && $avatarNovo['size'] <= 2 * 1024 * 1024) { // 2MB
        $extensao = pathinfo($avatarNovo['name'], PATHINFO_EXTENSION);
        $novoNomeArquivo = uniqid('avatar_') . '.' . $extensao;
        $caminhoDestino = "uploads/avatars/" . $novoNomeArquivo;
        if (move_uploaded_file($avatarNovo['tmp_name'], $caminhoDestino)) {
            $alteracoes[] = "avatar = ?";
            $avatarAtualizado = true;
        } else {
            $_SESSION['msg_error'] = "Erro ao salvar o avatar.";
            header('Location: perfil.php');
            exit;
        }
    } else {
        $_SESSION['msg_error'] = "Arquivo de avatar inválido ou muito grande.";
        header('Location: perfil.php');
        exit;
    }
}

// Se não houver alterações
if (empty($alteracoes)) {
    $_SESSION['msg_success'] = "Nenhuma alteração realizada.";
    header('Location: perfil.php');
    exit;
}

// Montar query dinâmica
$sql = "UPDATE users SET " . implode(", ", $alteracoes) . " WHERE id = ?";
$stmt = $conn->prepare($sql);

$params = [];
$types = '';

// Bind dos parâmetros na ordem
if ($novoNome && $novoNome !== $nomeAtual) {
    $params[] = $novoNome;
    $types .= 's';
}
if ($novoEmail && $novoEmail !== $emailAtual) {
    $params[] = $novoEmail;
    $types .= 's';
}
if (!empty($novaSenha)) {
    $senhaHash = password_hash($novaSenha, PASSWORD_DEFAULT);
    $params[] = $senhaHash;
    $types .= 's';
}
if ($avatarAtualizado) {
    $params[] = $novoNomeArquivo;
    $types .= 's';
}

$params[] = $user_id;
$types .= 'i';

$stmt->bind_param($types, ...$params);
$exec = $stmt->execute();
$stmt->close();

if (!$exec) {
    $_SESSION['msg_error'] = "Erro ao atualizar perfil.";
    header('Location: perfil.php');
    exit;
}

// Registrar logs das alterações
if ($novoNome && $novoNome !== $nomeAtual) {
    registrarLog($conn, $emailSessao, "Alteração de Nome", "Nome de usuário alterado de '$nomeAtual' para '$novoNome'.");
}
if ($novoEmail && $novoEmail !== $emailAtual) {
    registrarLog($conn, $emailSessao, "Alteração de E-mail", "E-mail alterado de '$emailAtual' para '$novoEmail'.");
}
if (!empty($novaSenha)) {
    registrarLog($conn, $emailSessao, "Alteração de Senha", "Senha do usuário foi alterada.");
}
if ($avatarAtualizado) {
    registrarLog($conn, $emailSessao, "Alteração de Avatar", "Avatar do usuário foi atualizado.");
}

$_SESSION['msg_success'] = "Perfil atualizado com sucesso.";
header('Location: perfil.php');
exit;
?>
