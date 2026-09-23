<?php
require_once 'conexao.php';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projeto</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">
        <h1>Meu Bloco de Pensamentos</h1>

        <form action="processamento.php" method="POST">
            <div>
                <label for="ww">O que está pensando?</label>
                <input id="ww" type="text" name="variavel" placeholder="Digite aqui!" required>
            </div>
            <button type="submit">Enviar</button>
        </form>

        <div class="lista-titulo">Itens Salvos</div>

        <?php
        $stmt = $conn->prepare("SELECT * FROM texto");
        $stmt->execute();
        $resultado = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($resultado as $linha) {
            echo '<div class="item-card">' . htmlspecialchars($linha['var']) . ' <a href="delete.php?id=' . $linha['id'] . '">Apagar</a>' . ' <a href="editar.php?id=' . $linha['id'] . '">Editar</a>' . '</div>';
        }


        ?>
    </div>
</body>