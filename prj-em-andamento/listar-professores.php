<?php session_start();

if (!isset($_SESSION["adm"])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listar Professores</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-professor.php">Cadastrar professor</a>
        <a href="listar-professores.php">Listar professores</a>
        <a href="logout.php">Sair</a>
    </nav>

    <h1>Professores cadastrados</h1>

    <?php

        require "config/conexao.php";
        require "classes/BancoDeDados.php";
        require "classes/Professor.php";

        $objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, DB_TABELA_PROF);
        $conexao  = $objBanco->criarConexao();
        $objBanco->criarBanco($conexao);
        $objBanco->abrirBanco($conexao);
        $objBanco->definirCharset($conexao);

        $objProf = new Professor();

        // Verifica se o botão excluir foi clicado
        if (isset($_GET["excluir"])) {
            $_POST["id"] = $_GET["excluir"];
            $objProf->excluir($conexao, $objBanco->nomeDaTabela);
        }

        // Lista todos os professores
        $objProf->listar($conexao, $objBanco->nomeDaTabela);

        $objBanco->desconectar($conexao);

    ?>

    <a href="painel.php" class="btn-voltar">Voltar</a>

</body>
</html>