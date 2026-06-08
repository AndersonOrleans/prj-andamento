<?php session_start();

if (!isset($_SESSION["professor"])) {
    header("Location: login-professor.php");
    exit;
}

require "config/conexao.php";
require "classes/BancoDeDados.php";
require "classes/Aluno.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, "alunos");
$conexao  = $objBanco->criarConexao();
$objBanco->criarBanco($conexao);
$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);

$objAluno = new Aluno();
$erro     = null;

if (isset($_POST["cadastrar"])) {

    if (!$objAluno->validar()) {
        $erro = "Preencha todos os campos!";
    } else {
        $objAluno->receberDadosForm($conexao);
        $objAluno->cadastrar($conexao, $objBanco->nomeDaTabela, $_SESSION["professor_id"]);
        header("Location: meus-alunos.php");
        exit;
    }
}

$objBanco->desconectar($conexao);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Aluno</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-aluno.php">Cadastrar aluno</a>
        <a href="meus-alunos.php">Meus alunos</a>
        <a href="pagamentos.php">Pagamentos</a>
        <a href="logout-professor.php">Sair</a>
    </nav>

    <h1>Cadastrar aluno</h1>

    <?php if ($erro): ?>
        <p class="erro"><?php echo $erro; ?></p>
    <?php endif; ?>

    <form action="cadastrar-aluno.php" method="post">
        <fieldset>
            <legend>Dados do aluno</legend>

            <label>Nome:</label><br>
            <input type="text" name="nome" autofocus><br><br>

            <label>E-mail:</label><br>
            <input type="email" name="email"><br><br>

            <label>Telefone:</label><br>
            <input type="text" name="telefone"><br><br>

            <label>Data de nascimento:</label><br>
            <input type="date" name="data-nascimento"><br><br>

            <label>Nível:</label><br>
            <select name="nivel">
                <option value="">Selecione...</option>
                <option value="Iniciante">Iniciante</option>
                <option value="Intermediário">Intermediário</option>
                <option value="Avançado">Avançado</option>
                <option value="Profissional">Profissional</option>
            </select><br><br>

            <label>Quantidade de aulas disponíveis:</label><br>
            <input type="number" name="aulas-disponiveis" min="0"><br><br>

            <label>Quantidade de aulas ministradas:</label><br>
            <input type="number" name="aulas-ministradas" min="0" value="0"><br><br>

            <label>Mensalidade (R$):</label><br>
            <input type="number" name="mensalidade" min="0" step="0.01"><br><br>

            <button name="cadastrar">Cadastrar</button>
            <a href="painel-professor.php" class="btn-voltar">Voltar</a>

        </fieldset>
    </form>

</body>
</html>