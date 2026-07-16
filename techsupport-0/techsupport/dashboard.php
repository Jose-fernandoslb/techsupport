<?php
require_once 'config.php';

if (!isset($_SESSION['user_logged'])) {
    header('Location: index.php');
    exit;
}

$user = $_SESSION['user_logged'];
$error = '';
$success = '';

// Processar atribuição rápida por Admin/Técnico
if (isset($_POST['action_assign']) && in_array($user['type'], ['tech', 'admin'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $tech_id = ($user['type'] === 'admin' && !empty($_POST['tech_id'])) ? (int)$_POST['tech_id'] : $user['id'];

    $stmt = $pdo->prepare("UPDATE tickets SET tech_id = :tech_id, status = 'Em andamento' WHERE id = :id");
    if ($stmt->execute(['tech_id' => $tech_id, 'id' => $ticket_id])) {
        // Registrar no histórico
        $stmtHist = $pdo->prepare("INSERT INTO ticket_history (ticket_id, user_id, message, status_change) VALUES (:ticket_id, :user_id, :msg, 'Em andamento')");
        $stmtHist->execute([
            'ticket_id' => $ticket_id,
            'user_id' => $user['id'],
            'msg' => 'Técnico atribuído ao chamado.'
        ]);
        $success = 'Atribuição realizada com sucesso!';
    }
}

// Processar Abertura de Chamado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_create'])) {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $priority = trim($_POST['priority'] ?? 'Média');
    $description = trim($_POST['description'] ?? '');

    if (!empty($title) && !empty($category) && !empty($description)) {
        $ticket_code = 'CH' . rand(10000, 99999);

        $stmt = $pdo->prepare("INSERT INTO tickets (ticket_code, title, description, category, priority, user_id) VALUES (:code, :title, :desc, :cat, :prio, :uid)");
        if ($stmt->execute([
            'code' => $ticket_code,
            'title' => $title,
            'desc' => $description,
            'cat' => $category,
            'prio' => $priority,
            'uid' => $user['id']
        ])) {
            $success = "Chamado #$ticket_code aberto com sucesso!";
        } else {
            $error = 'Erro ao abrir o chamado. Tente novamente.';
        }
    } else {
        $error = 'Preencha todos os campos obrigatórios.';
    }
}

// Buscar lista de técnicos para atribuição (Apenas Admin)
$technicians = [];
if ($user['type'] === 'admin') {
    $stmtTechs = $pdo->query("SELECT id, name FROM users WHERE type IN ('tech', 'admin') ORDER BY name ASC");
    $technicians = $stmtTechs->fetchAll();
}

// Buscar Chamados
if ($user['type'] === 'admin') {
    $sql = "SELECT t.*, u.name as client_name, tech.name as tech_name 
            FROM tickets t 
            JOIN users u ON t.user_id = u.id 
            LEFT JOIN users tech ON t.tech_id = tech.id 
            ORDER BY t.created_at DESC";
    $stmt = $pdo->query($sql);
} elseif ($user['type'] === 'tech') {
    $sql = "SELECT t.*, u.name as client_name, tech.name as tech_name 
            FROM tickets t 
            JOIN users u ON t.user_id = u.id 
            LEFT JOIN users tech ON t.tech_id = tech.id 
            WHERE t.tech_id = :tech_id OR t.tech_id IS NULL
            ORDER BY t.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['tech_id' => $user['id']]);
} else {
    $sql = "SELECT t.*, u.name as client_name, tech.name as tech_name 
            FROM tickets t 
            JOIN users u ON t.user_id = u.id 
            LEFT JOIN users tech ON t.tech_id = tech.id 
            WHERE t.user_id = :uid 
            ORDER BY t.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['uid' => $user['id']]);
}
$tickets = $stmt->fetchAll();

// Estatísticas para os cards
$total_tickets = count($tickets);
$open_tickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Aberto'));
$progress_tickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Em andamento'));
$resolved_tickets = count(array_filter($tickets, fn($t) => $t['status'] === 'Resolvido'));
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechSupport - Painel Principal</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="dashboard-body">

    <div class="sidebar">
        <div class="brand">
            <i class="fa-solid fa-headset"></i>
            <h2>TechSupport</h2>
        </div>
        
        <div class="user-info">
            <i class="fa-solid fa-circle-user avatar"></i>
            <div>
                <strong><?= htmlspecialchars($user['name']) ?></strong>
                <span class="badge-role <?= $user['type'] ?>"><?= strtoupper($user['type']) ?></span>
            </div>
        </div>

        <nav class="nav-menu">
            <a href="dashboard.php" class="active"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
            <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sair</a>
        </nav>
    </div>

    <main class="main-content">
        <header class="top-bar">
            <h1>Painel de Controle</h1>
            <span class="date-display"><?= date('d/m/Y') ?></span>
        </header>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fa-solid fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="fa-solid fa-exclamation-triangle"></i> <?= $error ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="card-stat">
                <div class="icon bg-primary"><i class="fa-solid fa-ticket"></i></div>
                <div>
                    <h3><?= $total_tickets ?></h3>
                    <p>Total de Chamados</p>
                </div>
            </div>
            <div class="card-stat">
                <div class="icon bg-warning"><i class="fa-solid fa-folder-open"></i></div>
                <div>
                    <h3><?= $open_tickets ?></h3>
                    <p>Em Aberto</p>
                </div>
            </div>
            <div class="card-stat">
                <div class="icon bg-info"><i class="fa-solid fa-spinner"></i></div>
                <div>
                    <h3><?= $progress_tickets ?></h3>
                    <p>Em Andamento</p>
                </div>
            </div>
            <div class="card-stat">
                <div class="icon bg-success"><i class="fa-solid fa-circle-check"></i></div>
                <div>
                    <h3><?= $resolved_tickets ?></h3>
                    <p>Resolvidos</p>
                </div>
            </div>
        </div>

        <?php if ($user['type'] === 'user' || $user['type'] === 'admin'): ?>
        <section class="section-box">
            <h2><i class="fa-solid fa-plus-circle"></i> Abrir Novo Chamado</h2>
            <form method="POST" class="ticket-form">
                <input type="hidden" name="action_create" value="1">
                <div class="form-grid">
                    <div class="input-group">
                        <label>Título do Incident / Solicitacao</label>
                        <input type="text" name="title" placeholder="Ex: Impressora sem conexão" required>
                    </div>

                    <div class="input-group">
                        <label>Categoria</label>
                        <select name="category" required>
                            <option value="">Selecione...</option>
                            <option value="Hardware">Hardware</option>
                            <option value="Redes">Redes</option>
                            <option value="Sistemas">Sistemas</option>
                            <option value="Equipamentos">Equipamentos</option>
                        </select>
                    </div>

                    <div class="input-group">
                        <label>Prioridade</label>
                        <select name="priority">
                            <option value="Baixa">Baixa</option>
                            <option value="Média" selected>Média</option>
                            <option value="Alta">Alta</option>
                        </select>
                    </div>
                </div>

                <div class="input-group full-width">
                    <label>Descrição detalhada do problema</label>
                    <textarea name="description" rows="3" placeholder="Descreva os detalhes..." required></textarea>
                </div>

                <button type="submit" class="btn-primary"><i class="fa-solid fa-paper-plane"></i> Registrar Chamado</button>
            </form>
        </section>
        <?php endif; ?>

        <section class="section-box">
            <h2><i class="fa-solid fa-list-check"></i> Fila de Chamados</h2>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Título</th>
                            <th>Cliente</th>
                            <th>Categoria</th>
                            <th>Prioridade</th>
                            <th>Status</th>
                            <th>Técnico</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding: 20px;">Nenhum chamado registrado.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $t): ?>
                                <tr>
                                    <td><strong>#<?= htmlspecialchars($t['ticket_code']) ?></strong></td>
                                    <td><?= htmlspecialchars($t['title']) ?></td>
                                    <td><?= htmlspecialchars($t['client_name']) ?></td>
                                    <td><span class="tag"><?= htmlspecialchars($t['category']) ?></span></td>
                                    <td><span class="priority <?= strtolower($t['priority']) ?>"><?= $t['priority'] ?></span></td>
                                    <td><span class="status-badge <?= str_replace(' ', '-', strtolower($t['status'])) ?>"><?= $t['status'] ?></span></td>
                                    <td>
                                        <?php if ($t['tech_name']): ?>
                                            <i class="fa-solid fa-user-gear"></i> <?= htmlspecialchars($t['tech_name']) ?>
                                        <?php else: ?>
                                            <em style="color:#888;">Sem Atribuição</em>
                                        <?php endif; ?>
                                    </td>
                                    <td class="action-cell">
                                        <a href="ticket_details.php?id=<?= $t['id'] ?>" class="btn-sm"><i class="fa-solid fa-eye"></i> Detalhes</a>
                                        
                                        <?php if (($user['type'] === 'tech' || $user['type'] === 'admin') && $t['status'] !== 'Resolvido'): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action_assign" value="1">
                                                <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                                                
                                                <?php if ($user['type'] === 'admin'): ?>
                                                    <select name="tech_id" onchange="this.form.submit()" class="btn-sm-select">
                                                        <option value="">Atribuir a...</option>
                                                        <?php foreach ($technicians as $tech): ?>
                                                            <option value="<?= $tech['id'] ?>" <?= $t['tech_id'] == $tech['id'] ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($tech['name']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                <?php elseif (!$t['tech_id']): ?>
                                                    <button type="submit" class="btn-sm btn-assign"><i class="fa-solid fa-hand"></i> Assumir</button>
                                                <?php endif; ?>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>