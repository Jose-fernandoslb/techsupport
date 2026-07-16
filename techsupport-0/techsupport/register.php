<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $type = $_POST['type'] ?? 'user';

    if (!empty($fullname) && !empty($email) && !empty($username) && !empty($password)) {
        // Verifica se o e-mail ou username já existem
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email OR username = :username");
        $stmt->execute(['email' => $email, 'username' => $username]);

        if ($stmt->fetch()) {
            $error = 'E-mail ou nome de usuário já cadastrado!';
        } else {
            // Criptografa a senha antes de gravar
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (name, email, username, password, type) VALUES (:name, :email, :username, :password, :type)");
            $success = $stmt->execute([
                'name' => $fullname,
                'email' => $email,
                'username' => $username,
                'password' => $hashedPassword,
                'type' => $type
            ]);

            if ($success) {
                $_SESSION['user_logged'] = [
                    'id' => $pdo->lastInsertId(),
                    'name' => $fullname,
                    'email' => $email,
                    'username' => $username,
                    'type' => $type
                ];
                header('Location: dashboard.php');
                exit;
            }
        }
    } else {
        $error = 'Preencha todos os campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TechSupport - Criar Conta</title>
    <link rel="stylesheet" href="assets/style2.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-body">

    <div class="auth-container">
        <div class="brand-header">
            <i class="fa-solid fa-headset"></i>
            <h2>TechSupport</h2>
            <span>SISTEMA DE CHAMADOS</span>
        </div>

        <div class="avatar-icon">
            <i class="fa-solid fa-user-plus"></i>
        </div>

        <h3 class="form-title">Criar Conta</h3>
        <p class="form-subtitle">Preencha os dados abaixo para criar sua conta</p>

        <?php if ($error): ?>
            <div style="color: var(--danger); text-align:center; margin-bottom: 15px; font-size:13px;"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <i class="fa-regular fa-user"></i>
                <input type="text" name="fullname" placeholder="Nome Completo" required>
            </div>

            <div class="input-group">
                <i class="fa-regular fa-envelope"></i>
                <input type="email" name="email" placeholder="E-mail" required>
            </div>

            <div class="input-group">
                <i class="fa-regular fa-id-badge"></i>
                <input type="text" name="username" placeholder="Nome de Usuário" required>
            </div>

            <div class="account-type-selector">
                <label class="type-btn active">
                    <input type="radio" name="type" value="user" checked style="display:none;">
                    <i class="fa-solid fa-user"></i> Usuário
                </label>
                <label class="type-btn">
                    <input type="radio" name="type" value="tech" style="display:none;">
                    <i class="fa-solid fa-user-gear"></i> Técnico
                </label>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="password" placeholder="Senha" required>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-user-plus"></i> Criar Conta
            </button>
        </form>

        <div class="auth-footer">
            Já possui uma conta? <a href="index.php">Faça login</a>
        </div>
    </div>
    <script>
        document.querySelectorAll('.type-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Remove a classe active de todos os botões
                document.querySelectorAll('.type-btn').forEach(b => b.classList.remove('active'));
            
                // Adiciona a classe active no botão clicado
                this.classList.add('active');
            
                // Marca o radio input interno como checado
                const radio = this.querySelector('input[type="radio"]');
                if (radio) {
                    radio.checked = true;
                }
            });
        });
    </script>
</body>
</html>