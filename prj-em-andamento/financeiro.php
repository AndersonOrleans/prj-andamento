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

// Total de alunos
$totalAlunos = $conexao->query("SELECT COUNT(*) AS total FROM alunos WHERE id_professor = $idProf")->fetch_assoc()['total'];

// Total recebido geral
$totalGeral = $conexao->query("SELECT SUM(valor) AS total FROM pagamentos 
                               WHERE id_professor = $idProf AND status = 'PAGO'")->fetch_assoc()['total'] ?? 0;

// Total pendente/atrasado
$totalPendente = $conexao->query("SELECT SUM(valor) AS total FROM pagamentos 
                                  WHERE id_professor = $idProf AND status IN ('PENDENTE','ATRASADO')")->fetch_assoc()['total'] ?? 0;

// Mês atual
$meses = [
    1=>"Janeiro",  2=>"Fevereiro", 3=>"Março",    4=>"Abril",
    5=>"Maio",     6=>"Junho",     7=>"Julho",     8=>"Agosto",
    9=>"Setembro", 10=>"Outubro",  11=>"Novembro", 12=>"Dezembro"
];
$mesAtual  = $meses[date("n")] . "/" . date("Y");
$totalMes  = $conexao->query("SELECT SUM(valor) AS total FROM pagamentos 
                               WHERE id_professor = $idProf AND status = 'PAGO'
                               AND mes_referencia = '$mesAtual'")->fetch_assoc()['total'] ?? 0;

// Resumo por aluno
$sqlAlunos = "SELECT a.id, a.nome, a.mensalidade,
                     COALESCE(SUM(CASE WHEN p.status = 'PAGO' THEN p.valor ELSE 0 END), 0) AS total_pago
              FROM alunos a
              LEFT JOIN pagamentos p ON a.id = p.id_aluno AND p.id_professor = $idProf
              WHERE a.id_professor = $idProf
              GROUP BY a.id, a.nome, a.mensalidade
              ORDER BY a.nome";
$resAlunos = $conexao->query($sqlAlunos);
$alunos    = [];
while ($a = $resAlunos->fetch_assoc()) {
    $alunos[] = $a;
}

// Meses pagos por aluno
$pagamentosPorAluno = [];
$resPag = $conexao->query("SELECT id_aluno, mes_referencia, status FROM pagamentos 
                            WHERE id_professor = $idProf ORDER BY id_aluno, mes_referencia");
while ($p = $resPag->fetch_assoc()) {
    $pagamentosPorAluno[$p['id_aluno']][] = $p;
}

// Histórico por mês — total recebido em cada mês
$sqlPorMes = "SELECT mes_referencia, SUM(valor) AS total_recebido, COUNT(*) AS qtd_pagamentos
              FROM pagamentos
              WHERE id_professor = $idProf AND status = 'PAGO'
              GROUP BY mes_referencia
              ORDER BY STR_TO_DATE(mes_referencia, '%M/%Y') DESC";
$resPorMes = $conexao->query($sqlPorMes);
$porMes    = [];
while ($m = $resPorMes->fetch_assoc()) {
    $porMes[] = $m;
}

// Pendências — quem está devendo e qual mês
$sqlPendencias = "SELECT a.nome AS nome_aluno, p.mes_referencia, p.valor, p.status
                  FROM pagamentos p
                  JOIN alunos a ON p.id_aluno = a.id
                  WHERE p.id_professor = $idProf AND p.status IN ('PENDENTE','ATRASADO')
                  ORDER BY p.status DESC, a.nome ASC";
$resPendencias = $conexao->query($sqlPendencias);
$pendencias    = [];
while ($pen = $resPendencias->fetch_assoc()) {
    $pendencias[] = $pen;
}

$objBanco->desconectar($conexao);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle Financeiro</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #1a1a2e; color: #fff; padding: 2rem; }
        h1 { text-align: center; font-size: 26px; margin-bottom: 2rem; }
        h2 { font-size: 18px; margin-bottom: 1rem; color: #aad4f5; margin-top: 2rem; }

        .cards {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .card { background-color: #16213e; border-radius: 10px; padding: 1.2rem; text-align: center; border-top: 4px solid #0f3460; }
        .card .titulo { font-size: 13px; color: #aaa; margin-bottom: 8px; }
        .card .valor  { font-size: 22px; font-weight: bold; }
        .card.verde   { border-top-color: #28a745; } .card.verde .valor   { color: #28a745; }
        .card.azul    { border-top-color: #007bff; } .card.azul .valor    { color: #007bff; }
        .card.amarelo { border-top-color: #ffc107; } .card.amarelo .valor { color: #ffc107; }
        .card.branco  { border-top-color: #fff;    } .card.branco .valor  { color: #fff;    }
        .card.ciano   { border-top-color: #17a2b8; } .card.ciano .valor   { color: #17a2b8; }

        table { width: 100%; border-collapse: collapse; background-color: #16213e; border-radius: 10px; overflow: hidden; margin-bottom: 1rem; }
        th { background-color: #0f3460; color: #fff; padding: 12px 16px; text-align: left; font-size: 14px; }
        td { padding: 10px 16px; border-bottom: 1px solid #0f3460; font-size: 13px; color: #ccc; }
        tr:last-child td { border-bottom: none; }

        .total-pago { color: #28a745; font-weight: bold; }
        .total-mes  { color: #007bff; font-weight: bold; }

        .meses-lista { display: flex; flex-wrap: wrap; gap: 4px; }
        .mes-tag { padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .mes-pago     { background: #1a3a2a; color: #28a745; }
        .mes-pendente { background: #3a3010; color: #ffc107; }
        .mes-atrasado { background: #3a1010; color: #dc3545; }

        .status-pendente { color: #ffc107; font-weight: bold; }
        .status-atrasado { color: #dc3545; font-weight: bold; }

        .btn-voltar { display: inline-block; margin-top: 1.5rem; background-color: #555; color: #fff; padding: 8px 18px; border-radius: 4px; text-decoration: none; font-size: 14px; }
        .btn-voltar:hover { background-color: #333; }

        .sem-registros { color: #666; font-size: 13px; padding: 1rem 0; }
    </style>
</head>
<body>

    <h1>Controle Financeiro</h1>

    <!-- CARDS -->
    <div class="cards">
        <div class="card branco">
            <div class="titulo">Total de alunos</div>
            <div class="valor"><?php echo $totalAlunos; ?></div>
        </div>
        <div class="card ciano">
            <div class="titulo">Receita esperada/mês</div>
            <div class="valor">R$ <?php echo number_format($receitaEsperada, 2, ',', '.'); ?></div>
        </div>
        <div class="card azul">
            <div class="titulo">Recebido em <?php echo $mesAtual; ?></div>
            <div class="valor">R$ <?php echo number_format($totalMes, 2, ',', '.'); ?></div>
        </div>
        <div class="card verde">
            <div class="titulo">Total recebido</div>
            <div class="valor">R$ <?php echo number_format($totalGeral, 2, ',', '.'); ?></div>
        </div>
        <div class="card amarelo">
            <div class="titulo">Pendente/Atrasado</div>
            <div class="valor">R$ <?php echo number_format($totalPendente, 2, ',', '.'); ?></div>
        </div>
    </div>

    <!-- RESUMO POR ALUNO -->
    <h2>Resumo por aluno</h2>
    <?php if (empty($alunos)): ?>
        <p class="sem-registros">Nenhum aluno cadastrado.</p>
    <?php else: ?>
    <table>
        <tr>
            <th>Nome do Aluno</th>
            <th>Mensalidade</th>
            <th>Meses</th>
            <th>Total Pago</th>
        </tr>
        <?php foreach ($alunos as $aluno): ?>
        <tr>
            <td><?php echo $aluno['nome']; ?></td>
            <td>R$ <?php echo number_format($aluno['mensalidade'], 2, ',', '.'); ?></td>
            <td>
                <div class="meses-lista">
                <?php
                    if (isset($pagamentosPorAluno[$aluno['id']])) {
                        foreach ($pagamentosPorAluno[$aluno['id']] as $pag) {
                            $classe = 'mes-pago';
                            if ($pag['status'] == 'PENDENTE') $classe = 'mes-pendente';
                            if ($pag['status'] == 'ATRASADO') $classe = 'mes-atrasado';
                            echo "<span class='mes-tag $classe'>{$pag['mes_referencia']}</span>";
                        }
                    } else {
                        echo "<span style='color:#666;'>Nenhum pagamento</span>";
                    }
                ?>
                </div>
            </td>
            <td class="total-pago">R$ <?php echo number_format($aluno['total_pago'], 2, ',', '.'); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <!-- HISTÓRICO POR MÊS -->
    <h2>Histórico por mês</h2>
    <?php if (empty($porMes)): ?>
        <p class="sem-registros">Nenhum pagamento registrado.</p>
    <?php else: ?>
    <table>
        <tr>
            <th>Mês</th>
            <th>Pagamentos realizados</th>
            <th>Total recebido</th>
        </tr>
        <?php foreach ($porMes as $m): ?>
        <tr>
            <td><?php echo $m['mes_referencia']; ?></td>
            <td><?php echo $m['qtd_pagamentos']; ?> pagamento(s)</td>
            <td class="total-mes">R$ <?php echo number_format($m['total_recebido'], 2, ',', '.'); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <!-- PENDÊNCIAS -->
    <h2>Pendências e atrasos</h2>
    <?php if (empty($pendencias)): ?>
        <p class="sem-registros">Nenhuma pendência encontrada! ✔</p>
    <?php else: ?>
    <table>
        <tr>
            <th>Aluno</th>
            <th>Mês</th>
            <th>Valor</th>
            <th>Status</th>
        </tr>
        <?php foreach ($pendencias as $pen): ?>
        <tr>
            <td><?php echo $pen['nome_aluno']; ?></td>
            <td><?php echo $pen['mes_referencia']; ?></td>
            <td>R$ <?php echo number_format($pen['valor'], 2, ',', '.'); ?></td>
            <td>
                <?php if ($pen['status'] == 'PENDENTE'): ?>
                    <span class="status-pendente">PENDENTE</span>
                <?php else: ?>
                    <span class="status-atrasado">ATRASADO</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <a href="painel-professor.php" class="btn-voltar">Voltar</a>

</body>
</html>