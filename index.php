<?php
session_start();

if (isset($_SESSION['user_id'])) {
    // Se estiver logado, vai para a página de apostas
    header("Location: apostas.php");
    exit;
} else {
    // Se não estiver logado, vai para a página de login
    header("Location: login.php");
    exit;
}
?>