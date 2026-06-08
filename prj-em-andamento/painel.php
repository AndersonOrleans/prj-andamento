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
    <title>Painel ADM</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-professor.php">Cadastrar professor</a>
        <a href="listar-professores.php">Listar professores</a>
        <a href="logout.php">Sair</a>
    </nav>

    <h1>Bem-vindo, <?php echo $_SESSION["adm"]; ?>!</h1>

</body>
</html>