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
$erro    = null;

if (isset($_POST["agendar"])) {

    if (!$objAula->validar()) {
        $erro = "Preencha todos os campos obrigatórios!";

    } else {
        $data   = $conexao->escape_string($_POST["data-aula"]);
        $hora   = $conexao->escape_string($_POST["hora-inicio"]);
        $alunos = $_POST["alunos"] ?? [];

        $conflitos = $objAula->verificarConflito($conexao, $idProf, $data, $hora, $alunos);

        if (!empty($conflitos)) {
            $erro = "Conflito de horário: " . implode(", ", $conflitos) . " já tem aula nesse horário!";
        } else {
            $objAula->agendar($conexao, $idProf);
            header("Location: minhas-aulas.php");
            exit;
        }
    }
}

// Busca alunos do professor
$resAlunos = $conexao->query("SELECT id, nome FROM alunos WHERE id_professor = $idProf ORDER BY nome");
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
    <title>Agendar Aula</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background-color: #1a1a2e; color: #fff; padding: 2rem; }
        h1 { text-align: center; font-size: 26px; margin-bottom: 2rem; }

        fieldset { border: 1px solid #0f3460; border-radius: 8px; padding: 1.5rem; margin-bottom: 1.5rem; }
        legend   { color: #aad4f5; padding: 0 8px; font-size: 15px; }

        label { font-size: 14px; color: #ccc; }

        input, select, textarea {
            width: 100%;
            background-color: #16213e;
            border: 1px solid #0f3460;
            color: #fff;
            padding: 8px 10px;
            border-radius: 4px;
            font-size: 14px;
            margin-top: 4px;
            margin-bottom: 1rem;
        }

        /* Busca de alunos */
        .busca-wrapper { position: relative; margin-bottom: 0.5rem; }

        #busca-aluno {
            margin-bottom: 0;
        }

        .sugestoes {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #16213e;
            border: 1px solid #0f3460;
            border-top: none;
            border-radius: 0 0 4px 4px;
            z-index: 100;
            max-height: 200px;
            overflow-y: auto;
            display: none;
        }

        .sugestoes div {
            padding: 8px 12px;
            cursor: pointer;
            font-size: 13px;
            color: #ccc;
        }

        .sugestoes div:hover { background: #0f3460; color: #fff; }

        .alunos-selecionados {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
            margin-bottom: 1rem;
        }

        .tag-selecionado {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #1a3a2a;
            border: 1px solid #28a745;
            color: #28a745;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 13px;
            font-weight: bold;
        }

        .tag-selecionado span {
            cursor: pointer;
            color: #dc3545;
            font-weight: bold;
            font-size: 15px;
            line-height: 1;
        }

        .btn-agendar {
            background-color: #28a745;
            color: #fff;
            border: none;
            padding: 10px 24px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-agendar:hover { background-color: #218838; }

        .btn-voltar {
            display: inline-block;
            margin-left: 1rem;
            background-color: #555;
            color: #fff;
            padding: 10px 18px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 14px;
        }

        .btn-voltar:hover { background-color: #333; }

        .msg-erro {
            background: #c0392b;
            color: #fff;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 1rem;
            font-size: 14px;
            text-align: center;
        }

        .aviso-vagas { font-size: 12px; color: #ffc107; margin-bottom: 1rem; }
    </style>
</head>
<body>

    <h1>Agendar Aula</h1>

    <?php if ($erro): ?>
        <p class="msg-erro"><?php echo $erro; ?></p>
    <?php endif; ?>

    <form action="agendar-aula.php" method="post" id="form-agendar">
        <fieldset>
            <legend>Dados da aula</legend>

            <label>Data da aula:</label>
            <input type="date" name="data-aula" value="<?php echo date('Y-m-d'); ?>" required>

            <label>Hora de início:</label>
            <input type="time" name="hora-inicio" required>

            <label>Duração (minutos):</label>
            <select name="duracao">
                <option value="30">30 minutos</option>
                <option value="45">45 minutos</option>
                <option value="60" selected>1 hora</option>
                <option value="90">1h30</option>
                <option value="120">2 horas</option>
            </select>

            <label>Quantidade de alunos:</label>
            <input type="number" name="quantidade-vagas" min="1" max="20" value="1" id="qtd-vagas">
            <p class="aviso-vagas">Selecione abaixo os alunos conforme a quantidade informada.</p>

            <label>Buscar aluno:</label>
            <div class="busca-wrapper">
                <input type="text" id="busca-aluno" placeholder="Digite o nome do aluno..." autocomplete="off">
                <div class="sugestoes" id="sugestoes"></div>
            </div>

            <div class="alunos-selecionados" id="alunos-selecionados"></div>

            <div id="inputs-hidden"></div>

            <label>Observação (opcional):</label>
            <textarea name="observacao" rows="3"></textarea>

            <button name="agendar" class="btn-agendar">Agendar</button>
            <a href="minhas-aulas.php" class="btn-voltar">Voltar</a>

        </fieldset>
    </form>

    <script>
        const todosAlunos = <?php echo json_encode($alunos); ?>;
        const selecionados = [];

        const inputBusca     = document.getElementById("busca-aluno");
        const sugestoes      = document.getElementById("sugestoes");
        const container      = document.getElementById("alunos-selecionados");
        const inputsHidden   = document.getElementById("inputs-hidden");
        const qtdVagas       = document.getElementById("qtd-vagas");

        inputBusca.addEventListener("input", function () {
            const termo = this.value.toLowerCase().trim();
            sugestoes.innerHTML = "";
            sugestoes.style.display = "none";

            if (termo.length < 1) return;

            const filtrados = todosAlunos.filter(a =>
                a.nome.toLowerCase().includes(termo) &&
                !selecionados.find(s => s.id === a.id)
            );

            if (filtrados.length === 0) return;

            filtrados.forEach(aluno => {
                const div = document.createElement("div");
                div.textContent = aluno.nome;
                div.addEventListener("click", () => selecionarAluno(aluno));
                sugestoes.appendChild(div);
            });

            sugestoes.style.display = "block";
        });

        document.addEventListener("click", function (e) {
            if (!e.target.closest(".busca-wrapper")) {
                sugestoes.style.display = "none";
            }
        });

        function selecionarAluno(aluno) {
            const vagas = parseInt(qtdVagas.value) || 1;

            if (selecionados.length >= vagas) {
                alert("Limite de " + vagas + " aluno(s) atingido!");
                return;
            }

            selecionados.push(aluno);
            renderizar();
            inputBusca.value = "";
            sugestoes.style.display = "none";
        }

        function removerAluno(id) {
            const idx = selecionados.findIndex(a => a.id === id);
            if (idx > -1) selecionados.splice(idx, 1);
            renderizar();
        }

        function renderizar() {
            container.innerHTML = "";
            inputsHidden.innerHTML = "";

            selecionados.forEach(aluno => {
                const tag = document.createElement("div");
                tag.className = "tag-selecionado";
                tag.innerHTML = `${aluno.nome} <span onclick="removerAluno(${aluno.id})">×</span>`;
                container.appendChild(tag);

                const input = document.createElement("input");
                input.type  = "hidden";
                input.name  = "alunos[]";
                input.value = aluno.id;
                inputsHidden.appendChild(input);
            });
        }
    </script>

</body>
</html>