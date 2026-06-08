<?php session_start();

if (!isset($_SESSION["professor"])) {
    header("Location: login-professor.php");
    exit;
}

require_once "config/conexao.php";
require_once "classes/BancoDeDados.php";
require_once "classes/Aula.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, "aulas");
$conexao  = $objBanco->criarConexao();
$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);

$idProf  = $_SESSION["professor_id"];
$objAula = new Aula();

// Cancela uma aula
if (isset($_GET["cancelar"])) {
    $objAula->cancelar($conexao, $_GET["cancelar"], $idProf);
    header("Location: minhas-aulas.php");
    exit;
}

// Filtros
$hoje       = date("Y-m-d");
$dataInicio = $_GET["data-inicio"] ?? $hoje;
$dataFim    = $_GET["data-fim"]    ?? $hoje;
$soHoje     = isset($_GET["hoje"]);

if ($soHoje) {
    $aulas = $objAula->listar($conexao, $idProf, $hoje);
} else {
    $aulas = $objAula->listar($conexao, $idProf, $dataInicio, $dataFim);
}

$objBanco->desconectar($conexao);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minhas Aulas</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #1a1a2e; color: #fff; padding: 2rem; }
        h1 { text-align: center; font-size: 26px; margin-bottom: 2rem; }

        .filtros {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
            background: #16213e;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
        }

        .filtros label { font-size: 13px; color: #ccc; display: block; margin-bottom: 4px; }

        .filtros input {
            background: #1a1a2e;
            border: 1px solid #0f3460;
            color: #fff;
            padding: 7px 10px;
            border-radius: 4px;
            font-size: 13px;
        }

        .btn-filtrar, .btn-hoje {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            display: inline-block;
        }

        .btn-filtrar { background: #007bff; color: #fff; }
        .btn-filtrar:hover { background: #0056b3; }
        .btn-hoje    { background: #17a2b8; color: #fff; }
        .btn-hoje:hover { background: #117a8b; }

        table { width: 100%; border-collapse: collapse; background-color: #16213e; border-radius: 10px; overflow: hidden; margin-bottom: 1rem; }
        th { background-color: #0f3460; color: #fff; padding: 12px 16px; text-align: left; font-size: 14px; }
        td { padding: 10px 16px; border-bottom: 1px solid #0f3460; font-size: 13px; color: #ccc; vertical-align: top; }
        tr:last-child td { border-bottom: none; }

        .tag-aluno {
            display: inline-block;
            background: #1a3a2a;
            color: #28a745;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            margin: 2px;
        }

        .btn-editar   { background: #ffc107; color: #000; padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; }
        .btn-cancelar { background: #dc3545; color: #fff; padding: 5px 12px; border-radius: 4px; text-decoration: none; font-size: 12px; margin-left: 4px; }

        .btn-novo {
            display: inline-block;
            background: #28a745;
            color: #fff;
            padding: 8px 18px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 1rem;
        }

        .btn-voltar {
            display: inline-block;
            margin-top: 1.5rem;
            background-color: #555;
            color: #fff;
            padding: 8px 18px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
        }

        .sem-aulas { text-align: center; color: #666; padding: 2rem; }
    </style>
</head>
<body>

    <h1>Minhas Aulas</h1>

    <a href="agendar-aula.php" class="btn-novo">+ Agendar aula</a>

    <div class="filtros">
        <form action="minhas-aulas.php" method="get" style="display:flex; gap:1rem; flex-wrap:wrap; align-items:flex-end;">
            <div>
                <label>Data início:</label>
                <input type="date" name="data-inicio" value="<?php echo $dataInicio; ?>">
            </div>
            <div>
                <label>Data fim:</label>
                <input type="date" name="data-fim" value="<?php echo $dataFim; ?>">
            </div>
            <button type="submit" class="btn-filtrar">Filtrar</button>
        </form>
        <a href="minhas-aulas.php?hoje" class="btn-hoje">Ver hoje</a>
    </div>

    <?php if (empty($aulas)): ?>
        <p class="sem-aulas">Nenhuma aula encontrada para o período selecionado.</p>
    <?php else: ?>
    <table>
        <tr>
            <th>Data</th>
            <th>Hora</th>
            <th>Duração</th>
            <th>Alunos</th>
            <th>Observação</th>
            <th>Ações</th>
        </tr>
        <?php foreach ($aulas as $aula): ?>
        <tr>
            <td><?php echo date('d/m/Y', strtotime($aula['data_aula'])); ?></td>
            <td><?php echo substr($aula['hora_inicio'], 0, 5); ?></td>
            <td><?php echo $aula['duracao']; ?> min</td>
            <td>
                <?php foreach ($aula['alunos'] as $al): ?>
                    <span class="tag-aluno"><?php echo $al['nome']; ?></span>
                <?php endforeach; ?>
            </td>
            <td><?php echo $aula['observacao'] ?: '—'; ?></td>
            <td>
                <a href="editar-aula.php?id=<?php echo $aula['id']; ?>" class="btn-editar">Editar</a>
                <a href="minhas-aulas.php?cancelar=<?php echo $aula['id']; ?>"
                   onclick="return confirm('Deseja cancelar esta aula?')"
                   class="btn-cancelar">Cancelar</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <a href="painel-professor.php" class="btn-voltar">Voltar</a>

</body>
</html>