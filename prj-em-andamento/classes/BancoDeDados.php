<?php

class BancoDeDados {

    public $nomeDoBanco;
    public $nomeDaTabela;
    private $servidor;
    private $usuario;
    private $senha;

    function __construct($servidorBanco, $usuarioBanco, $senhaBanco, $nomeBanco, $nomeTabela) {
        $this->servidor     = $servidorBanco;
        $this->usuario      = $usuarioBanco;
        $this->senha        = $senhaBanco;
        $this->nomeDoBanco  = $nomeBanco;
        $this->nomeDaTabela = $nomeTabela;
    }

    function criarConexao() {
        $conexao = new mysqli($this->servidor, $this->usuario, $this->senha);
        return $conexao;
    }

    function criarBanco($conexao) {
        $sql = "CREATE DATABASE IF NOT EXISTS $this->nomeDoBanco";
        $conexao->query($sql) or die($conexao->error);
    }

    function abrirBanco($conexao) {
        $conexao->select_db($this->nomeDoBanco);
    }

    function definirCharset($conexao) {
        $conexao->set_charset("utf8");
    }

    function criarTabelaAdm($conexao) {
        $sql = "CREATE TABLE IF NOT EXISTS adm (
                    id      INT AUTO_INCREMENT PRIMARY KEY,
                    usuario VARCHAR(100) NOT NULL UNIQUE,
                    senha   VARCHAR(255) NOT NULL
                ) ENGINE=InnoDB;";

        $conexao->query($sql) or die($conexao->error);

        $senhaHash = password_hash('admin123', PASSWORD_DEFAULT);
        $sql = "INSERT IGNORE INTO adm (usuario, senha) VALUES ('admin', '$senhaHash')";
        $conexao->query($sql) or die($conexao->error);
    }

    function criarTabelaProfessores($conexao) {
        $sql = "CREATE TABLE IF NOT EXISTS professores (
                    id             INT AUTO_INCREMENT PRIMARY KEY,
                    matricula      VARCHAR(20)  NOT NULL UNIQUE,
                    nome           VARCHAR(150) NOT NULL,
                    email          VARCHAR(150) NOT NULL UNIQUE,
                    senha          VARCHAR(255) NOT NULL,
                    telefone       VARCHAR(20)  NOT NULL,
                    especializacao VARCHAR(100) NOT NULL,
                    carga_horaria  INT          NOT NULL
                ) ENGINE=InnoDB;";

        $conexao->query($sql) or die($conexao->error);
    }

    function criarTabelaAlunos($conexao) {
        $sql = "CREATE TABLE IF NOT EXISTS alunos (
                    id                           INT AUTO_INCREMENT PRIMARY KEY,
                    id_professor                 INT          NOT NULL,
                    nome                         VARCHAR(150) NOT NULL,
                    email                        VARCHAR(150) NOT NULL,
                    telefone                     VARCHAR(20)  NOT NULL,
                    data_nascimento              DATE         NOT NULL,
                    nivel                        ENUM('Iniciante','Intermediário','Avançado','Profissional') NOT NULL,
                    quantidade_aulas_disponiveis INT          NOT NULL DEFAULT 0,
                    quantidade_aulas_ministradas INT          NOT NULL DEFAULT 0,
                    mensalidade                  DECIMAL(10,2) NOT NULL,
                    FOREIGN KEY (id_professor) REFERENCES professores(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;";

        $conexao->query($sql) or die($conexao->error);
    }

    function criarTabelaPagamentos($conexao) {
        $sql = "CREATE TABLE IF NOT EXISTS pagamentos (
                    id             INT AUTO_INCREMENT PRIMARY KEY,
                    id_aluno       INT          NOT NULL,
                    id_professor   INT          NOT NULL,
                    mes_referencia VARCHAR(20)  NOT NULL,
                    parcela        INT          NOT NULL,
                    metodo         ENUM('Dinheiro','PIX','Cartão') NOT NULL,
                    valor          DECIMAL(10,2) NOT NULL,
                    status         ENUM('Pago','Pendente','Atrasado') NOT NULL DEFAULT 'Pendente',
                    FOREIGN KEY (id_aluno)     REFERENCES alunos(id)     ON DELETE CASCADE,
                    FOREIGN KEY (id_professor) REFERENCES professores(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;";

        $conexao->query($sql) or die($conexao->error);
    }

    function criarTabelaAulas($conexao) {
        $sql = "CREATE TABLE IF NOT EXISTS aulas (
                    id               INT AUTO_INCREMENT PRIMARY KEY,
                    id_professor     INT          NOT NULL,
                    data_aula        DATE         NOT NULL,
                    hora_inicio      TIME         NOT NULL,
                    duracao          INT          NOT NULL COMMENT 'duração em minutos',
                    quantidade_vagas INT          NOT NULL DEFAULT 1,
                    observacao       TEXT,
                    criado_em        TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (id_professor) REFERENCES professores(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;";

        $conexao->query($sql) or die($conexao->error);
    }

    function criarTabelaAulaAlunos($conexao) {
        $sql = "CREATE TABLE IF NOT EXISTS aula_alunos (
                    id       INT AUTO_INCREMENT PRIMARY KEY,
                    id_aula  INT NOT NULL,
                    id_aluno INT NOT NULL,
                    UNIQUE KEY sem_duplicata (id_aula, id_aluno),
                    FOREIGN KEY (id_aula)  REFERENCES aulas(id)  ON DELETE CASCADE,
                    FOREIGN KEY (id_aluno) REFERENCES alunos(id) ON DELETE CASCADE
                ) ENGINE=InnoDB;";

        $conexao->query($sql) or die($conexao->error);
    }

    function desconectar($conexao) {
        $conexao->close();
    }
}