<?php

function funDel($conn, $id)
{


    $stmt = $conn->prepare("DELETE FROM texto WHERE id = :id");
    $stmt->bindParam(":id", $id);
    $stmt->execute();
}

function funIns($conn, $nome)
{
    $stmt = $conn->prepare("INSERT INTO texto(var) VALUES(:nome)");

    $stmt->bindParam(":nome", $nome);

    $stmt->execute();
}

function funUpt($conn, $id, $nome)
{

    $stmt = $conn->prepare("UPDATE texto SET var = :nome WHERE id = :id");
    $stmt->bindParam(":nome", $nome);
    $stmt->bindParam(":id", $id);
    $stmt->execute();
}
