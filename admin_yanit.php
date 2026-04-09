<?php
include "../db.php";

$id = (int)$_GET['id'];

if ($_POST) {
    $yanit = $_POST['yanit'];

    $stmt = $conn->prepare("UPDATE yorumlar SET admin_yanit=? WHERE id=?");
    $stmt->bind_param("si", $yanit, $id);
    $stmt->execute();

    header("Location: yorumlar.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Admin Yanıtı</title>
</head>
<body>

<h2>Admin Yanıtı Yaz</h2>

<form method="POST">
    <textarea name="yanit" rows="4" required></textarea><br><br>
    <button type="submit">Gönder</button>
</form>

</body>
</html>
