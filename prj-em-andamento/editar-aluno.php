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
$aluno    = null;

// Veio pelo link (GET) — busca os dados atuais do aluno
if (isset($_GET["id"])) {
    $id        = $conexao->escape_string($_GET["id"]);
    $sql       = "SELECT * FROM alunos WHERE id = '$id' AND id_professor = {$_SESSION['professor_id']}";
    $resultado = $conexao->query($sql);

    if ($resultado->num_rows > 0) {
        $aluno = $resultado->fetch_assoc();
    } else {
        echo "<p class='erro'>Aluno não encontrado.</p>";
    }
}

// Veio pelo formulário (POST) — salva as alterações
if (isset($_POST["salvar"])) {

    if (!$objAluno->validar()) {

        // Recarrega os dados para manter o formulário preenchido
        $id        = $conexao->escape_string($_POST["id"]);
        $sql       = "SELECT * FROM alunos WHERE id = '$id'";
        $resultado = $conexao->query($sql);
        $aluno     = $resultado->fetch_assoc();
        $erro      = "Preencha todos os campos!";

    } else {
        $objAluno->receberDadosForm($conexao);
        $objAluno->editar($conexao, $objBanco->nomeDaTabela);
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
    <title>Editar Aluno</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-aluno.php">Cadastrar aluno</a>
        <a href="meus-alunos.php">Meus alunos</a>
        <a href="pagamentos.php">Pagamentos</a>
        <a href="logout-professor.php">Sair</a>
    </nav>

    <h1>Editar aluno</h1>

    <?php if (isset($erro)): ?>
        <p class="erro"><?php echo $erro; ?></p>
    <?php endif; ?>

    <?php if ($aluno): ?>

    <form action="editar-aluno.php" method="post">

        <input type="hidden" name="id" value="<?php echo $aluno['id']; ?>">

        <fieldset>
            <legend>Dados do aluno</legend>

            <label>Nome:</label><br>
            <input type="text" name="nome" value="<?php echo $aluno['nome']; ?>" autofocus><br><br>

            <label>E-mail:</label><br>
            <input type="email" name="email" value="<?php echo $aluno['email']; ?>"><br><br>

            <label>Telefone:</label><br>
            <input type="text" name="telefone" value="<?php echo $aluno['telefone']; ?>"><br><br>

            <label>Data de nascimento:</label><br>
            <input type="date" name="data-nascimento" value="<?php echo $aluno['data_nascimento']; ?>"><br><br>

            <label>Nível:</label><br>
            <select name="nivel">
                <option value="Iniciante"      <?php if($aluno['nivel'] == 'Iniciante')      echo 'selected'; ?>>Iniciante</option>
                <option value="Intermediário"  <?php if($aluno['nivel'] == 'Intermediário')  echo 'selected'; ?>>Intermediário</option>
                <option value="Avançado"       <?php if($aluno['nivel'] == 'Avançado')       echo 'selected'; ?>>Avançado</option>
                <option value="Profissional"   <?php if($aluno['nivel'] == 'Profissional')   echo 'selected'; ?>>Profissional</option>
            </select><br><br>

            <label>Quantidade de aulas disponíveis:</label><br>
            <input type="number" name="aulas-disponiveis" value="<?php echo $aluno['quantidade_aulas_disponiveis']; ?>" min="0"><br><br>

            <label>Quantidade de aulas ministradas:</label><br>
            <input type="number" name="aulas-ministradas" value="<?php echo $aluno['quantidade_aulas_ministradas']; ?>" min="0"><br><br>

            <label>Mensalidade (R$):</label><br>
            <input type="number" name="mensalidade" value="<?php echo $aluno['mensalidade']; ?>" min="0" step="0.01"><br><br>

            <button name="salvar">Salvar</button>
            <a href="meus-alunos.php" class="btn-voltar">Voltar</a>

        </fieldset>
    </form>

    <?php endif; ?>

</body>
</html>