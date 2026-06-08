<?php session_start();

if (!isset($_SESSION["professor"])) {
    header("Location: login-professor.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel do Professor</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

    <nav>
        <a href="cadastrar-aluno.php">Cadastrar aluno</a>
        <a href="meus-alunos.php">Meus alunos</a>
        <a href="pagamentos.php">Pagamentos</a>
        <a href="financeiro.php">Financeiro</a>
        <a href="minhas-aulas.php">Agenda</a>
        <a href="logout-professor.php">Sair</a>
    </nav>

    <h1>Bem-vindo, <?php echo $_SESSION["professor_nome"]; ?>!</h1>

    <div style="margin: 0 2rem;">
        <p><strong>Matrícula:</strong> <?php echo $_SESSION["professor_matricula"]; ?></p>
    </div>

</body>
</html>