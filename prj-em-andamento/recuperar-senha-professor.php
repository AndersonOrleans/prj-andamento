<?php session_start();

require_once "config/conexao.php";
require_once "classes/BancoDeDados.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, "professores");
$conexao  = $objBanco->criarConexao();
$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);

$erro    = null;
$sucesso = null;
$etapa   = "verificar";

// ETAPA 1 — Verifica e-mail e matrícula
if (isset($_POST["verificar"])) {
    $email     = trim($conexao->escape_string($_POST["email"]));
    $matricula = trim($conexao->escape_string($_POST["matricula"]));

    if (empty($email) || empty($matricula)) {
        $erro = "Preencha todos os campos!";
    } else {
        $sql = "SELECT id FROM professores WHERE email = '$email' AND matricula = '$matricula'";
        $res = $conexao->query($sql);

        if ($res->num_rows == 0) {
            $erro = "E-mail ou matrícula incorretos!";
        } else {
            $prof = $res->fetch_assoc();
            $_SESSION["recuperar_prof_id"] = $prof["id"];
            $etapa = "redefinir";
        }
    }
}

// ETAPA 2 — Redefine a senha
if (isset($_POST["redefinir"])) {
    if (!isset($_SESSION["recuperar_prof_id"])) {
        $erro  = "Sessão expirada. Tente novamente.";
        $etapa = "verificar";
    } else {
        $novaSenha = $_POST["nova-senha"];
        $confirma  = $_POST["confirma-senha"];

        if (empty($novaSenha) || empty($confirma)) {
            $erro  = "Preencha todos os campos!";
            $etapa = "redefinir";
        } elseif (strlen($novaSenha) < 6) {
            $erro  = "A senha deve ter no mínimo 6 caracteres!";
            $etapa = "redefinir";
        } elseif ($novaSenha !== $confirma) {
            $erro  = "As senhas não coincidem!";
            $etapa = "redefinir";
        } else {
            $id   = $_SESSION["recuperar_prof_id"];
            $hash = password_hash($novaSenha, PASSWORD_DEFAULT);

            $conexao->query("UPDATE professores SET senha = '$hash' WHERE id = $id");

            unset($_SESSION["recuperar_prof_id"]);
            $sucesso = "Senha redefinida com sucesso!";
            $etapa   = "concluido";
        }
    }
}

if (isset($_POST["verificar"]) && !$erro) {
    $etapa = "redefinir";
}

$objBanco->desconectar($conexao);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #1a1a2e; color: #fff; padding: 2rem; display: flex; justify-content: center; }

        .box {
            background: #16213e;
            border-radius: 10px;
            padding: 2rem;
            width: 100%;
            max-width: 420px;
            border-top: 4px solid #007bff;
            margin-top: 4rem;
        }

        h1 { font-size: 22px; margin-bottom: 1.5rem; text-align: center; }

        label { font-size: 14px; color: #ccc; display: block; margin-bottom: 4px; }

        input {
            width: 100%;
            background: #1a1a2e;
            border: 1px solid #0f3460;
            color: #fff;
            padding: 9px 12px;
            border-radius: 4px;
            font-size: 14px;
            margin-bottom: 1rem;
        }

        .btn {
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            background: #007bff;
            color: #fff;
            margin-bottom: 1rem;
        }

        .btn:hover { background: #0056b3; }

        .msg-erro    { background: #c0392b; color: #fff; padding: 8px; border-radius: 4px; margin-bottom: 1rem; font-size: 13px; text-align: center; }
        .msg-sucesso { background: #27ae60; color: #fff; padding: 8px; border-radius: 4px; margin-bottom: 1rem; font-size: 13px; text-align: center; }

        .link-voltar { display: block; text-align: center; color: #aaa; font-size: 13px; text-decoration: none; margin-top: 0.5rem; }
        .link-voltar:hover { color: #fff; }
    </style>
</head>
<body>
<div class="box">

    <h1>Recuperar Senha</h1>

    <?php if ($erro): ?>
        <p class="msg-erro"><?php echo $erro; ?></p>
    <?php endif; ?>

    <?php if ($sucesso): ?>
        <p class="msg-sucesso"><?php echo $sucesso; ?></p>
    <?php endif; ?>

    <?php if ($etapa === "verificar"): ?>

        <form action="recuperar-senha-professor.php" method="post">
            <label>E-mail:</label>
            <input type="email" name="email" placeholder="seu@email.com" autofocus>

            <label>Matrícula:</label>
            <input type="text" name="matricula" placeholder="Sua matrícula">

            <button class="btn" name="verificar">Verificar</button>
        </form>

    <?php elseif ($etapa === "redefinir"): ?>

        <form action="recuperar-senha-professor.php" method="post">
            <label>Nova senha:</label>
            <input type="password" name="nova-senha" placeholder="Mínimo 6 caracteres" autofocus>

            <label>Confirmar senha:</label>
            <input type="password" name="confirma-senha" placeholder="Repita a senha">

            <button class="btn" name="redefinir">Salvar nova senha</button>
        </form>

    <?php elseif ($etapa === "concluido"): ?>

        <a href="/prj-em-andamento/login.php" class="btn" style="display:block; text-align:center; text-decoration:none;">Ir para o login</a>

    <?php endif; ?>

    <a href="/prj-em-andamento/login.php" class="link-voltar">← Voltar para o login</a>

</div>
</body>
</html>