<?php

class Aula {

    // Valida os campos obrigatórios do agendamento
    function validar() {
        return !empty($_POST["data-aula"])       &&
               !empty($_POST["hora-inicio"])     &&
               !empty($_POST["duracao"])         &&
               !empty($_POST["quantidade-vagas"]);
    }

    // Cadastra a aula e vincula os alunos
    function agendar($conexao, $idProfessor) {
        $data      = $conexao->escape_string($_POST["data-aula"]);
        $hora      = $conexao->escape_string($_POST["hora-inicio"]);
        $duracao   = (int) $_POST["duracao"];
        $vagas     = (int) $_POST["quantidade-vagas"];
        $obs       = $conexao->escape_string($_POST["observacao"] ?? "");
        $alunos    = $_POST["alunos"] ?? [];

        // Cadastra a aula
        $sql = "INSERT INTO aulas (id_professor, data_aula, hora_inicio, duracao, quantidade_vagas, observacao)
                VALUES ($idProfessor, '$data', '$hora', $duracao, $vagas, '$obs')";

        $conexao->query($sql) or die($conexao->error);
        $idAula = $conexao->insert_id;

        // Vincula os alunos
        foreach ($alunos as $idAluno) {
            $idAluno = (int) $idAluno;
            if ($idAluno > 0) {
                $conexao->query("INSERT IGNORE INTO aula_alunos (id_aula, id_aluno) VALUES ($idAula, $idAluno)");
            }
        }
    }

    // Verifica se o aluno já tem aula agendada nesse dia e hora
    function verificarConflito($conexao, $idProfessor, $data, $hora, $alunos, $idAulaIgnorar = null) {
        $conflitos = [];

        foreach ($alunos as $idAluno) {
            $idAluno = (int) $idAluno;

            $ignorar = $idAulaIgnorar ? "AND au.id != $idAulaIgnorar" : "";

            $sql = "SELECT a.nome FROM aula_alunos aa
                    JOIN aulas au ON aa.id_aula = au.id
                    JOIN alunos a ON aa.id_aluno = a.id
                    WHERE au.id_professor = $idProfessor
                    AND au.data_aula = '$data'
                    AND au.hora_inicio = '$hora'
                    AND aa.id_aluno = $idAluno
                    $ignorar";

            $res = $conexao->query($sql);
            if ($res->num_rows > 0) {
                $conflitos[] = $res->fetch_assoc()['nome'];
            }
        }

        return $conflitos;
    }

    // Lista as aulas do professor com filtro de período
    function listar($conexao, $idProfessor, $dataInicio = null, $dataFim = null) {
        $filtro = "";

        if ($dataInicio && $dataFim) {
            $dataInicio = $conexao->escape_string($dataInicio);
            $dataFim    = $conexao->escape_string($dataFim);
            $filtro     = "AND data_aula BETWEEN '$dataInicio' AND '$dataFim'";
        } elseif ($dataInicio) {
            $dataInicio = $conexao->escape_string($dataInicio);
            $filtro     = "AND data_aula = '$dataInicio'";
        }

        $sql = "SELECT * FROM aulas 
                WHERE id_professor = $idProfessor $filtro 
                ORDER BY data_aula ASC, hora_inicio ASC";

        $resultado = $conexao->query($sql) or die($conexao->error);
        $aulas     = [];

        while ($aula = $resultado->fetch_assoc()) {
            // Busca os alunos de cada aula
            $resAlunos = $conexao->query("SELECT a.id, a.nome FROM aula_alunos aa
                                          JOIN alunos a ON aa.id_aluno = a.id
                                          WHERE aa.id_aula = {$aula['id']}");
            $aula['alunos'] = [];
            while ($al = $resAlunos->fetch_assoc()) {
                $aula['alunos'][] = $al;
            }

            $aulas[] = $aula;
        }

        return $aulas;
    }

    // Busca uma aula pelo ID
    function buscarPorId($conexao, $id, $idProfessor) {
        $id = (int) $id;
        $sql = "SELECT * FROM aulas WHERE id = $id AND id_professor = $idProfessor";
        $res = $conexao->query($sql) or die($conexao->error);

        if ($res->num_rows == 0) return null;

        $aula = $res->fetch_assoc();

        // Busca os alunos vinculados
        $resAlunos = $conexao->query("SELECT id_aluno FROM aula_alunos WHERE id_aula = $id");
        $aula['alunos'] = [];
        while ($al = $resAlunos->fetch_assoc()) {
            $aula['alunos'][] = $al['id_aluno'];
        }

        return $aula;
    }

    // Edita uma aula existente
    function editar($conexao, $idProfessor) {
        $id      = (int) $_POST["id"];
        $data    = $conexao->escape_string($_POST["data-aula"]);
        $hora    = $conexao->escape_string($_POST["hora-inicio"]);
        $duracao = (int) $_POST["duracao"];
        $vagas   = (int) $_POST["quantidade-vagas"];
        $obs     = $conexao->escape_string($_POST["observacao"] ?? "");
        $alunos  = $_POST["alunos"] ?? [];

        $sql = "UPDATE aulas SET
                    data_aula        = '$data',
                    hora_inicio      = '$hora',
                    duracao          = $duracao,
                    quantidade_vagas = $vagas,
                    observacao       = '$obs'
                WHERE id = $id AND id_professor = $idProfessor";

        $conexao->query($sql) or die($conexao->error);

        // Atualiza os alunos — remove os antigos e insere os novos
        $conexao->query("DELETE FROM aula_alunos WHERE id_aula = $id");
        foreach ($alunos as $idAluno) {
            $idAluno = (int) $idAluno;
            if ($idAluno > 0) {
                $conexao->query("INSERT IGNORE INTO aula_alunos (id_aula, id_aluno) VALUES ($id, $idAluno)");
            }
        }
    }

    // Cancela/exclui uma aula
    function cancelar($conexao, $id, $idProfessor) {
        $id = (int) $id;
        $conexao->query("DELETE FROM aula_alunos WHERE id_aula = $id");
        $conexao->query("DELETE FROM aulas WHERE id = $id AND id_professor = $idProfessor");
    }
}