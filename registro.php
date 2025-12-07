<?php
// Arquivo: registro.php
require_once 'db_config.php';
session_start();

$mensagem = '';
$mensagem_erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    if (empty($username) || empty($email) || empty($senha)) {
        $mensagem_erro = "Todos os campos são obrigatórios.";
    } else {
        $senha_hashed = password_hash($senha, PASSWORD_DEFAULT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO usuarios (username, email, senha_hashed, saldo) VALUES (?, ?, ?, 100.00)"); 
            $stmt->execute([$username, $email, $senha_hashed]);
            $mensagem = "Cadastro realizado com sucesso! Você pode fazer login.";
        } catch (PDOException $e) {
            if ($e->getCode() == '23000') {
                 $mensagem_erro = "Erro: O nome de usuário ou e-mail já existe.";
            } else {
                 $mensagem_erro = "Erro ao registrar: " . $e->getMessage();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Registro de Conta</title>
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
            color: var(--secondary-color);
            text-decoration: none;
        }
        
        /* Ajuste a cor do botão para registro */
        .btn-register {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            color: white;
        }
        .btn-register:hover {
            background-color: #0056b3;
            border-color: #0056b3;
            color: white;
        }
    </style>
</head>
<body>
    
    <video autoplay loop muted id="video-background">
        <source src="img/video_login.mp4" type="video/mp4">
        Seu navegador não suporta a tag de vídeo.
    </video>

    <div class="login-container">
        <h2 class="text-center mb-4">Criar Nova Conta</h2>
        <?php if ($mensagem_erro): ?>
            <div class="alert alert-danger" role="alert"><?php echo $mensagem_erro; ?></div>
        <?php endif; ?>
        <?php if ($mensagem): ?>
            <div class="alert alert-success" role="alert"><?php echo $mensagem; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <label for="username" class="form-label">Usuário:</label>
                <input type="text" name="username" id="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">E-mail:</label>
                <input type="email" name="email" id="email" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="senha" class="form-label">Senha:</label>
                <input type="password" name="senha" id="senha" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-register w-100">Registrar</button>
        </form>
        <p class="text-center mt-3">Já tem uma conta? <a href="login.php">Fazer Login</a></p>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>