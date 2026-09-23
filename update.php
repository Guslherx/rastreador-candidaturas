<?php

require_once 'conexao.php';
require_once 'funcoes_crud.php';

$nome = $_POST['var'];
$id = $_POST['id'];

funUpt($conn, $id, $nome);
header("Location: index.php");
exit;
