<?php session_start();

if (!isset($_SESSION["professor"])) {
    header("Location: login-professor.php");
    exit;
}

require_once "config/conexao.php";
require_once "classes/BancoDeDados.php";
require_once "classes/Aluno.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, "pagamentos");
$conexao  = $objBanco->criarConexao();
$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);

$idProf = $_SESSION["professor_id"];

// Receita esperada
$objAluno        = new Aluno();
$resumo          = $objAluno->resumoFinanceiro($conexao, "alunos", $idProf);
$receitaEsperada = $resumo["receita_esperada"] ?? 0;
$totalAlunos     = $resumo["total_alunos"] ?? 0;

// Filtra por aluno específico se vier da URL
$filtroAluno = "";
if (isset($_GET["id"])) {
    $idAluno     = $conexao->escape_string($_GET["id"]);
    $filtroAluno = "AND p.id_aluno = '$idAluno'";
}

// Busca os pagamentos do professor
$sql = "SELECT p.id, a.nome AS nome_aluno,
               p.mes_referencia, p.parcela, p.metodo, p.valor, p.status
        FROM pagamentos p
        JOIN alunos a ON p.id_aluno = a.id
        WHERE p.id_professor = $idProf $filtroAluno
        ORDER BY p.mes_referencia DESC, a.nome ASC";

$resultado = $conexao->query($sql) or die($conexao->error);

$objBanco->desconectar($conexao);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico de Pagamentos</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, sans-serif;
            background-color: #1a1a2e;
            color: #fff;
            padding: 2rem;
        }

        h1 {
            text-align: center;
            font-size: 26px;
            margin-bottom: 1rem;
            color: #fff;
        }

        .card-receita {
            text-align: center;
            background: #16213e;
            padding: 1rem 2rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-top: 3px solid #28a745;
        }

        .card-receita p.label {
            color: #ccc;
            font-size: 14px;
            margin-bottom: 4px;
        }

        .card-receita p.valor {
            color: #28a745;
            font-size: 26px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background-color: #16213e;
            border-radius: 10px;
            overflow: hidden;
        }

        th {
            background-color: #0f3460;
            color: #fff;
            padding: 12px 16px;
            text-align: left;
            font-size: 14px;
        }

        td {
            padding: 10px 16px;
            border-bottom: 1px solid #0f3460;
            font-size: 14px;
            color: #ccc;
        }

        tr:last-child td { border-bottom: none; }

        .status-pago     { color: #28a745; font-weight: bold; }
        .status-pendente { color: #ffc107; font-weight: bold; }
        .status-atrasado { color: #dc3545; font-weight: bold; }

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

        .btn-voltar:hover { background-color: #333; }

        .sem-registros {
            text-align: center;
            color: #ccc;
            padding: 2rem;
        }
    </style>
</head>
<body>

    <h1>Histórico de Pagamentos</h1>

    <div class="card-receita">
        <p class="label">Receita esperada/mês (<?php echo $totalAlunos; ?> aluno(s) ativo(s))</p>
        <p class="valor">R$ <?php echo number_format($receitaEsperada, 2, ',', '.'); ?></p>
    </div>

    <?php if ($resultado->num_rows == 0): ?>
        <p class="sem-registros">Nenhum pagamento registrado.</p>
    <?php else: ?>

        <table>
            <tr>
                <th>Nome do Aluno</th>
                <th>Mês de Referência</th>
                <th>Parcela Nº</th>
                <th>Método</th>
                <th>Valor</th>
                <th>Status</th>
            </tr>

            <?php while ($pag = $resultado->fetch_assoc()): ?>
            <tr>
                <td><?php echo $pag['nome_aluno']; ?></td>
                <td><?php echo $pag['mes_referencia']; ?></td>
                <td><?php echo $pag['parcela']; ?></td>
                <td><?php echo $pag['metodo']; ?></td>
                <td>R$ <?php echo number_format($pag['valor'], 2, ',', '.'); ?></td>
                <td>
                    <?php
                        $status = $pag['status'];
                        $classe = '';
                        if ($status == 'PAGO')     $classe = 'status-pago';
                        if ($status == 'PENDENTE') $classe = 'status-pendente';
                        if ($status == 'ATRASADO') $classe = 'status-atrasado';
                    ?>
                    <span class="<?php echo $classe; ?>"><?php echo $status; ?></span>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>

    <?php endif; ?>

    <a href="pagamentos.php" class="btn-voltar">Voltar</a>

</body>
</html>