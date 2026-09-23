<?php

require_once 'conexao.php';
require_once 'funcoes_crud.php';




$nome = $_POST['variavel'];
funIns($conn, $nome);
header("Location: index.php");
exit;

