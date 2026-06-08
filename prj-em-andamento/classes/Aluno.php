<?php

class Aluno {

    public $nome;
    public $email;
    public $telefone;
    public $dataNascimento;
    public $nivel;
    public $quantidadeAulasDisponiveis;
    public $quantidadeAulasMinistradas;
    public $mensalidade;

    // Recebe e limpa os dados do formulário
    function receberDadosForm($conexao) {
        $this->nome                       = trim($conexao->escape_string($_POST["nome"]));
        $this->email                      = trim($conexao->escape_string($_POST["email"]));
        $this->telefone                   = trim($conexao->escape_string($_POST["telefone"]));
        $this->dataNascimento             = trim($conexao->escape_string($_POST["data-nascimento"]));
        $this->nivel                      = trim($conexao->escape_string($_POST["nivel"]));
        $this->quantidadeAulasDisponiveis = trim($conexao->escape_string($_POST["aulas-disponiveis"]));
        $this->quantidadeAulasMinistradas = trim($conexao->escape_string($_POST["aulas-ministradas"]));
        $this->mensalidade                = trim($conexao->escape_string($_POST["mensalidade"]));
    }

    // Valida se todos os campos foram preenchidos
    function validar() {
        return !empty($_POST["nome"])              &&
               !empty($_POST["email"])             &&
               !empty($_POST["telefone"])          &&
               !empty($_POST["data-nascimento"])   &&
               !empty($_POST["nivel"])             &&
               !empty($_POST["aulas-disponiveis"]) &&
               !empty($_POST["mensalidade"]);
    }

    // Cadastra um novo aluno vinculado ao professor logado
    function cadastrar($conexao, $nomeDaTabela, $idProfessor) {
        $sql = "INSERT INTO $nomeDaTabela (
                    id_professor,
                    nome,
                    email,
                    telefone,
                    data_nascimento,
                    nivel,
                    quantidade_aulas_disponiveis,
                    quantidade_aulas_ministradas,
                    mensalidade
                ) VALUES (
                     $idProfessor,
                    '$this->nome',
                    '$this->email',
                    '$this->telefone',
                    '$this->dataNascimento',
                    '$this->nivel',
                     $this->quantidadeAulasDisponiveis,
                     $this->quantidadeAulasMinistradas,
                     $this->mensalidade
                )";

        $conexao->query($sql) or die($conexao->error);
    }

    // Edita os dados de um aluno pelo ID
    function editar($conexao, $nomeDaTabela) {
        $id = trim($conexao->escape_string($_POST["id"]));

        $sql = "UPDATE $nomeDaTabela SET
                    nome                         = '$this->nome',
                    email                        = '$this->email',
                    telefone                     = '$this->telefone',
                    data_nascimento              = '$this->dataNascimento',
                    nivel                        = '$this->nivel',
                    quantidade_aulas_disponiveis =  $this->quantidadeAulasDisponiveis,
                    quantidade_aulas_ministradas =  $this->quantidadeAulasMinistradas,
                    mensalidade                  =  $this->mensalidade
                WHERE id = '$id'";

        $conexao->query($sql) or die($conexao->error);

        if ($conexao->affected_rows == 0) {
            echo "<p class='erro'>Aluno não encontrado.</p>";
        } else {
            echo "<p class='sucesso'>Aluno editado com sucesso.</p>";
        }
    }

    // Exclui um aluno pelo ID
    function excluir($conexao, $nomeDaTabela) {
        $id  = trim($conexao->escape_string($_POST["id"]));

        $sql = "DELETE FROM $nomeDaTabela WHERE id = '$id'";

        $conexao->query($sql) or die($conexao->error);

        if ($conexao->affected_rows == 0) {
            echo "<p class='erro'>Aluno não encontrado.</p>";
        } else {
            echo "<p class='sucesso'>Aluno excluído com sucesso.</p>";
        }
    }

    // Lista apenas os alunos do professor logado
    function listar($conexao, $nomeDaTabela, $idProfessor) {
        $sql       = "SELECT * FROM $nomeDaTabela WHERE id_professor = $idProfessor ORDER BY nome";
        $resultado = $conexao->query($sql) or die($conexao->error);

        if ($resultado->num_rows == 0) {
            echo "<p class='erro'>Nenhum aluno cadastrado.</p>";
        } else {
            echo "<table>";
            echo "<caption>Meus alunos</caption>";
            echo "<tr>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Nível</th>
                    <th>Ações</th>
                  </tr>";

            while ($aluno = $resultado->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$aluno['nome']}</td>";
                echo "<td>{$aluno['email']}</td>";
                echo "<td>{$aluno['telefone']}</td>";
                echo "<td>{$aluno['nivel']}</td>";
                echo "<td>
                        <a href='editar-aluno.php?id={$aluno['id']}'>Editar</a> |
                        <a href='meus-alunos.php?excluir={$aluno['id']}' onclick='return confirm(\"Deseja excluir este aluno?\")'>Excluir</a>
                      </td>";
                echo "</tr>";
            }

            echo "</table>";
        }
    }

    function resumoFinanceiro($conexao, $nomeDaTabela, $idProfessor) {
    $sql = "SELECT SUM(mensalidade) AS receita_esperada, COUNT(*) AS total_alunos 
            FROM $nomeDaTabela 
            WHERE id_professor = $idProfessor";

    $resultado = $conexao->query($sql) or die($conexao->error);
    return $resultado->fetch_assoc();
    }

}