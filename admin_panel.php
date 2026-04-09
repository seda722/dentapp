<?php
session_start();
include 'db.php'; // Veritabanı bağlantısı dahil edildi (mysqli bağlantısı -> $conn)

// --- GÜNCELLEME GEREKLİ ---
// ⭐ BURAYI KENDİ ADMİN E-POSTANIZLA DEĞİŞTİRİN
$admin_email = "sedayaman2815@gmail.com"; 

// --- Giriş kontrolü ---
if (!isset($_SESSION['kullanici_id']) || ($_SESSION['rol'] ?? '') !== 'ADMIN') {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['kullanici_id']; 

// --- Basit helper: güvenli yönlendirme ---
function redirect_back($msg = null, $id = null) {
    $url = basename($_SERVER['PHP_SELF']);
    if ($id) {
        $url .= "?action=detail_message&id=" . $id;
    }
    
    if ($msg) {
        // Güvenli mesaj gösterme ve yönlendirme
        echo "<script>alert(" . json_encode($msg) . "); window.location='" . $url . "';</script>";
    } else {
        header("Location: " . $url);
    }
    exit;
}

// --- POST Handler: YANIT GÖNDERME İŞLEMİ (E-POSTA GÖNDERİMİ İLE) ---
// ---------- GÜNCEL, STABİL SÜRÜM (hazırda kullanılan $conn ile uyumlu) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reply'])) {
    $mesaj_id = (int)($_POST['mesaj_id'] ?? 0);
    $yanit_metni = trim($_POST['yanit_metni'] ?? '');

    if ($mesaj_id <= 0 || $yanit_metni === '') {
        redirect_back("Yanıt metni boş olamaz.", $mesaj_id ?: null);
    }

    // 1. Orijinal mesaj detaylarını (alıcının e-postasını) çek
    $fetch_email_stmt = $conn->prepare("SELECT email, adsoyad FROM iletisim WHERE id = ?");
    if (!$fetch_email_stmt) {
        redirect_back("Veritabanı hatası: hazırlama başarısız.", $mesaj_id);
    }
    $fetch_email_stmt->bind_param("i", $mesaj_id);
    $fetch_email_stmt->execute();
    $original_result = $fetch_email_stmt->get_result();
    $original_message = $original_result ? $original_result->fetch_assoc() : null;
    $fetch_email_stmt->close();

    if (!$original_message) {
        redirect_back("Orijinal mesaj bulunamadı.", $mesaj_id);
    }

    $recipient_email = $original_message['email'];
    $recipient_name = $original_message['adsoyad'];

    // 2. Yanıtı veritabanına kaydet
    $stmt = $conn->prepare("INSERT INTO iletisim_yanitlari (mesaj_id, admin_id, yanit_metni) VALUES (?, ?, ?)");
    if (!$stmt) {
        redirect_back("Veritabanı hatası: yanıt kaydetme hazırlanamadı. Error: " . $conn->error, $mesaj_id);
    }
    $stmt->bind_param("iis", $mesaj_id, $admin_id, $yanit_metni);
    
    if (!$stmt->execute()) {
        $stmt->close();
        redirect_back("Yanıt veritabanına kaydedilirken hata oluştu: " . $conn->error, $mesaj_id);
    }
    $stmt->close();

    // --- E-POSTA GÖNDERİM KISMI ---
    // Basit mail() kullanılıyor. Sunucuda mail servisi yoksa PHPMailer + SMTP önerilir.
    $email_subject = "RE: DentApp İletişim Mesajınıza Cevap";
    // Mail içeriğini düz metin olarak hazırladım (HTML istersen söyle, HTML ile gönderelim).
    $email_body = "Merhaba " . htmlspecialchars($recipient_name) . ",\n\n" . 
                  "DentApp Yönetim Ekibinden Mesajınıza Yanıt:\n\n" . 
                  "--------------------------------------\n" .
                  $yanit_metni . "\n" .
                  "--------------------------------------\n\n" .
                  "Saygılarımızla,\n" . htmlspecialchars($_SESSION['adsoyad']);

    $headers = "From: DentApp Yönetimi <" . $admin_email . ">\r\n";
    $headers .= "Reply-To: " . $admin_email . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    $mail_success = false;
    // Basit doğrulama: geçerli e-posta formunda mı?
    if (filter_var($recipient_email, FILTER_VALIDATE_EMAIL)) {
        $mail_success = mail($recipient_email, $email_subject, $email_body, $headers);
    }

    // 3. Mesajın durumunu "Yanıtlandı" olarak güncelle
    $upd = $conn->prepare("UPDATE iletisim SET durum = 'Yanıtlandı' WHERE id = ?");
    if ($upd) {
        $upd->bind_param("i", $mesaj_id);
        $upd->execute();
        $upd->close();
    } else {
        // Durum güncelleme başarısızsa kaydet, ama kullanıcıyı e-posta/yanıt durumundan haberdar et
        // (Bu hata kritik değil; yine de bildirimle devam ediyoruz.)
    }

    $mesaj = "Yanıt veritabanına kaydedildi";
    if (!$mail_success) {
        $mesaj .= " ANCAK E-POSTA GÖNDERİMİ BAŞARISIZ OLDU. Sunucu mail ayarlarını kontrol edin.";
    } else {
        $mesaj .= " ve e-posta başarıyla gönderildi!";
    }

    redirect_back($mesaj, $mesaj_id);
}
// /* -------- ADMIN RANDEVU ONAY / RED -------- */
if (isset($_POST['randevu_action'], $_POST['randevu_id'])) {
    $rid = (int)$_POST['randevu_id'];
    $action = $_POST['randevu_action'];

    if ($action === 'admin_onay') {
        $durum = 'Admin Onayladı';
    } elseif ($action === 'admin_red') {
        $durum = 'Admin Reddetti';
    }

    $stmt = $conn->prepare("UPDATE randevular SET durum=? WHERE id=?");
    $stmt->bind_param("si", $durum, $rid);
    $stmt->execute();
    $stmt->close();

    redirect_back("Randevu durumu güncellendi.");
}


// --- GET Handler: Aksiyonlar (Okundu/Silme) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = (int) $_GET['id'];

    if ($action === 'message_okundu') {
        $stmt = $conn->prepare("UPDATE iletisim SET durum = 'okundu' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        redirect_back("Mesaj okundu olarak işaretlendi.");
    }

    if ($action === 'delete_message') {
        // Önce yanıtları sil
        $conn->query("DELETE FROM iletisim_yanitlari WHERE mesaj_id = " . $id);
        // Ardından mesajı sil
        $stmt = $conn->prepare("DELETE FROM iletisim WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        redirect_back("Mesaj silindi.");
    }
}

// --- Veri çekme (listeler) ---
$doktorlar = $conn->query("SELECT * FROM kullanicilar WHERE rol='DOKTOR'");
$hastalar  = $conn->query("SELECT * FROM kullanicilar WHERE rol='HASTA'");
$randevular = $conn->query("
    SELECT r.id, r.tarih_saat, r.durum, 
           h.adsoyad AS hasta, d.adsoyad AS doktor
    FROM randevular r
    LEFT JOIN kullanicilar h ON r.hasta_id = h.id
    LEFT JOIN kullanicilar d ON r.doktor_id = d.id
    ORDER BY r.tarih_saat DESC
");
$iletisim = $conn->query("SELECT * FROM iletisim ORDER BY id DESC");


// --- Mesaj Detayını Çekme, Otomatik Okundu İşaretleme ve Yanıtları Çekme ---
$detayMesaj = null;
$mesajYanitlari = null;
if (isset($_GET['action']) && $_GET['action'] === 'detail_message' && isset($_GET['id'])) {
    $mid = (int)$_GET['id'];
    $stmt = $conn->prepare("SELECT * FROM iletisim WHERE id = ?");
    $stmt->bind_param("i", $mid);
    $stmt->execute();
    $res = $stmt->get_result();
    $detayMesaj = $res->fetch_assoc();
    $stmt->close();

    // Otomatik Okundu İşaretleme
    if ($detayMesaj && (($detayMesaj['durum'] ?? 'okunmadi') === 'okunmadi')) {
        $u = $conn->prepare("UPDATE iletisim SET durum='okundu' WHERE id = ?");
        $u->bind_param("i", $mid);
        $u->execute();
        $u->close();
        $detayMesaj['durum'] = 'okundu'; 
    }
    
    // Mesajın yanıtlarını çek
    $yanit_sorgu = $conn->prepare("
        SELECT iy.yanit_metni, iy.tarih, k.adsoyad AS admin_ad
        FROM iletisim_yanitlari iy
        JOIN kullanicilar k ON iy.admin_id = k.id
        WHERE iy.mesaj_id = ?
        ORDER BY iy.tarih DESC
    ");
    $yanit_sorgu->bind_param("i", $mid);
    $yanit_sorgu->execute();
    $mesajYanitlari = $yanit_sorgu->get_result();
    $yanit_sorgu->close();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>DentApp | Admin Paneli</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f8f9fa; font-family: 'Segoe UI', sans-serif; }
.navbar { background-color: #0077b6; }
.navbar-brand { color: #fff !important; font-weight: 600; }
.card { border-radius: 16px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
.table thead { background-color: #0077b6; color: white; }
.badge { font-size: 0.9em; }
.badge-ok { background:#198754; color:#fff; } 
.badge-new { background:#dc3545; color:#fff; }
.badge-replied { background:#ffc107; color:#000; } 

.reply-box { border-left: 5px solid #0077b6; padding-left: 15px; margin-top: 15px; background: #e9f7ff; border-radius: 5px; }
.reply-header { font-size: 0.8em; color: #555; display: block; margin-bottom: 5px;}
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">🦷 DentApp Yönetim Paneli</a>
        <div class="d-flex">
            <span class="text-white me-3">Hoş geldiniz, <?php echo htmlspecialchars($_SESSION['adsoyad']); ?></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm">Çıkış Yap</a>
        </div>
    </div>
</nav>

<div class="container my-4">

    <?php if ($detayMesaj): ?>
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="mb-2">📩 Mesaj Detayı (ID: <?= $detayMesaj['id'] ?>)</h5>
                <p><strong>Gönderen:</strong> <?= htmlspecialchars($detayMesaj['adsoyad']) ?></p>
                <p><strong>E-posta:</strong> <?= htmlspecialchars($detayMesaj['email']) ?></p>
                <p><strong>Tarih:</strong> <?= htmlspecialchars($detayMesaj['tarih']) ?></p>
                <hr>
                <h6>Orijinal Mesaj:</h6>
                <p class="alert alert-light"><?= nl2br(htmlspecialchars($detayMesaj['mesaj'])) ?></p>

                <?php if ($mesajYanitlari && $mesajYanitlari->num_rows > 0): ?>
                    <h6 class="mt-4">💬 Daha Önceki Yanıtlar:</h6>
                    <?php while ($yanit = $mesajYanitlari->fetch_assoc()): ?>
                        <div class="reply-box mb-2 p-2">
                            <span class="reply-header">Yanıtlayan: <strong><?= htmlspecialchars($yanit['admin_ad']) ?></strong> | Tarih: <?= htmlspecialchars($yanit['tarih']) ?></span>
                            <p class="mb-0 small"><?= nl2br(htmlspecialchars($yanit['yanit_metni'])) ?></p>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>

                <hr class="mt-4">

                <h6 class="mb-3">👉 Yanıt Gönder (E-posta ile iletilecek)</h6>
                <form action="<?= basename($_SERVER['PHP_SELF']) ?>?action=detail_message&id=<?= $detayMesaj['id'] ?>" method="POST">
                    <input type="hidden" name="mesaj_id" value="<?= $detayMesaj['id'] ?>">
                    <div class="mb-3">
                        <textarea name="yanit_metni" class="form-control" rows="4" placeholder="Yanıtınızı buraya yazın..." required></textarea>
                    </div>
                    <button type="submit" name="send_reply" class="btn btn-primary me-2">Yanıtı Gönder ve E-posta Yolla</button>
                    <a href="<?= basename($_SERVER['PHP_SELF']) ?>" class="btn btn-secondary">Geri</a>
                </form>

            </div>
        </div>
        <hr>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="mb-3">👩‍⚕️ Doktorlar</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>ID</th><th>Ad Soyad</th><th>Uzmanlık</th><th>E-posta</th><th>Telefon</th></tr></thead>
                    <tbody>
                        <?php if ($doktorlar) { $doktorlar->data_seek(0); while ($d = $doktorlar->fetch_assoc()): ?>
                            <tr>
                                <td><?= $d['id'] ?></td>
                                <td><?= htmlspecialchars($d['adsoyad']) ?></td>
                                <td><?= htmlspecialchars($d['uzmanlik'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($d['eposta'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($d['telefon'] ?? '-') ?></td>
                            </tr>
                        <?php endwhile; } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="mb-3">🧑‍🤝‍🧑 Hastalar</h5>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>ID</th><th>Ad Soyad</th><th>E-posta</th><th>Telefon</th></tr></thead>
                    <tbody>
                        <?php if ($hastalar) { $hastalar->data_seek(0); while ($h = $hastalar->fetch_assoc()): ?>
                            <tr>
                                <td><?= $h['id'] ?></td>
                                <td><?= htmlspecialchars($h['adsoyad']) ?></td>
                                <td><?= htmlspecialchars($h['eposta'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($h['telefon'] ?? '-') ?></td>
                            </tr>
                        <?php endwhile; } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="mb-3">📅 Randevular</h5>
            
            <div class="table-responsive">
                <th>İşlem</th>
                <table class="table table-bordered align-middle">
                    <thead><tr><th>ID</th><th>Hasta</th><th>Doktor</th><th>Tarih / Saat</th><th>Durum</th></tr></thead>
                    <tbody>
                        
                        <?php if ($randevular) { $randevular->data_seek(0); while ($r = $randevular->fetch_assoc()): ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td><?= htmlspecialchars($r['hasta'] ?? '—') ?></td>
                                <td><?= htmlspecialchars($r['doktor'] ?? '—') ?></td>
                                <td><?= date("d-m-Y H:i", strtotime($r['tarih_saat'] ?? 'now')) ?></td>
                                <td>
                                    <span class="badge bg-<?php 
                                        echo ($r['durum'] == 'Onaylandı' ? 'success' :
                                             ($r['durum'] == 'İptal' ? 'danger' : 'warning'));
                                    ?>">
                                        <?= htmlspecialchars($r['durum']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-5">
        <div class="card-body">
            <h5 class="mb-3">📨 İletişim Mesajları</h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ad Soyad</th>
                            <th>E-posta</th>
                            <th>Mesaj (Önizleme)</th>
                            <th>Durum</th>
                            <th>Tarih</th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($iletisim) { $iletisim->data_seek(0); while ($i = $iletisim->fetch_assoc()): ?>
                            <tr>
                                <td><?= $i['id'] ?></td>
                                <td><?= htmlspecialchars($i['adsoyad']) ?></td>
                                <td><?= htmlspecialchars($i['email']) ?></td>
                                <td style="max-width:350px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($i['mesaj']) ?></td>
                                <td>
                                    <?php 
                                        $durum = $i['durum'] ?? 'okunmadi';
                                        if ($durum === 'okundu') $badge = 'badge-ok';
                                        elseif ($durum === 'Yanıtlandı') $badge = 'badge-replied';
                                        else $badge = 'badge-new';
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= htmlspecialchars($durum) ?></span>
                                </td>
                                <td><?= htmlspecialchars($i['tarih']) ?></td>
                                <td>
                                    <a class="btn btn-sm btn-primary text-white" href="<?= basename($_SERVER['PHP_SELF']) ?>?action=detail_message&id=<?= $i['id'] ?>">Yanıtla / Detay</a>
                                    <a class="btn btn-sm btn-danger" href="<?= basename($_SERVER['PHP_SELF']) ?>?action=delete_message&id=<?= $i['id'] ?>" onclick="return confirm('Mesajı silmek istediğinize emin misiniz?')">Sil</a>
                                </td>
                            </tr>
                        <?php endwhile; } ?>
                        <?php if (!$iletisim || $iletisim->num_rows === 0): ?>
                            <tr><td colspan="7" class="text-center small-muted">Henüz gelen mesaj yok.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
