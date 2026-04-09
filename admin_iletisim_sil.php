<?php
include 'db.php';

$id = $_GET['id'];

$conn->query("DELETE FROM iletisim WHERE id=$id");

echo "<script>alert('Mesaj silindi.'); window.location='admin_panel.php';</script>";
?>
