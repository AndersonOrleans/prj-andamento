<?php session_start();

if (isset($_SESSION["adm"]) || isset($_SESSION["professor"])) {
    header("Location: painel.php");
    exit;
}

require "config/conexao.php";
require "classes/BancoDeDados.php";
require "classes/Adm.php";
require "classes/Professor.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, DB_TABELA_PROF);
$conexao  = $objBanco->criarConexao();
$objBanco->criarBanco($conexao);
$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);
$objBanco->criarTabelaAdm($conexao);
$objBanco->criarTabelaProfessores($conexao);
$objBanco->criarTabelaAlunos($conexao);
$objBanco->criarTabelaPagamentos($conexao);

$erro = null;

if (isset($_POST["entrar"])) {

    if (empty($_POST["usuario"]) || empty($_POST["senha"])) {
        $erro = "Preencha todos os campos!";

    } else {

        $usuario = trim($_POST["usuario"]);
        $senha   = trim($_POST["senha"]);

        // PASSO 1: verifica se é ADM
        $objAdm = new Adm();
        if ($objAdm->login($conexao, $usuario, $senha)) {
            $_SESSION["adm"] = $usuario;
            header("Location: painel.php");
            exit;
        }

        // PASSO 2: verifica se é Professor (usa email como usuário)
        $objProf = new Professor();
        $prof    = $objProf->login($conexao, $usuario, $senha);

        if ($prof) {
            $_SESSION["professor"]           = $prof["email"];
            $_SESSION["professor_id"]        = $prof["id"];
            $_SESSION["professor_nome"]      = $prof["nome"];
            $_SESSION["professor_matricula"] = $prof["matricula"];
            header("Location: painel-professor.php");
            exit;
        }

        // PASSO 3: nenhum dos dois — credenciais erradas
        $erro = "Usuário ou senha incorretos!";
    }
}

$objBanco->desconectar($conexao);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <div class="container-login">
        <h1>Bem-vindo</h1>

        <?php if ($erro): ?>
            <p class="erro"><?php echo $erro; ?></p>
        <?php endif; ?>

        <form action="login.php" method="post">
            <fieldset>
                <legend>Acesso ao sistema</legend>

                <label>Usuário ou e-mail:</label><br>
                <input type="text" name="usuario" autofocus><br><br>

                <label>Senha:</label><br>
                <input type="password" name="senha"><br><br>

                <button name="entrar">Entrar</button>
            </fieldset>
        </form>

        <div style="margin-top: 1rem; text-align: center; font-size: 13px;">
            <a href="recuperar-senha-professor.php" style="color: #aaa; text-decoration: none;">
                Esqueci minha senha (Professor)
            </a>
            <span style="color: #555; margin: 0 8px;">|</span>
            <a href="recuperar-senha-adm.php" style="color: #aaa; text-decoration: none;">
                Esqueci minha senha (ADM)
            </a>
        </div>
    </div>

</body>
</html>