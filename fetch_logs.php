<?php
require_once 'bootstrap.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'master'])) {
    http_response_code(403);
    exit('Acesso negado');
}

if (!isset($_GET['email']) || !filter_var($_GET['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    exit('Email inválido');
}

$email = $_GET['email'];
$page = isset($_GET['page']) ? max((int)$_GET['page'], 1) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

$filterAcao = isset($_GET['acao']) ? trim($_GET['acao']) : '';
$filterIP = isset($_GET['ip']) ? trim($_GET['ip']) : '';

$conn = db_connect();

$where = "user_email = ?";
$params = [$email];
$types = "s";

if ($filterAcao !== '') {
    $where .= " AND acao LIKE ?";
    $params[] = "%$filterAcao%";
    $types .= "s";
}
if ($filterIP !== '') {
    $where .= " AND ip_address LIKE ?";
    $params[] = "%$filterIP%";
    $types .= "s";
}

// === EXPORTAÇÃO CSV ===
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $sqlExport = "SELECT acao, detalhes, data_hora, ip_address FROM logs WHERE $where ORDER BY data_hora DESC";
    $stmtExport = $conn->prepare($sqlExport);
    if (!$stmtExport) {
        http_response_code(500);
        exit("Erro na preparação da consulta: " . $conn->error);
    }
    $stmtExport->bind_param($types, ...$params);
    $stmtExport->execute();
    $resultExport = $stmtExport->get_result();

    // Limpa buffer para evitar problemas com headers
    if (ob_get_length()) ob_end_clean();

    // Cabeçalhos para download CSV
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=logs.csv');
    header('Pragma: no-cache');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // BOM UTF-8 para melhor compatibilidade (Excel etc)
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    fputcsv($output, ['Ação', 'Detalhes', 'Data e Hora', 'IP']); // Cabeçalho CSV

    while ($row = $resultExport->fetch_assoc()) {
        fputcsv($output, [$row['acao'], $row['detalhes'], $row['data_hora'], $row['ip_address']]);
    }

    fclose($output);
    $stmtExport->close();
    $conn->close();
    exit; // Para o script aqui, só exporta CSV
}
// =======================

// CONTAGEM PARA PAGINAÇÃO
$countStmt = $conn->prepare("SELECT COUNT(*) FROM logs WHERE $where");
$countStmt->bind_param($types, ...$params);
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();

$totalPages = ceil($totalRows / $perPage);

$sql = "SELECT id, acao, detalhes, data_hora, ip_address FROM logs WHERE $where ORDER BY data_hora DESC LIMIT ? OFFSET ?";
$paramsWithLimit = $params;
$typesWithLimit = $types . "ii";
$paramsWithLimit[] = $perPage;
$paramsWithLimit[] = $offset;

$stmt = $conn->prepare($sql);
$stmt->bind_param($typesWithLimit, ...$paramsWithLimit);
$stmt->execute();
$result = $stmt->get_result();

$logs = $result->fetch_all(MYSQLI_ASSOC);
?>

<style>
/* Seu CSS para tabela e botões, mantendo seu estilo já existente */
.logs-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0 12px;
  background-color: transparent;
  border-radius: 14px;
  overflow: hidden;
  box-shadow: 0 8px 24px rgba(0,0,0,0.3);
  margin-top: 20px;
  color: #e0e7ff;
  font-family: 'Inter', sans-serif;
}

.logs-table thead tr {
  background-color: #334155;
}

.logs-table thead th {
  padding: 14px 20px;
  text-align: left;
  font-weight: 600;
  font-size: 1rem;
  color: #cbd5e1;
}

.logs-table tbody tr {
  background: linear-gradient(90deg, #334155 0%, #3b4252 100%);
  box-shadow: 0 4px 6px rgba(0,0,0,0.3);
  border-radius: 14px;
  cursor: default;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.logs-table tbody tr:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 16px rgba(248, 113, 113, 0.4);
}

.logs-table td {
  padding: 14px 20px;
  vertical-align: middle;
  font-size: 0.95rem;
  color: #e0e7ff;
}

.logs-table td:last-child {
  text-align: center;
}

.logs-table button {
  background-color: #ef4444;
  border: none;
  color: white;
  padding: 6px 12px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.2s ease;
}

.logs-table button:hover {
  background-color: #dc2626;
}

.pagination {
  margin-top: 1.5rem;
  text-align: center;
  font-family: 'Inter', sans-serif;
}

.pagination a {
  display: inline-block;
  margin: 0 6px;
  padding: 8px 16px;
  border-radius: 12px;
  background-color: #e0e7ff;
  color: #334155;
  font-weight: 600;
  text-decoration: none;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
  transition: background-color 0.25s ease, color 0.25s ease;
}

.pagination a.active,
.pagination a:hover {
  background-color: #6366f1;
  color: white;
  box-shadow: 0 4px 12px rgba(99, 102, 241, 0.8);
}

#toggle-filtros {
  background-color: #6366f1;
  color: white;
  border: none;
  padding: 10px 22px;
  border-radius: 12px;
  font-weight: 700;
  cursor: pointer;
  font-family: 'Inter', sans-serif;
  box-shadow: 0 4px 15px rgba(99, 102, 241, 0.7);
  transition: background-color 0.3s ease, box-shadow 0.3s ease;
  margin-bottom: 1rem;
  display: none;
}
#toggle-filtros:hover {
  background-color: #4f46e5;
  box-shadow: 0 6px 25px rgba(79, 70, 229, 0.9);
}

#form-filtros {
  display: none;
  margin-bottom: 1.5rem;
  font-family: 'Inter', sans-serif;
}
#form-filtros input[type="text"] {
  padding: 10px 16px;
  border-radius: 10px;
  border: 1.8px solid #cbd5e1;
  font-size: 1rem;
  margin-right: 12px;
  width: 180px;
  transition: border-color 0.3s ease;
}
#form-filtros input[type="text"]:focus {
  outline: none;
  border-color: #6366f1;
  box-shadow: 0 0 6px rgba(99, 102, 241, 0.7);
}

#form-filtros button {
  padding: 10px 20px;
  border-radius: 12px;
  border: none;
  font-weight: 700;
  cursor: pointer;
  font-size: 1rem;
  transition: background-color 0.3s ease;
}

#form-filtros button[type="submit"]:not([name="export"]) {
  background-color: #4f46e5;
  color: white;
  margin-right: 10px;
  box-shadow: 0 4px 12px rgba(79, 70, 229, 0.7);
}
#form-filtros button[type="submit"]:not([name="export"]):hover {
  background-color: #3730a3;
}

#form-filtros button[name="export"] {
  background-color: #22c55e;
  color: white;
  box-shadow: 0 4px 12px rgba(34, 197, 94, 0.7);
}
#form-filtros button[name="export"]:hover {
  background-color: #16a34a;
}
</style>

<button id="toggle-filtros" aria-expanded="false" aria-controls="form-filtros" type="button">
  🔽 Filtros e Exportação
</button>

<form id="form-filtros" aria-hidden="true">
  <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
  <input type="text" name="acao" placeholder="Filtrar por ação" value="<?= htmlspecialchars($filterAcao) ?>" aria-label="Filtrar por ação">
  <input type="text" name="ip" placeholder="Filtrar por IP" value="<?= htmlspecialchars($filterIP) ?>" aria-label="Filtrar por IP">
  <button type="submit">🔍 Filtrar</button>
  <button type="submit" name="export" value="csv">⬇️ Exportar CSV</button>
</form>

<script>
  const toggleBtn = document.getElementById('toggle-filtros');
  const formFiltros = document.getElementById('form-filtros');

  toggleBtn.addEventListener('click', () => {
    const isVisible = formFiltros.style.display === 'block';
    formFiltros.style.display = isVisible ? 'none' : 'block';
    toggleBtn.textContent = isVisible ? '🔽 Filtros e Exportação' : '🔼 Ocultar Filtros';
    toggleBtn.setAttribute('aria-expanded', !isVisible);
    formFiltros.setAttribute('aria-hidden', isVisible);
  });

  window.addEventListener('DOMContentLoaded', () => {
    toggleBtn.style.display = 'inline-block';
  });
</script>

<h2 style="color:#f87171; margin-bottom: 0.5rem; font-weight: 600; font-size: 1.4rem;">
  📂 Resultados dos Logs
</h2>

<table class="logs-table" aria-live="polite" aria-label="Logs do usuário <?= htmlspecialchars($email) ?>">
  <thead>
    <tr>
      <th>Ação</th>
      <th>Detalhes</th>
      <th>Data e Hora</th>
      <th>IP</th>
      <th>Ações</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($logs)): ?>
      <tr>
        <td colspan="5" style="text-align:center; color:#f87171; font-weight:600;">
          ❌ Nenhum log encontrado.
        </td>
      </tr>
    <?php else: ?>
      <?php foreach ($logs as $row): ?>
        <tr>
          <td><?= htmlspecialchars($row['acao']) ?></td>
          <td title="<?= htmlspecialchars($row['detalhes']) ?>"><?= htmlspecialchars($row['detalhes']) ?></td>
          <td><?= $row['data_hora'] ?></td>
          <td><?= htmlspecialchars($row['ip_address']) ?></td>
          <td>
            <?php if ($_SESSION['role'] === 'master'): ?>
              <button type="button"
                      onclick="deletarLog(<?= (int)$row['id'] ?>, this)"
                      title="Deletar log"
                      style="background: transparent; border: none; cursor: pointer;">
                <span style="
                      display: inline-block;
                      background: #ef4444;
                      color: white;
                      padding: 6px 10px;
                      border-radius: 8px;
                      font-size: 16px;
                      box-shadow: 0 2px 6px rgba(0,0,0,0.2);
                      transition: background-color 0.2s ease;
                    ">🗑️</span>
              </button>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    <?php endif; ?>
  </tbody>
</table>

<div class="pagination" role="navigation" aria-label="Paginação dos logs">
  <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?email=<?= urlencode($email) ?>&page=<?= $i ?>&acao=<?= urlencode($filterAcao) ?>&ip=<?= urlencode($filterIP) ?>"
       class="<?= $i === $page ? 'active' : '' ?>"
       aria-current="<?= $i === $page ? 'page' : '' ?>">
      <?= $i ?>
    </a>
  <?php endfor; ?>
</div>

<?php
$stmt->close();
$conn->close();
?>
