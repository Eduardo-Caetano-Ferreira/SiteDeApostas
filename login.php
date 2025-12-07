<?php
// Arquivo: login.php
require_once 'db_config.php';
session_start();

$erro_login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_ou_email = $_POST['user_input'];
    $senha_digitada = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT id, username, senha_hashed FROM usuarios WHERE username = ? OR email = ?");
    $stmt->execute([$username_ou_email, $username_ou_email]);
    $usuario = $stmt->fetch();

    if ($usuario && password_verify($senha_digitada, $usuario['senha_hashed'])) {
        $_SESSION['user_id'] = $usuario['id'];
        $_SESSION['username'] = $usuario['username']; 
        
        header("Location: apostas.php");
        exit;
    } else {
        $erro_login = "Usuário, e-mail ou senha incorretos.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login | Palpites</title>
    <link rel="icon" type="image/x-icon" href="img/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css">
    <style>
        /* Estilos específicos para o vídeo de fundo */
        #video-background {
            position: fixed;
            right: 0;
            bottom: 0;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            z-index: -100;
            background-size: cover;
            opacity: 0.7;
        }
        
        body {
            /* Remove a cor de fundo do CSS principal para usar a cor de fallback + vídeo */
            background-color: #333; 
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .login-container {
            background-color: rgba(0, 0, 0, 0.85); 
            padding: 30px 40px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
            max-width: 400px;
            width: 90%;
            z-index: 1;
        }
        
        /* Ajuste de cor de link para combinar com o botão */
        .login-container a {
            color: var(--primary-color);
            text-decoration: none;
        }
    </style>
</head>
<body>
    
    <video autoplay loop muted id="video-background">
        <source src="img/video_login.mp4" type="video/mp4">
        Seu navegador não suporta a tag de vídeo.
    </video>

    <div class="login-container">
        <h2 class="text-center mb-4">Acesso ao Site de Palpites</h2>
        <?php if ($erro_login): ?>
            <div class="alert alert-danger" role="alert"><?php echo $erro_login; ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label for="user_input" class="form-label">Usuário ou E-mail:</label>
                <input type="text" name="user_input" id="user_input" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="senha" class="form-label">Senha:</label>
                <input type="password" name="senha" id="senha" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Entrar</button>
        </form>
        <p class="text-center mt-3">Não tem conta? <a href="registro.php">Crie uma agora</a></p>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>