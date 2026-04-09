<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Basit güvenlik: yalnızca POST isteği
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Ham gövdeyi okuyup JSON parse et
$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!$data || !isset($data['soru'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Geçersiz istek']);
    exit;
}

$soru = trim($data['soru']);
$soru_lower = mb_strtolower($soru, 'UTF-8');

// Basit anahtar-kelime tabanlı cevaplar
$cevap = '';
$quick = [];

if (strpos($soru_lower, 'doktor') !== false || strpos($soru_lower, 'uzman') !== false) {
    $cevap = "Doktor kaydı için 'Rol' kısmından DOKTOR seçin, ardından uzmanlığınızı (örn. Diş Hekimi) net yazın. Telefon numarası eklenmesi hastaların iletişim kurmasını kolaylaştırır. İstersen ben formu sizin için doldururken hangi alanlara dikkat edileceğini de söyleyebilirim.";
    $quick = ['Uzmanlık nasıl yazılır?', 'Doktor için gerekli belgeler', 'Hasta profili nasıl görüntülenir'];
} elseif (strpos($soru_lower, 'şifre') !== false) {
    $cevap = "Güçlü bir şifre için en az 8 karakter, büyük harf, küçük harf ve en az bir sayı veya sembol kullanın. Tekrar kullanmaktan kaçının. Örnek: 'Denta2025!'.";
    $quick = ['Şifre örneği', 'Şifre sıfırlama nasıl yapılır?'];
} elseif (strpos($soru_lower, 'randevu') !== false) {
    $cevap = "Randevu almak için kayıt olup giriş yaptıktan sonra 'Randevular' bölümüne gidin; uygun doktoru seçip gün/saat seçebilirsiniz. Yardım ister misiniz, size adım adım kılavuz hazırlayayım?";
    $quick = ['Randevu adımları', 'Randevu iptal nasıl yapılır?'];
} elseif (strpos($soru_lower, 'eposta') !== false || strpos($soru_lower, 'email') !== false) {
    $cevap = "E-posta adresinizi doğru yazdığınızdan emin olun. Hesap doğrulaması veya şifre sıfırlama e-postaları buraya gönderilir. Kayıt olurken zaten kullanımda olduğuna dair bir uyarı alırsanız farklı bir e-posta deneyin.";
    $quick = ['E-posta doğrulama e-postası gelmedi', 'E-posta değiştirme'];
} else {
    // Genel fallback. Burayı gerçek bir LLM çağrısı ile değiştir.
    $cevap = "Bu konuda şöyle yardımcı olabilirim: form doldurma, doktor kaydı, şifre önerileri ve randevu süreçleri. Sorunu daha ayrıntılı yazarsan adım adım yardımcı olurum.";
    $quick = ['Formda hata alıyorum', 'Hesap doğrulama', 'Randevu nasıl alınır?'];
}

// Basit cevap oluştur
$response = [
    'cevap' => $cevap,
    'quick' => $quick
];

echo json_encode($response, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
exit;

/*
    TODO: Gerçek LLM entegrasyonu (örnek)
    ------------------------------------
    // 1) Güvenlik: API anahtarını doğrudan kodda tutma. .env veya sunucu değişkenine koy.
    // 2) OpenAI örneği (php curl):
    $openai_key = getenv('OPENAI_API_KEY');
    $payload = [
        'model' => 'gpt-4o-mini', // örnek
        'messages' => [
            ['role'=>'system','content'=>'Sen DentApp iç yardım asistanısın. Kısa cevap ver.'],
            ['role'=>'user','content'=>$soru]
        ],
        'max_tokens' => 300
    ];
    // curl ile OpenAI'ye POST at, sonra $resp içindeki text'i $cevap yap.
*/
