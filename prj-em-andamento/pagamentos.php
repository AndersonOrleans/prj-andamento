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

// Salva o pagamento
if (isset($_POST["salvar"])) {
    $idAluno       = $conexao->escape_string($_POST["id-aluno"]);
    $mesReferencia = $conexao->escape_string($_POST["mes-referencia"]);
    $parcela       = $conexao->escape_string($_POST["parcela"]);
    $metodo        = $conexao->escape_string($_POST["metodo"]);
    $valor         = $conexao->escape_string($_POST["valor"]);
    $status        = $conexao->escape_string($_POST["status"]);

    if (empty($mesReferencia) || empty($parcela) || empty($metodo) || empty($valor) || empty($status)) {
        $erro = "Preencha todos os campos antes de salvar!";

    } else {

        $sqlVerifica = "SELECT id FROM pagamentos 
                        WHERE id_aluno = '$idAluno' 
                        AND mes_referencia = '$mesReferencia'";
        $jaExiste = $conexao->query($sqlVerifica)->num_rows;

        if ($jaExiste > 0) {
            $erro = "Este aluno já possui um pagamento registrado em $mesReferencia!";
        } else {
            $sql = "INSERT INTO pagamentos (id_aluno, id_professor, mes_referencia, parcela, metodo, valor, status)
                    VALUES ('$idAluno', '$idProf', '$mesReferencia', '$parcela', '$metodo', '$valor', '$status')";

            $conexao->query($sql) or die($conexao->error);
            $sucesso = "Pagamento salvo com sucesso!";
        }
    }
}

// Busca os alunos do professor
$sqlAlunos = "SELECT id, nome, mensalidade FROM alunos WHERE id_professor = $idProf ORDER BY nome";
$resAlunos = $conexao->query($sqlAlunos);
$alunos    = [];
while ($a = $resAlunos->fetch_assoc()) {
    $alunos[] = $a;
}

$objBanco->desconectar($conexao);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagamentos</title>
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

        .msg-erro {
            text-align: center;
            background: #c0392b;
            color: #fff;
            padding: 8px;
            border-radius: 4px;
            margin-bottom: 1rem;
            font-size: 14px;
        }

        .msg-sucesso {
            text-align: center;
            background: #27ae60;
            color: #fff;
            padding: 8px;
            border-radius: 4px;
            margin-bottom: 1rem;
            font-size: 14px;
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

        select, input[type="number"] {
            background-color: #1a1a2e;
            border: 1px solid #0f3460;
            color: #fff;
            padding: 6px 10px;
            border-radius: 4px;
            font-size: 13px;
            width: 100%;
        }

        .btn-salvar {
            background-color: #28a745;
            color: #fff;
            border: none;
            padding: 7px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
        }

        .btn-salvar:hover { background-color: #218838; }

        .btn-historico {
            display: inline-block;
            background-color: #007bff;
            color: #fff;
            border: none;
            padding: 7px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
            margin-left: 4px;
        }

        .btn-historico:hover { background-color: #0056b3; }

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
    </style>
</head>
<body>

    <h1>Pagamentos dos Alunos</h1>

    <div class="card-receita">
        <p class="label">Receita esperada/mês (<?php echo $totalAlunos; ?> aluno(s) ativo(s))</p>
        <p class="valor">R$ <?php echo number_format($receitaEsperada, 2, ',', '.'); ?></p>
    </div>

    <?php if (isset($erro)): ?>
        <p class="msg-erro"><?php echo $erro; ?></p>
    <?php endif; ?>

    <?php if (isset($sucesso)): ?>
        <p class="msg-sucesso"><?php echo $sucesso; ?></p>
    <?php endif; ?>

    <?php if (empty($alunos)): ?>
        <p style="text-align:center; color:#ccc;">Nenhum aluno cadastrado.</p>
    <?php else: ?>

    <table>
        <tr>
            <th>Matrícula</th>
            <th>Nome do Aluno</th>
            <th>Mês Ref.</th>
            <th>Parcela Nº</th>
            <th>Método</th>
            <th>Valor</th>
            <th>Status</th>
            <th>Ação</th>
        </tr>

        <?php foreach ($alunos as $aluno): ?>
        <tr>
            <td><?php echo $aluno['id']; ?></td>
            <td><?php echo $aluno['nome']; ?></td>
            <td>
                <form action="pagamentos.php" method="post">
                <input type="hidden" name="id-aluno" value="<?php echo $aluno['id']; ?>">

                <select name="mes-referencia">
                    <option value="">Selecione...</option>
                    <?php
                        $meses = ["Janeiro","Fevereiro","Março","Abril","Maio","Junho",
                                  "Julho","Agosto","Setembro","Outubro","Novembro","Dezembro"];
                        $anoAtual = date("Y");
                        foreach ($meses as $mes) {
                            echo "<option value='$mes/$anoAtual'>$mes/$anoAtual</option>";
                        }
                    ?>
                </select>
            </td>
            <td>
                <select name="parcela">
                    <option value="">Nº</option>
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </td>
            <td>
                <select name="metodo">
                    <option value="">Selecione...</option>
                    <option value="DINHEIRO">DINHEIRO</option>
                    <option value="PIX">PIX</option>
                    <option value="CARTÃO">CARTÃO</option>
                </select>
            </td>
            <td>
                <input type="number" name="valor" placeholder="0.00" step="0.01" min="0">
            </td>
            <td>
                <select name="status">
                    <option value="">Selecione...</option>
                    <option value="PAGO">PAGO</option>
                    <option value="PENDENTE">PENDENTE</option>
                    <option value="ATRASADO">ATRASADO</option>
                </select>
            </td>
            <td>
                <button class="btn-salvar" name="salvar">Salvar</button>
                </form>
                <a href="historico-pagamentos.php?id=<?php echo $aluno['id']; ?>" class="btn-historico">Histórico</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>

    <?php endif; ?>

    <a href="painel-professor.php" class="btn-voltar">Voltar</a>

</body>
</html>