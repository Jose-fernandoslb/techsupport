<?php
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($login) && !empty($password)) {
        // Busca usuário por e-mail ou username
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :login1 OR username = :login2");
        $stmt->execute([
                'login1' => $login,
                'login2' => $login
            ]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_logged'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'username' => $user['username'],
                'type' => $user['type']
            ];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Credenciais inválidas! Tente novamente.';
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
    <title>TechSupport - Login</title>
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
            <i class="fa-solid fa-user-lock"></i>
        </div>

        <h3 class="form-title">Bem-vindo de volta!</h3>
        <p class="form-subtitle">Faça login para acessar o sistema</p>

        <?php if ($error): ?>
            <div style="color: var(--danger); text-align:center; margin-bottom: 15px; font-size:13px;"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="input-group">
                <i class="fa-regular fa-user"></i>
                <input type="text" name="login" placeholder="E-mail ou Usuário" required>
            </div>

            <div class="input-group">
                <i class="fa-solid fa-lock"></i>
                <input type="password" name="password" placeholder="Senha" required>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fa-solid fa-right-to-bracket"></i> Entrar
            </button>
        </form>

        <div class="auth-footer">
            Não possui uma conta? <a href="register.php">Criar nova conta</a>
        </div>
    </div>

</body>
</html>