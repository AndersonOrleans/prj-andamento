<?php

require "config/conexao.php";
require "classes/BancoDeDados.php";

$objBanco = new BancoDeDados(DB_SERVIDOR, DB_USUARIO, DB_SENHA, DB_BANCO, DB_TABELA_PROF);
$conexao  = $objBanco->criarConexao();

if ($conexao->connect_error) {
    die("<p style='color:red'>Erro de conexão: " . $conexao->connect_error . "</p>");
}

echo "<p style='color:green'>✔ Conectado ao MySQL!</p>";

$objBanco->criarBanco($conexao);
echo "<p style='color:green'>✔ Banco criado!</p>";

$objBanco->abrirBanco($conexao);
$objBanco->definirCharset($conexao);

$objBanco->criarTabelaAdm($conexao);
echo "<p style='color:green'>✔ Tabela ADM criada!</p>";

$objBanco->criarTabelaProfessores($conexao);
echo "<p style='color:green'>✔ Tabela Professores criada!</p>";

$objBanco->criarTabelaAlunos($conexao);
echo "<p style='color:green'>✔ Tabela Alunos criada!</p>";

$objBanco->criarTabelaPagamentos($conexao);
echo "<p style='color:green'>✔ Tabela Pagamentos criada!</p>";

$objBanco->criarTabelaAulas($conexao);
echo "<p style='color:green'>✔ Tabela Aulas criada!</p>";

$objBanco->criarTabelaAulaAlunos($conexao);
echo "<p style='color:green'>✔ Tabela Aula Alunos criada!</p>";

$objBanco->desconectar($conexao);

echo "<br><p style='color:blue'>Instalação concluída! <a href='login.php'>Ir para o login</a></p>";
?>