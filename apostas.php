<?php
// Arquivo: apostas.php
require_once 'db_config.php';
session_start();

// ------------------------------------------
// 1. VERIFICAÇÃO DE SESSÃO
// ------------------------------------------
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id = $_SESSION['user_id'];
$mensagem = '';
$mensagem_erro = '';

// ------------------------------------------
// 2. BUSCA EVENTOS ABERTOS NO BANCO DE DADOS
// ------------------------------------------
$stmt_eventos = $pdo->prepare("SELECT id, nome, opcoes_json, multiplicador FROM eventos WHERE status = 'ABERTO' ORDER BY id ASC");
$stmt_eventos->execute();
$eventos_abertos = $stmt_eventos->fetchAll();

$eventos_disponiveis = [];
foreach ($eventos_abertos as $evento) {
    $evento['opcoes'] = json_decode($evento['opcoes_json'], true);
    $eventos_disponiveis[$evento['id']] = $evento;
}


// ------------------------------------------
// 3. PROCESSAMENTO DO PALPITE (POST)
// ------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apostar'])) {
    
    if (!isset($_POST['selecao'])) {
        $mensagem_erro = "Por favor, selecione uma opção de palpite.";
        goto end_of_post; 
    }
    
    $evento_id = (int)$_POST['evento_id'];
    $selecao_key = $_POST['selecao']; 
    $valor_apostado = (float)str_replace(',', '.', $_POST['valor_apostado']);

    if (!isset($eventos_disponiveis[$evento_id])) {
        $mensagem_erro = "Evento não encontrado ou fechado para apostas.";
    } elseif ($valor_apostado <= 0) {
        $mensagem_erro = "O valor do palpite deve ser maior que zero.";
    } elseif (!isset($eventos_disponiveis[$evento_id]['opcoes'][$selecao_key])) {
         $mensagem_erro = "Seleção inválida para o evento.";
    } else {
        // VERIFICAÇÃO DE DUPLICIDADE
        $stmt_check_duplicidade = $pdo->prepare("SELECT COUNT(*) FROM apostas WHERE usuario_id = ? AND evento_id = ? AND status = 'PENDENTE'");
        $stmt_check_duplicidade->execute([$user_id, $evento_id]);

        if ($stmt_check_duplicidade->fetchColumn() > 0) {
            $mensagem_erro = "Você já registrou um palpite para este evento. Só é permitido um palpite por evento!";
            goto end_of_post;
        }
        
        $evento = $eventos_disponiveis[$evento_id];
        $selecao_nome = $evento['opcoes'][$selecao_key];

        $pdo->beginTransaction();
        try {
            // Busca o saldo ATUAL do usuário
            $stmt = $pdo->prepare("SELECT saldo FROM usuarios WHERE id = ? FOR UPDATE"); 
            $stmt->execute([$user_id]);
            $usuario_db = $stmt->fetch();
            $saldo_atual = $usuario_db['saldo'];
            
            if ($saldo_atual >= $valor_apostado) {
                // 1º Passo: Deduz o valor
                $novo_saldo = $saldo_atual - $valor_apostado;
                $stmt_deduz = $pdo->prepare("UPDATE usuarios SET saldo = ? WHERE id = ?");
                $stmt_deduz->execute([$novo_saldo, $user_id]);
                
                // 2º Passo: Insere o registo do palpite
                $stmt_aposta = $pdo->prepare("INSERT INTO apostas (usuario_id, evento_id, selecao, valor_apostado) VALUES (?, ?, ?, ?)");
                $stmt_aposta->execute([$user_id, $evento_id, $selecao_key, $valor_apostado]);
                
                $pdo->commit(); 
                $mensagem = "Palpite de R$ " . number_format($valor_apostado, 2, ',', '.') . " em **" . $selecao_nome . "** foi registado com sucesso!";

            } else {
                $pdo->rollBack(); 
                $mensagem_erro = "Saldo insuficiente. Seu saldo é de R$ " . number_format($saldo_atual, 2, ',', '.') . ".";
            }

        } catch (PDOException $e) {
            $pdo->rollBack();
            $mensagem_erro = "Ocorreu um erro ao processar o palpite. Tente novamente.";
        }
    }
    // Label para o goto
    end_of_post:
}


// ------------------------------------------
// 4. CARREGAR DADOS ATUALIZADOS DO USUÁRIO E PALPITES
// ------------------------------------------
$stmt_user = $pdo->prepare("SELECT username, saldo FROM usuarios WHERE id = ?");
$stmt_user->execute([$user_id]);
$usuario = $stmt_user->fetch();

$stmt_apostas = $pdo->prepare("
    SELECT a.valor_apostado, a.data_aposta, a.status, e.nome AS evento_nome, a.selecao, e.opcoes_json 
    FROM apostas a 
    JOIN eventos e ON a.evento_id = e.id 
    WHERE a.usuario_id = ? 
    ORDER BY a.data_aposta DESC
");
$stmt_apostas->execute([$user_id]);
$apostas_pendentes_db = $stmt_apostas->fetchAll();

// Formatando a seleção e o status para exibição
$apostas_historico = [];
foreach ($apostas_pendentes_db as $aposta) {
    $opcoes = json_decode($aposta['opcoes_json'], true);
    $aposta['selecao_nome'] = $opcoes[$aposta['selecao']] ?? $aposta['selecao'];
    $apostas_historico[] = $aposta;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Site de Palpites</title>
    <link rel="icon" type="image/x-icon" href="img/favicon.ico">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Bem-vindo(a), <?php echo htmlspecialchars($usuario['username']); ?>!</h1>
            <div class="d-flex gap-2">
                <a href="admin.php" class="btn btn-secondary">Admin</a>
                <a href="logout.php" class="btn btn-danger">Sair</a>
            </div>
        </div>
        
        <div class="card mb-4">
            <div class="card-body text-center">
                <h3>💰 Saldo Atual</h3>
                <p style="font-size: 2em; color: var(--primary-color);">
                    **R$ <?php echo number_format($usuario['saldo'], 2, ',', '.'); ?>**
                </p>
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
                <h2>Faça o Seu Palpite</h2>
            </div>
            <div class="card-body">
                <?php if (empty($eventos_disponiveis)): ?>
                    <p class="text-light">Não há eventos abertos para palpites no momento. Volte mais tarde!</p>
                <?php else: ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="evento_id" class="form-label text-light">Selecione o Evento:</label>
                            <select name="evento_id" id="evento_id" class="form-select" required onchange="updateOptions(this.value)">
                                <option value="">-- Escolha --</option>
                                <?php foreach ($eventos_disponiveis as $id => $evento): ?>
                                    <option value="<?php echo $id; ?>">
                                        <?php echo htmlspecialchars($evento['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div id="options-container" class="mb-3">
                            <p class="text-light">Selecione um evento para ver as opções.</p>
                        </div>
                        
                        <div class="mb-3">
                            <label for="valor_apostado" class="form-label text-light">Valor do Palpite (R$):</label>
                            <input type="number" name="valor_apostado" id="valor_apostado" step="0.01" min="1" class="form-control" required>
                        </div>

                        <button type="submit" name="apostar" class="btn btn-primary w-100">Registrar Palpite</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2>Histórico de Palpites (<?php echo count($apostas_historico); ?>)</h2>
            </div>
            <div class="card-body">
                <?php if (empty($apostas_historico)): ?>
                    <p class="text-light">Você não tem palpites registados.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Evento</th>
                                    <th>Palpite</th>
                                    <th>Apostado</th>
                                    <th>Data</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($apostas_historico as $aposta): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($aposta['evento_nome']); ?></td>
                                    <td><?php echo htmlspecialchars($aposta['selecao_nome']); ?></td>
                                    <td>R$ <?php echo number_format($aposta['valor_apostado'], 2, ',', '.'); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($aposta['data_aposta'])); ?></td>
                                    <td style="font-weight: bold; color: <?php 
                                        if ($aposta['status'] == 'GANHA') echo 'var(--primary-color)'; 
                                        else if ($aposta['status'] == 'PERDIDA') echo '#dc3545'; 
                                        else echo '#ffc107'; 
                                    ?>;"><?php echo htmlspecialchars($aposta['status']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    </div> <script>
        const eventos = <?php echo json_encode($eventos_disponiveis); ?>;

        function updateOptions(eventoId) {
            const container = document.getElementById('options-container');
            container.innerHTML = '';
            
            if (!eventoId) return;

            const evento = eventos[eventoId];
            let html = '<div class="mb-2 text-light">Opções (Multiplicador: '+evento.multiplicador+'x):</div>';

            for (const key in evento.opcoes) {
                const label_text = evento.opcoes[key];
                
                html += `
                    <div class="form-check form-check-inline text-light">
                        <input class="form-check-input" type="radio" name="selecao" id="selecao_${key}" value="${key}" required>
                        <label class="form-check-label" for="selecao_${key}">
                            **${label_text}**
                        </label>
                    </div>
                `;
            }
            container.innerHTML = html;
        }
        
        const initialEventId = document.getElementById('evento_id').value;
        if (initialEventId) {
             updateOptions(initialEventId);
        }
    </script>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>