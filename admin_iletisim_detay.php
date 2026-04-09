<?php
include 'db.php';

$id = $_GET['id'];
$mesaj = $conn->query("SELECT * FROM iletisim WHERE id=$id")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Mesaj Detayı</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
  <div class="card p-4 shadow">
    <h3>📩 Mesaj Detayı</h3>
    <p><strong>Ad Soyad:</strong> <?= htmlspecialchars($mesaj['adsoyad']) ?></p>
    <p><strong>E-posta:</strong> <?= htmlspecialchars($mesaj['email']) ?></p>
    <p><strong>Tarih:</strong> <?= $mesaj['tarih'] ?></p>
    <p><strong>Mesaj:</strong><br><?= nl2br(htmlspecialchars($mesaj['mesaj'])) ?></p>
    <a href="admin_panel.php" class="btn btn-secondary">Geri Dön</a>
  </div>
</div>

</body>
</html>
