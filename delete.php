<?php
require_once 'conexao.php';
require_once 'funcoes_crud.php';

$id = $_GET['id'];

funDel($conn, $id);
header("Location: index.php");
exit;
