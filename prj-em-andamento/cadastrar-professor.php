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
    <title>Cadastrar Professor</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-professor.php">Cadastrar professor</a>
        <a href="listar-professores.php">Listar professores</a>
        <a href="logout.php">Sair</a>
    </nav>

    <h1>Cadastrar professor</h1>

    <form action="cadastrar-professor.php" method="post">
        <fieldset>
            <legend>Dados do professor</legend>

            <label>Nome:</label><br>
            <input type="text" name="nome" autofocus><br><br>

            <label>E-mail:</label><br>
            <input type="email" name="email"><br><br>

            <label>Senha:</label><br>
            <input type="password" name="senha"><br><br>

            <label>Telefone:</label><br>
            <input type="text" name="telefone"><br><br>

            <label>Especialização:</label><br>
            <input type="text" name="especializacao"><br><br>

            <label>Carga horária (horas/semana):</label><br>
            <input type="number" name="carga-horaria" min="1"><br><br>

            <button name="cadastrar">Salvar</button>
            <a href="painel.php" class="btn-voltar">Voltar</a>

        </fieldset>
    </form>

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

        if (isset($_POST["cadastrar"])) {

            if (!$objProf->validar()) {
                echo "<p class='erro'>Preencha todos os campos!</p>";

            } else {
                $objProf->receberDadosForm($conexao);
                $objProf->cadastrar($conexao, $objBanco->nomeDaTabela);
                echo "<p class='sucesso'>Professor cadastrado com sucesso!</p>";
            }
        }

        $objBanco->desconectar($conexao);

    ?>

</body>
</html>