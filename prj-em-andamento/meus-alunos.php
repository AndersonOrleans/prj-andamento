<?php session_start();

if (!isset($_SESSION["professor"])) {
    header("Location: login-professor.php");
    exit;
}

require_once "config/conexao.php";
require_once "classes/BancoDeDados.php";
require_once "classes/Aluno.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, "alunos");
$conexao  = $objBanco->criarConexao();
$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);

$objAluno = new Aluno();

// Verifica se o botão excluir foi clicado
if (isset($_GET["excluir"])) {
    $_POST["id"] = $_GET["excluir"];
    $objAluno->excluir($conexao, $objBanco->nomeDaTabela);
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Alunos</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-aluno.php">Cadastrar aluno</a>
        <a href="meus-alunos.php">Meus alunos</a>
        <a href="pagamentos.php">Pagamentos</a>
        <a href="logout-professor.php">Sair</a>
    </nav>

    <h1>Meus alunos</h1>

    <?php
        $objAluno->listar($conexao, $objBanco->nomeDaTabela, $_SESSION["professor_id"]);
        $objBanco->desconectar($conexao);
    ?>

    <a href="painel-professor.php" class="btn-voltar">Voltar</a>

</body>
</html>