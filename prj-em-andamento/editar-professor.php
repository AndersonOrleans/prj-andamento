<?php session_start();

if (!isset($_SESSION["adm"])) {
    header("Location: login.php");
    exit;
}

require "config/conexao.php";
require "classes/BancoDeDados.php";
require "classes/Professor.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, DB_TABELA_PROF);
$conexao  = $objBanco->criarConexao();
$objBanco->criarBanco($conexao);
$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);

$objProf = new Professor();
$prof    = null;

// Veio pelo link (GET) — busca os dados atuais do professor
if (isset($_GET["id"])) {
    $id        = $conexao->escape_string($_GET["id"]);
    $sql       = "SELECT * FROM professores WHERE id = '$id'";
    $resultado = $conexao->query($sql);

    if ($resultado->num_rows > 0) {
        $prof = $resultado->fetch_assoc();
    } else {
        echo "<p class='erro'>Professor não encontrado.</p>";
    }
}

// Veio pelo formulário (POST) — salva as alterações
if (isset($_POST["salvar"])) {

    if (!$objProf->validar()) {

        // Recarrega os dados para manter o formulário preenchido
        $id        = $conexao->escape_string($_POST["id"]);
        $sql       = "SELECT * FROM professores WHERE id = '$id'";
        $resultado = $conexao->query($sql);
        $prof      = $resultado->fetch_assoc();

        $erro = "Preencha todos os campos!";

    } else {
        $objProf->receberDadosForm($conexao);
        $objProf->editar($conexao, $objBanco->nomeDaTabela);
        header("Location: listar-professores.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Professor</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-professor.php">Cadastrar professor</a>
        <a href="listar-professores.php">Listar professores</a>
        <a href="logout.php">Sair</a>
    </nav>

    <h1>Editar professor</h1>

    <?php if (isset($erro)): ?>
        <p class="erro"><?php echo $erro; ?></p>
    <?php endif; ?>

    <?php if ($prof): ?>

    <form action="editar-professor.php" method="post">

        <input type="hidden" name="id" value="<?php echo $prof['id']; ?>">

        <fieldset>
            <legend>Dados do professor</legend>

            <label>Nome:</label><br>
            <input type="text" name="nome" value="<?php echo $prof['nome']; ?>" autofocus><br><br>

            <label>E-mail:</label><br>
            <input type="email" name="email" value="<?php echo $prof['email']; ?>"><br><br>

            <label>Senha:</label><br>
            <input type="password" name="senha" placeholder="Digite a nova senha"><br><br>

            <label>Telefone:</label><br>
            <input type="text" name="telefone" value="<?php echo $prof['telefone']; ?>"><br><br>

            <label>Especialização:</label><br>
            <input type="text" name="especializacao" value="<?php echo $prof['especializacao']; ?>"><br><br>

            <label>Carga horária (horas/semana):</label><br>
            <input type="number" name="carga-horaria" value="<?php echo $prof['carga_horaria']; ?>" min="1"><br><br>

            <button name="salvar">Salvar</button>
            <a href="listar-professores.php" class="btn-voltar">Voltar</a>

        </fieldset>
    </form>

    <?php endif; ?>

    <?php $objBanco->desconectar($conexao); ?>

</body>
</html>