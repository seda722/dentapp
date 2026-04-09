<?php
include 'db.php';

$id = $_GET['id'];

$conn->query("UPDATE iletisim SET durum='okundu' WHERE id=$id");

echo "<script>alert('Mesaj okundu olarak işaretlendi.'); window.location='admin_panel.php';</script>";
?>
