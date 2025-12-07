<?php
// Configurações do Banco de Dados
$host = 'localhost'; 
$db   = 'apostas_db'; // O nome do banco que você criou
$user = 'root';      // Usuário padrão do XAMPP
$pass = '';          // Senha padrão do XAMPP

$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Mostra erros
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Retorna resultados como array associativo
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Proteção contra injeção SQL
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     // Em caso de erro, mostre a mensagem de erro da conexão
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
?>