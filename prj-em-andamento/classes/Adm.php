<?php

class Adm {

    // Verifica usuário e senha no banco
    function login($conexao, $usuario, $senha) {
        $usuario = trim($conexao->escape_string($usuario));

        $sql       = "SELECT * FROM adm WHERE usuario = '$usuario'";
        $resultado = $conexao->query($sql);

        if ($resultado->num_rows == 0) {
            return false; // usuário não existe
        }

        $adm = $resultado->fetch_assoc();

        // Compara a senha digitada com o hash salvo no banco
        if (password_verify($senha, $adm['senha'])) {
            return true;
        }

        return false;
    }
}