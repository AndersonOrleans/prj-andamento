<?php

class Professor {

    public $nome;
    public $email;
    public $senha;
    public $telefone;
    public $especializacao;
    public $cargaHoraria;

    // Recebe e limpa os dados do formulário
    function receberDadosForm($conexao) {
        $this->nome           = trim($conexao->escape_string($_POST["nome"]));
        $this->email          = trim($conexao->escape_string($_POST["email"]));
        $this->senha          = trim($conexao->escape_string($_POST["senha"]));
        $this->telefone       = trim($conexao->escape_string($_POST["telefone"]));
        $this->especializacao = trim($conexao->escape_string($_POST["especializacao"]));
        $this->cargaHoraria   = trim($conexao->escape_string($_POST["carga-horaria"]));
    }

    // Valida se todos os campos foram preenchidos
    function validar() {
        return !empty($_POST["nome"])           &&
               !empty($_POST["email"])          &&
               !empty($_POST["senha"])          &&
               !empty($_POST["telefone"])       &&
               !empty($_POST["especializacao"]) &&
               !empty($_POST["carga-horaria"]);
    }

    // Gera matrícula automática: PROF + ano + número sequencial
    // Exemplo: PROF20240001
    function gerarMatricula($conexao, $nomeDaTabela) {
        $ano       = date("Y");
        $sql       = "SELECT COUNT(*) AS total FROM $nomeDaTabela";
        $resultado = $conexao->query($sql);
        $linha     = $resultado->fetch_assoc();
        $sequencial = str_pad($linha['total'] + 1, 4, "0", STR_PAD_LEFT);
        return "PROF" . $ano . $sequencial;
    }

    // Cadastra um novo professor
    function cadastrar($conexao, $nomeDaTabela) {
        $matricula = $this->gerarMatricula($conexao, $nomeDaTabela);
        $senhaHash = password_hash($this->senha, PASSWORD_DEFAULT);

        $sql = "INSERT INTO $nomeDaTabela (matricula, nome, email, senha, telefone, especializacao, carga_horaria)
                VALUES (
                    '$matricula',
                    '$this->nome',
                    '$this->email',
                    '$senhaHash',
                    '$this->telefone',
                    '$this->especializacao',
                     $this->cargaHoraria
                )";

        $conexao->query($sql) or die($conexao->error);
    }

    // Login do professor — verifica email e senha
    function login($conexao, $email, $senha) {
        $email     = trim($conexao->escape_string($email));
        $sql       = "SELECT * FROM professores WHERE email = '$email'";
        $resultado = $conexao->query($sql);

        if ($resultado->num_rows == 0) {
            return false; // email não encontrado
        }

        $prof = $resultado->fetch_assoc();

        if (password_verify($senha, $prof['senha'])) {
            return $prof; // retorna os dados do professor
        }

        return false;
    }

    // Edita os dados de um professor pelo ID
    function editar($conexao, $nomeDaTabela) {
        $id = trim($conexao->escape_string($_POST["id"]));

        $sql = "UPDATE $nomeDaTabela SET
                    nome           = '$this->nome',
                    email          = '$this->email',
                    telefone       = '$this->telefone',
                    especializacao = '$this->especializacao',
                    carga_horaria  =  $this->cargaHoraria
                WHERE id = '$id'";

        $conexao->query($sql) or die($conexao->error);

        if ($conexao->affected_rows == 0) {
            echo "<p class='erro'>Professor não encontrado.</p>";
        } else {
            echo "<p class='sucesso'>Professor editado com sucesso.</p>";
        }
    }

    // Exclui um professor pelo ID
    function excluir($conexao, $nomeDaTabela) {
        $id  = trim($conexao->escape_string($_POST["id"]));

        $sql = "DELETE FROM $nomeDaTabela WHERE id = '$id'";

        $conexao->query($sql) or die($conexao->error);

        if ($conexao->affected_rows == 0) {
            echo "<p class='erro'>Professor não encontrado.</p>";
        } else {
            echo "<p class='sucesso'>Professor excluído com sucesso.</p>";
        }
    }

    // Lista todos os professores cadastrados
    function listar($conexao, $nomeDaTabela) {
        $sql       = "SELECT * FROM $nomeDaTabela ORDER BY nome";
        $resultado = $conexao->query($sql) or die($conexao->error);

        if ($resultado->num_rows == 0) {
            echo "<p class='erro'>Nenhum professor cadastrado.</p>";
        } else {
            echo "<table>";
            echo "<caption>Professores cadastrados</caption>";
            echo "<tr>
                    <th>ID</th>
                    <th>Matrícula</th>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Telefone</th>
                    <th>Especialização</th>
                    <th>Carga Horária</th>
                    <th>Ações</th>
                  </tr>";

            while ($prof = $resultado->fetch_assoc()) {
                echo "<tr>";
                echo "<td>{$prof['id']}</td>";
                echo "<td>{$prof['matricula']}</td>";
                echo "<td>{$prof['nome']}</td>";
                echo "<td>{$prof['email']}</td>";
                echo "<td>{$prof['telefone']}</td>";
                echo "<td>{$prof['especializacao']}</td>";
                echo "<td>{$prof['carga_horaria']}h</td>";
                echo "<td>
                        <a href='editar-professor.php?id={$prof['id']}'>Editar</a> |
                        <a href='listar-professores.php?excluir={$prof['id']}' onclick='return confirm(\"Deseja excluir este professor?\")'>Excluir</a>
                      </td>";
                echo "</tr>";
            }

            echo "</table>";
        }
    }
}