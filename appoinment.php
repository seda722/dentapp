<?php
// appointment.php
session_start();
include 'db.php'; // senin DB bağlantın burada olmalı (ör: $conn)

// Giriş kontrolü
if(!isset($_SESSION['hasta_id'])) {
    header("Location: login.php");
    exit;
}
$hasta_id = $_SESSION['hasta_id'];

// Doktor listesini çek (rol = 'DOKTOR' olduğunu varsayıyoruz)
$doctors = [];
$sql = "SELECT id, adsoyad, uzmanlik FROM kullanicilar WHERE rol = 'DOKTOR' ORDER BY adsoyad";
if($res = $conn->query($sql)){
    while($r = $res->fetch_assoc()){
        $doctors[] = $r;
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Randevu Oluştur | Dentech</title>

<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Flatpickr -->
<link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
<!-- Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

<style>
body { font-family: 'Poppins',sans-serif; background:#f7fbff; color:#222; }
.container { max-width:900px; }
.card { border-radius:12px; box-shadow:0 8px 30px rgba(13,38,76,0.06); }
.form-control, .form-select { border-radius:8px; }
.btn-primary { border-radius:50px; background: linear-gradient(90deg,#0077b6,#0096c7); border:none; }
.note { font-size:0.95rem; color:#5b6b7a; }
.doctor-preview { display:flex; gap:12px; align-items:center; }
.doctor-preview img { width:54px; height:54px; border-radius:8px; object-fit:cover; }
</style>
</head>
<body>

<?php include 'header.php'; // eğer header.php varsa include edin; yoksa navbar buraya eklenmeli ?>

<div class="container py-5">
  <div class="card p-4">
    <h3 class="mb-3">Randevu Oluştur</h3>
    <p class="note">Aşağıdaki formu doldurun. Seçtiğiniz tarih ve saat hekimin takvimine göre kontrol edilir.</p>

    <form id="randevuForm" action="submit_randevu.php" method="POST" class="row g-3">
      <div class="col-md-6">
        <label class="form-label">Hasta Adı</label>
        <input type="text" class="form-control" value="<?php
            // opsiyonel: hasta adını göstermek istersen db'den çek
            $hName = '';
            $q = $conn->prepare("SELECT adsoyad FROM kullanicilar WHERE id=?");
            $q->bind_param("i",$hasta_id);
            $q->execute();
            $q->bind_result($hName);
            $q->fetch();
            $q->close();
            echo htmlspecialchars($hName);
        ?>" readonly>
      </div>

      <div class="col-md-6">
        <label for="doktor_id" class="form-label">Doktor Seçiniz</label>
        <select id="doktor_id" name="doktor_id" class="form-select" required>
          <option value="">-- Doktor seçin --</option>
          <?php foreach($doctors as $d): ?>
            <option value="<?php echo $d['id']; ?>">
              <?php echo htmlspecialchars($d['adsoyad'] . ' — ' . $d['uzmanlik']); ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col-md-6">
        <label for="tarih_saat" class="form-label">Tarih & Saat</label>
        <input id="tarih_saat" name="tarih_saat" type="text" class="form-control" placeholder="Tarih ve saat seçin" required>
        <div id="slotFeedback" class="form-text text-danger" style="display:none;"></div>
      </div>

      <div class="col-md-6">
        <label for="aciklama" class="form-label">Açıklama (isteğe bağlı)</label>
        <input type="text" id="aciklama" name="aciklama" class="form-control" placeholder="Kısa not bırakın">
      </div>

      <div class="col-12">
        <div id="selectedDoctorInfo" class="p-3 rounded-3" style="background:#f1f7fb; display:none;">
          <!-- JS ile doldurulacak -->
        </div>
      </div>

      <div class="col-12 d-flex gap-2">
        <button id="submitBtn" type="submit" class="btn btn-primary">Randevu Oluştur</button>
        <a href="my_appointments.php" class="btn btn-outline-secondary">Randevularım</a>
      </div>
    </form>
  </div>
</div>

<?php include 'footer.php'; ?>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/plugins/confirmDate/confirmDate.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Flatpickr init: saat dahil, minDate = today
flatpickr("#tarih_saat", {
    enableTime: true,
    dateFormat: "Y-m-d H:i",
    minDate: new Date().fp_incr(0),
    time_24hr: true,
    minuteIncrement: 15,
    defaultHour: 10
});

const doktorSelect = document.getElementById('doktor_id');
const tarihSaatInput = document.getElementById('tarih_saat');
const slotFeedback = document.getElementById('slotFeedback');
const selectedDoctorInfo = document.getElementById('selectedDoctorInfo');
const submitBtn = document.getElementById('submitBtn');

let availabilityTimeout = null;

// Doktor seçildiğinde küçük önizleme gösterebiliriz (ad, uzmanlık)
// AJAX çağrısı: doktor bilgisi almak için istersen endpoint yazabilirsin.
// Şu an select içindeki metin kullanılıyor.
doktorSelect.addEventListener('change', () => {
  const opt = doktorSelect.options[doktorSelect.selectedIndex];
  if(opt.value) {
    selectedDoctorInfo.style.display = 'block';
    selectedDoctorInfo.innerHTML = `<div class="doctor-preview"><div><strong>${opt.text}</strong><div class="text-muted">Seçili hekim</div></div></div>`;
  } else {
    selectedDoctorInfo.style.display = 'none';
  }
  slotFeedback.style.display = 'none';
});

// Her tarih/saat seçildiğinde veya doktor değiştiğinde müsaitlik kontrolü (debounce)
function checkAvailabilityDebounced(){
  if(availabilityTimeout) clearTimeout(availabilityTimeout);
  availabilityTimeout = setTimeout(checkAvailability, 400);
}

tarihSaatInput.addEventListener('change', checkAvailabilityDebounced);
doktorSelect.addEventListener('change', checkAvailabilityDebounced);

function checkAvailability(){
  slotFeedback.style.display = 'none';
  const doktor_id = doktorSelect.value;
  const tarih_saat = tarihSaatInput.value;
  if(!doktor_id || !tarih_saat) return;

  // disable submit while checking
  submitBtn.disabled = true;
  fetch('availability_check.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({doktor_id: doktor_id, tarih_saat: tarih_saat})
  })
  .then(res => res.json())
  .then(data => {
    submitBtn.disabled = false;
    if(data.available){
      slotFeedback.style.display = 'none';
    } else {
      slotFeedback.style.display = 'block';
      slotFeedback.innerText = 'Seçtiğiniz saat dolu veya uygun değil. Lütfen başka bir tarih/saat seçin.';
    }
  })
  .catch(err => {
    submitBtn.disabled = false;
    // ağ veya sunucu hatası; yine sunucu tarafında kayıt kontrolü yapılacak
    console.error(err);
  });
}

// Form submit: yine son server-side çakışma kontrolu yapılacaktır. (availability_check sadece UX için)
document.getElementById('randevuForm').addEventListener('submit', function(e){
  // ek client-side küçük kontroller
  if(!doktorSelect.value){
    e.preventDefault();
    alert('Lütfen doktor seçiniz.');
    doktorSelect.focus();
    return;
  }
  if(!tarihSaatInput.value){
    e.preventDefault();
    alert('Lütfen tarih ve saat seçiniz.');
    tarihSaatInput.focus();
    return;
  }
  // submit devam edecek; submit_randevu.php sunucuda doğrulayıp kaydedecek
});
</script>
</body>
</html>
