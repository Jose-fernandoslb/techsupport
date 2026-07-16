<?php
require_once 'config.php';

if (!isset($_SESSION['user_logged'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user_logged'];
$ticket_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$ticket_id) {
    header('Location: dashboard.php');
    exit;
}

// Buscar dados do chamado
$stmt = $pdo->prepare("
    SELECT t.*, u.name as client_name, u.email as client_email, tech.name as tech_name 
    FROM tickets t 
    JOIN users u ON t.user_id = u.id 
    LEFT JOIN users tech ON t.tech_id = tech.id 
    WHERE t.id = ?
");
$stmt->execute([$ticket_id]);
$ticket = $stmt->fetch();

if (!$ticket) {
    header('Location: dashboard.php');
    exit;
}

// Usuário comum só pode ver seus próprios chamados
if ($user['type'] === 'user' && $ticket['user_id'] != $user['id']) {
    header('Location: dashboard.php');
    exit;
}

$msg = '';

// Processar ações POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        die('Token de segurança inválido!');
    }

    $action = $_POST['action'] ?? '';

    // 1. Adicionar comentário/historico
    if ($action === 'add_comment') {
        $comment = trim($_POST['comment'] ?? '');
        if (!empty($comment)) {
            $stmt = $pdo->prepare("INSERT INTO ticket_history (ticket_id, user_id, message) VALUES (?, ?, ?)");
            $stmt->execute([$ticket_id, $user['id'], $comment]);
            $msg = "Comentário adicionado com sucesso!";
        }
    }

    // 2. Atualizar Status e Técnico (Apenas Tech ou Admin)
    if ($action === 'update_ticket' && $user['type'] !== 'user') {
        $new_status = $_POST['status'] ?? $ticket['status'];
        $tech_id = $_POST['tech_id'] !== '' ? $_POST['tech_id'] : null;

        $stmt = $pdo->prepare("UPDATE tickets SET status = ?, tech_id = ? WHERE id = ?");
        $stmt->execute([$new_status, $tech_id, $ticket_id]);

        // Registrar no histórico
        $history_msg = "Chamado atualizado. Status: {$new_status}";
        $stmt = $pdo->prepare("INSERT INTO ticket_history (ticket_id, user_id, message, status_change) VALUES (?, ?, ?, ?)");
        $stmt->execute([$ticket_id, $user['id'], $history_msg, $new_status]);

        header("Location: ticket_details.php?id={$ticket_id}");
        exit;
    }
}

// Buscar Lista de Técnicos
$techs = $pdo->query("SELECT id, name FROM users WHERE type IN ('tech', 'admin')")->fetchAll();

// Buscar Histórico
$stmtHist = $pdo->prepare("
    SELECT h.*, u.name as author_name, u.type as author_type 
    FROM ticket_history h 
    JOIN users u ON h.user_id = u.id 
    WHERE h.ticket_id = ? 
    ORDER BY h.created_at ASC
");
$stmtHist->execute([$ticket_id]);
$history = $stmtHist->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chamado <?= htmlspecialchars($ticket['ticket_code']) ?></title>
    <link rel="stylesheet" href="assets/style2.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dash-body">
    <div class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-headset" style="font-size:24px; color:var(--primary);"></i>
            <div><strong>TechSupport</strong></div>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="fa-solid fa-arrow-left"></i> Voltar ao Painel</a></li>
            <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sair</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="header-top">
            <h2>Chamado <?= htmlspecialchars($ticket['ticket_code']) ?></h2>
            <span class="badge badge-<?= strtolower(str_replace(' ', '', $ticket['status'])) ?>"><?= $ticket['status'] ?></span>
        </div>

        <?php if ($msg): ?>
            <div style="background:#d1fae5; color:#065f46; padding:10px; border-radius:6px; margin-bottom:15px;"><?= $msg ?></div>
        <?php endif; ?>

        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:20px;">
            <div>
                <div class="content-section" style="margin-bottom:20px;">
                    <h3><?= htmlspecialchars($ticket['title']) ?></h3>
                    <p style="margin-top:10px; color:var(--text-light);"><?= nl2br(htmlspecialchars($ticket['description'])) ?></p>
                </div>

                <div class="content-section">
                    <h3>Histórico e Atendimento</h3>
                    <div style="margin:20px 0;">
                        <?php foreach ($history as $item): ?>
                            <div style="border-bottom:1px solid var(--border-light); padding:10px 0;">
                                <strong><?= htmlspecialchars($item['author_name']) ?></strong> 
                                <small style="color:var(--text-muted-light);">(<?= ucfirst($item['author_type']) ?> - <?= date('d/m/Y H:i', strtotime($item['created_at'])) ?>)</small>
                                <p style="margin-top:5px;"><?= nl2br(htmlspecialchars($item['message'])) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($ticket['status'] !== 'Resolvido'): ?>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="action" value="add_comment">
                            <div class="input-group">
                                <textarea name="comment" rows="3" style="width:100%; padding:10px; border-radius:8px; border:1px solid var(--border-light);" placeholder="Escreva uma mensagem ou atualização..." required></textarea>
                            </div>
                            <button type="submit" class="btn-primary" style="width:auto; padding:10px 20px;">Enviar Resposta</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <div class="content-section">
                    <h3>Informações</h3>
                    <br>
                    <p><strong>Solicitante:</strong> <?= htmlspecialchars($ticket['client_name']) ?></p>
                    <p><strong>Categoria:</strong> <?= htmlspecialchars($ticket['category']) ?></p>
                    <p><strong>Prioridade:</strong> <?= htmlspecialchars($ticket['priority']) ?></p>
                    <p><strong>Técnico Responsável:</strong> <?= htmlspecialchars($ticket['tech_name'] ?? 'Não atribuído') ?></p>
                    <br>

                    <?php if ($user['type'] !== 'user'): ?>
                        <hr style="border-top:1px solid var(--border-light); margin:15px 0;">
                        <h4>Gerenciar Atendimento</h4>
                        <br>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="action" value="update_ticket">

                            <label style="font-size:12px;">Atribuir Técnico:</label>
                            <select name="tech_id" style="width:100%; padding:8px; margin-bottom:15px; border-radius:6px;">
                                <option value="">Sem técnico</option>
                                <?php foreach ($techs as $t): ?>
                                    <option value="<?= $t['id'] ?>" <?= $ticket['tech_id'] == $t['id'] ? 'selected' : '' ?>><?= htmlspecialchars($t['name']) ?></option>
                                <?php endforeach; ?>
                            </select>

                            <label style="font-size:12px;">Status:</label>
                            <select name="status" style="width:100%; padding:8px; margin-bottom:15px; border-radius:6px;">
                                <option value="Aberto" <?= $ticket['status'] === 'Aberto' ? 'selected' : '' ?>>Aberto</option>
                                <option value="Em andamento" <?= $ticket['status'] === 'Em andamento' ? 'selected' : '' ?>>Em andamento</option>
                                <option value="Aguardando resposta" <?= $ticket['status'] === 'Aguardando resposta' ? 'selected' : '' ?>>Aguardando resposta</option>
                                <option value="Resolvido" <?= $ticket['status'] === 'Resolvido' ? 'selected' : '' ?>>Resolvido</option>
                            </select>

                            <button type="submit" class="btn-primary">Atualizar Chamado</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>