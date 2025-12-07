<?php
// Arquivo: admin.php
require_once 'db_config.php';
session_start();

// ===============================================
// 1. CONFIGURAÇÃO DE SEGURANÇA DO ADMIN
// ===============================================
$ADMIN_USER = 'admin';
$ADMIN_PASS = 'senha123'; 

$ADMIN_LOGGED_IN = false;
$mensagem = '';
$mensagem_erro = '';

// ===============================================
// 2. LÓGICA DE AUTENTICAÇÃO
// ===============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $user_input = $_POST['username'];
    $pass_input = $_POST['password'];

    if ($user_input === $ADMIN_USER && $pass_input === $ADMIN_PASS) {
        $_SESSION['admin_auth'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $mensagem_erro = "Credenciais de administrador inválidas.";
    }
}

if (isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true) {
    $ADMIN_LOGGED_IN = true;
}

// Lógica de Logout
if (isset($_GET['logout'])) {
    unset($_SESSION['admin_auth']);
    header("Location: admin.php");
    exit;
}

// Se o usuário não estiver logado, exibe o formulário de login e encerra o script.
if (!$ADMIN_LOGGED_IN) {
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Acesso Admin</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
        <link rel="stylesheet" href="style.css">
        <style>
            body { 
                background-color: var(--background-dark); 
                display: flex; 
                justify-content: center; 
                align-items: center; 
                height: 100vh; 
            }
            .login-box {
                background-color: var(--card-bg);
                padding: 30px;
                border-radius: 8px;
                box-shadow: 0 4px 8px rgba(0, 0, 0, 0.5);
                max-width: 400px;
            }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h2 class="text-center">Acesso Restrito - Painel Administrativo</h2>
            <?php if ($mensagem_erro): ?>
                <div class="alert alert-danger" role="alert"><?php echo $mensagem_erro; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label for="username" class="form-label">Usuário Admin:</label>
                    <input type="text" name="username" id="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Senha Admin:</label>
                    <input type="password" name="password" id="password" class="form-control" required>
                </div>
                <button type="submit" name="admin_login" class="btn btn-secondary w-100">Entrar</button>
            </form>
            <p class="text-center mt-3"><a href="apostas.php">Voltar ao Site de Palpites</a></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ===============================================
// 3. LÓGICA DE GERENCIAMENTO (SÓ EXECUTA SE AUTENTICADO)
// ===============================================

// --- A.1 Adicionar Novo Evento ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_evento'])) {
    $nome = trim($_POST['nome']);
    $opcoes_str = trim($_POST['opcoes']); // Opções no formato: chave=Nome|chave=Nome
    $multiplicador = (float)str_replace(',', '.', $_POST['multiplicador']);

    if (empty($nome) || empty($opcoes_str) || $multiplicador < 1.0) {
        $mensagem_erro = "Preencha todos os campos corretamente.";
    } else {
        $opcoes_array = [];
        $partes = explode('|', $opcoes_str);
        
        foreach ($partes as $parte) {
            if (strpos($parte, '=') !== false) {
                list($chave, $valor) = explode('=', $parte, 2);
                $opcoes_array[trim($chave)] = trim($valor);
            }
        }

        if (empty($opcoes_array)) {
            $mensagem_erro = "Formato de opções inválido. Use: chave=Nome|chave2=Nome2";
        } else {
            $opcoes_json = json_encode($opcoes_array, JSON_UNESCAPED_UNICODE);
            try {
                $stmt = $pdo->prepare("INSERT INTO eventos (nome, opcoes_json, multiplicador) VALUES (?, ?, ?)");
                $stmt->execute([$nome, $opcoes_json, $multiplicador]);
                $mensagem = "Novo evento '$nome' adicionado com sucesso!";
            } catch (PDOException $e) {
                $mensagem_erro = "Erro ao adicionar evento: " . $e->getMessage();
            }
        }
    }
}

// --- A.2 Excluir Evento ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_evento'])) {
    $evento_id = (int)$_POST['evento_id'];

    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM apostas WHERE evento_id = ?");
    $stmt_check->execute([$evento_id]);
    
    if ($stmt_check->fetchColumn() > 0) {
        $mensagem_erro = "Não é possível excluir o evento ID $evento_id. Existem apostas associadas a ele.";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM eventos WHERE id = ?");
            $stmt->execute([$evento_id]);
            $mensagem = "Evento ID $evento_id excluído com sucesso!";
        } catch (PDOException $e) {
            $mensagem_erro = "Erro ao excluir evento: " . $e->getMessage();
        }
    }
}

// --- A.3 Excluir Usuário ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir_usuario'])) {
    $usuario_id = (int)$_POST['usuario_id'];
    
    $pdo->beginTransaction();
    try {
        $stmt_aposta = $pdo->prepare("DELETE FROM apostas WHERE usuario_id = ?");
        $stmt_aposta->execute([$usuario_id]);

        $stmt_user = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
        $stmt_user->execute([$usuario_id]);
        
        $pdo->commit();
        $mensagem = "Usuário ID $usuario_id e todos os seus dados foram excluídos com sucesso!";
    } catch (PDOException $e) {
        $pdo->rollBack();
        $mensagem_erro = "Erro ao excluir usuário: " . $e->getMessage();
    }
}

// --- A.4 Alterar Saldo do Usuário ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajustar_saldo'])) {
    $usuario_id = (int)$_POST['usuario_id_ajuste'];
    $novo_saldo = (float)str_replace(',', '.', $_POST['novo_saldo']);

    if ($novo_saldo < 0) {
        $mensagem_erro = "O saldo não pode ser um valor negativo.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
            $stmt->execute([$novo_saldo, $usuario_id]);

            $stmt_user = $pdo->prepare("SELECT username FROM usuarios WHERE id = ?");
            $stmt_user->execute([$usuario_id]);
            $usuario_nome = $stmt_user->fetchColumn();
            
            $mensagem = "Saldo do usuário **$usuario_nome** (ID $usuario_id) ajustado para R$ " . number_format($novo_saldo, 2, ',', '.') . " com sucesso!";
        } catch (PDOException $e) {
            $mensagem_erro = "Erro ao ajustar saldo: " . $e->getMessage();
        }
    }
}

// ------------------------------------------
// B. LÓGICA DE GESTÃO DE STATUS 
// ------------------------------------------

// --- B.1 Fechar Apostas ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['fechar_apostas'])) {
    $evento_id = (int)$_POST['evento_id'];
    
    $stmt = $pdo->prepare("UPDATE eventos SET status = 'FECHADO' WHERE id = ? AND status = 'ABERTO'");
    if ($stmt->execute([$evento_id]) && $stmt->rowCount() > 0) {
        $mensagem = "Apostas encerradas com sucesso para o evento ID $evento_id. Agora defina o resultado.";
    } else {
        $mensagem_erro = "Erro ao fechar apostas. Evento não encontrado ou já está fechado/resolvido.";
    }
}

// --- B.2 Resolver Evento e Pagar Ganhos ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolver_evento'])) {
    $evento_id = (int)$_POST['evento_id'];
    $resultado_correto = $_POST['resultado_correto'];

    $stmt_evento = $pdo->prepare("SELECT nome, multiplicador FROM eventos WHERE id = ? AND status = 'FECHADO'");
    $stmt_evento->execute([$evento_id]);
    $evento = $stmt_evento->fetch();

    if ($evento) {
        $multiplicador = $evento['multiplicador'];
        
        $pdo->beginTransaction();
        try {
            $stmt_ganhas = $pdo->prepare("UPDATE apostas SET status = 'GANHA' WHERE evento_id = ? AND selecao = ? AND status = 'PENDENTE'");
            $stmt_ganhas->execute([$evento_id, $resultado_correto]);

            $apostas_ganhas = $stmt_ganhas->rowCount();

            $stmt_pagar = $pdo->prepare("
                UPDATE usuarios u
                JOIN apostas a ON u.id = a.usuario_id
                SET u.saldo = u.saldo + (a.valor_apostado * ?)
                WHERE a.evento_id = ? AND a.status = 'GANHA'
            ");
            $stmt_pagar->execute([$multiplicador, $evento_id]);

            $stmt_perdidas = $pdo->prepare("UPDATE apostas SET status = 'PERDIDA' WHERE evento_id = ? AND status = 'PENDENTE'");
            $stmt_perdidas->execute([$evento_id]);

            $stmt_evento_resolvido = $pdo->prepare("UPDATE eventos SET status = 'RESOLVIDO', resultado_correto = ? WHERE id = ?");
            $stmt_evento_resolvido->execute([$resultado_correto, $evento_id]);

            $pdo->commit();
            $mensagem = "Evento **{$evento['nome']}** resolvido! Foram pagas $apostas_ganhas apostas ganhadoras (Multiplicador {$multiplicador}x).";

        } catch (PDOException $e) {
            $pdo->rollBack();
            $mensagem_erro = "ERRO FATAL ao resolver evento: " . $e->getMessage();
        }

    } else {
        $mensagem_erro = "Evento não encontrado ou não está no status 'FECHADO'.";
    }
}


// ------------------------------------------
// C. BUSCA DADOS PARA EXIBIÇÃO
// ------------------------------------------
$stmt_all_events = $pdo->query("SELECT id, nome, status, opcoes_json, resultado_correto, multiplicador FROM eventos ORDER BY id DESC");
$eventos = $stmt_all_events->fetchAll();

$stmt_users = $pdo->query("SELECT id, username, email, saldo FROM usuarios ORDER BY id ASC");
$usuarios = $stmt_users->fetchAll();

?>

<!DOCTYPE html>
<html>
<head>
    <title>ADMIN - Gerenciamento</title>
    <link rel="icon" type="image/x-icon" href="img/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1 class="mb-4">Painel Administrativo</h1>
        <div class="d-flex justify-content-between align-items-center mb-4 p-2 bg-secondary rounded">
            <p class="mb-0">
                **Bem-vindo(a), <?php echo $ADMIN_USER; ?>!** </p>
            <div>
                <a href="apostas.php" class="btn btn-sm btn-info me-2">Voltar ao Site</a>
                <a href="admin.php?logout=true" class="btn btn-sm btn-danger">Sair (Logout)</a>
            </div>
        </div>

        <?php if ($mensagem_erro): ?>
            <div class="alert alert-danger" role="alert"><?php echo $mensagem_erro; ?></div>
        <?php endif; ?>
        <?php if ($mensagem): ?>
            <div class="alert alert-success" role="alert"><?php echo $mensagem; ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header">
                <h2>➕ Adicionar Novo Evento</h2>
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3 text-light">
                        <label class="form-label">Nome do Evento:</label>
                        <input type="text" name="nome" class="form-control" required>
                    </div>
                    <div class="mb-3 text-light">
                        <label class="form-label">Opções (Chave=Nome | use "|" para separar):</label>
                        <input type="text" name="opcoes" class="form-control" required>
                        <div class="form-text  text-light">Ex: vitória=Vitória Casa|empate=Empate|derrota=Vitória Fora</div>
                    </div>
                    <div class="mb-3 text-light">
                        <label class="form-label">Multiplicador de Pagamento (ex: 2.00):</label>
                        <input type="number" name="multiplicador" step="0.01" min="1.00" value="2.00" class="form-control" required>
                    </div>
                    <button type="submit" name="adicionar_evento" class="btn btn-primary">Adicionar Evento</button>
                </form>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <h2>🏟️ Gerenciamento de Eventos</h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Evento</th>
                                <th>Status</th>
                                <th>Mult.</th>
                                <th>Opções</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($eventos as $evento): 
                            $opcoes = json_decode($evento['opcoes_json'], true);
                            $opcoes_formatadas = array_map(function($key, $val) {
                                return "$val ($key)";
                            }, array_keys($opcoes), $opcoes);
                        ?>
                        <tr>
                            <td><?php echo $evento['id']; ?></td>
                            <td><?php echo htmlspecialchars($evento['nome']); ?></td>
                            <td><span class="badge <?php 
                                if ($evento['status'] == 'ABERTO') echo 'bg-success'; 
                                else if ($evento['status'] == 'FECHADO') echo 'bg-warning text-dark'; 
                                else echo 'bg-info'; 
                            ?>"><?php echo $evento['status']; ?></span></td>
                            <td><?php echo number_format($evento['multiplicador'], 2); ?>x</td>
                            <td style="font-size: 0.9em;"><?php echo implode(' | ', $opcoes_formatadas); ?></td>
                            <td>
                                <?php if ($evento['status'] == 'ABERTO'): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="evento_id" value="<?php echo $evento['id']; ?>">
                                        <button type="submit" name="fechar_apostas" class="btn btn-warning btn-sm me-2" onclick="return confirm('Tem certeza que deseja FECHAR as apostas?');">Fechar</button>
                                    </form>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="evento_id" value="<?php echo $evento['id']; ?>">
                                        <button type="submit" name="excluir_evento" class="btn btn-danger btn-sm" onclick="return confirm('Tem certeza que deseja EXCLUIR este evento?');">X</button>
                                    </form>

                                <?php elseif ($evento['status'] == 'FECHADO'): ?>
                                    <form method="POST" class="d-flex align-items-center">
                                        <input type="hidden" name="evento_id" value="<?php echo $evento['id']; ?>">
                                        <select name="resultado_correto" class="form-select form-select-sm me-2" required style="width: auto;">
                                            <?php foreach ($opcoes as $key => $nome): ?>
                                                <option value="<?php echo $key; ?>"><?php echo htmlspecialchars($nome); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="resolver_evento" class="btn btn-primary btn-sm">Resolver</button>
                                    </form>
                                
                                <?php else: ?>
                                    <span class="text-info">RESOLVIDO (<?php echo $opcoes[$evento['resultado_correto']] ?? 'Erro'; ?>)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">
                <h2>👥 Gerenciamento de Usuários</h2>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Usuário</th>
                                <th>E-mail</th>
                                <th>Saldo Atual</th>
                                <th>Ação</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id']; ?></td>
                                <td><?php echo htmlspecialchars($usuario['username']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td style="font-weight: bold;">R$ <?php echo number_format($usuario['saldo'], 2, ',', '.'); ?></td>
                                <td>
                                    <form method="POST" class="d-inline-flex me-2">
                                        <input type="hidden" name="usuario_id_ajuste" value="<?php echo $usuario['id']; ?>">
                                        <input type="number" name="novo_saldo" step="0.01" min="0" value="<?php echo number_format($usuario['saldo'], 2, '.', ''); ?>" class="form-control form-control-sm me-2" required style="width: 100px;">
                                        <button type="submit" name="ajustar_saldo" class="btn btn-secondary btn-sm">Ajustar</button>
                                    </form>

                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                        <button type="submit" name="excluir_usuario" class="btn btn-danger btn-sm" onclick="return confirm('AVISO: Tem certeza que deseja EXCLUIR este usuário?');">Excluir</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>