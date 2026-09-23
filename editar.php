<?php
require_once 'conexao.php';
$id = $_GET['id'];

$stmt = $conn->prepare("SELECT * FROM texto WHERE id = :id");
$stmt->bindParam(":id", $id);
$stmt->execute();

$resultado = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <title>Editar</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <form action="update.php" method="POST">
        <input type="text" name="var" value="<?php echo $resultado['texto']; ?>">
        <input type="hidden" name="id" value="<?php echo $resultado['id']; ?>">
        <button type="submit">Salvar</button>
    </form>
    <a href="index.php">Voltar</a>

</body>

</html>