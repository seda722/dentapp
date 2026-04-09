<?php include 'header.php'; ?>

<style>
    .report-card { border-radius: 30px; border: none; overflow: hidden; }
    .report-header { background: linear-gradient(135deg, #0d6efd 0%, #003d99 100%); color: white; padding: 40px; }
    .diagnosis-item { border-left: 4px solid #0d6efd; background: #f8f9fa; padding: 15px; margin-bottom: 15px; border-radius: 0 10px 10px 0; }
    .doctor-note { font-style: italic; color: #555; border: 1px dashed #ccc; padding: 20px; border-radius: 15px; }
    .xray-thumb { border-radius: 15px; cursor: pointer; transition: 0.3s; }
    .xray-thumb:hover { transform: scale(1.02); }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card report-card shadow-lg">
                <div class="report-header text-center">
                    <h2 class="fw-bold mb-0">Dijital Teşhis Raporu</h2>
                    <p class="opacity-75">Rapor No: #DX-<?php echo rand(1000,9999); ?> | Tarih: <?php echo date('d.m.Y'); ?></p>
                </div>

                <div class="card-body p-4 p-md-5">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h6 class="text-uppercase text-muted small fw-bold">Hasta Bilgileri</h6>
                            <h5 class="fw-bold">Ahmet Yılmaz</h5>
                            <p class="text-muted">Başvuru Şikayeti: Sol alt çenede hassasiyet ve estetik kaygı.</p>
                        </div>
                        <div class="col-md-6 mb-4 text-md-end">
                            <h6 class="text-uppercase text-muted small fw-bold">Sorumlu Hekim</h6>
                            <h5 class="fw-bold text-primary">Dt. Teoman Bozkurt</h5>
                            <p class="text-muted">Endodonti ve Restoratif Uzmanı</p>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="row align-items-center">
                        <div class="col-md-5 mb-4">
                            <h5 class="fw-bold mb-3"><i class="bi bi-camera"></i> Röntgen Analizi</h5>
                            <img src="röntgen.png" class="img-fluid xray-thumb shadow-sm" alt="Röntgen">
                            <p class="text-center small text-muted mt-2">Yüklediğiniz Panoramik Röntgen</p>
                        </div>
                        <div class="col-md-7 mb-4">
                            <h5 class="fw-bold mb-3 text-primary"><i class="bi bi-clipboard2-pulse"></i> Hekim Tespitleri</h5>
                            <div class="diagnosis-item">
                                <strong>18 Numaralı Diş:</strong> Derin dentin çürüğü gözlemlendi. Kanal tedavisine gerek kalmadan dolgu ile kurtarılabilir.
                            </div>
                            <div class="diagnosis-item">
                                <strong>24-25 Arası:</strong> Hafif diş eti çekilmesi mevcut. Profesyonel temizlik önerilir.
                            </div>
                            <div class="diagnosis-item">
                                <strong>Genel Estetik:</strong> Gülüş hattınız lamine kaplama (veneer) için oldukça uygun.
                            </div>
                        </div>
                    </div>

                    <div class="doctor-note mb-4 bg-light">
                        <h6 class="fw-bold"><i class="bi bi-chat-left-quote-fill text-primary"></i> Hekimden Not:</h6>
                        "Ahmet Bey, röntgeninizi inceledim. Özellikle sol alt bölgedeki hassasiyetin kaynağını tespit ettik. Gecikmeden yapılacak küçük bir müdahale, ileride daha maliyetli işlemlerin önüne geçecektir. Sizin için hazırladığımız tedavi planını aşağıda görebilirsiniz."
                    </div>

                    <div class="table-responsive mb-5">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Önerilen İşlem</th>
                                    <th>Adet</th>
                                    <th class="text-end">Tahmini Ücret</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Kompozit Dolgu (Estetik)</td>
                                    <td>1</td>
                                    <td class="text-end fw-bold">₺1.500</td>
                                </tr>
                                <tr>
                                    <td>Detaylı Diş Temizliği & Polisaj</td>
                                    <td>1</td>
                                    <td class="text-end fw-bold">₺1.200</td>
                                </tr>
                                <tr class="table-primary">
                                    <td colspan="2" class="fw-bold">TOPLAM TAHMİNİ TUTAR</td>
                                    <td class="text-end fw-bold fs-5 text-primary">₺2.700</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <a href="register.php?plan=ready" class="btn btn-primary w-100 py-3 fw-bold rounded-pill">Bu Planı Onayla ve Randevu Al</a>
                        </div>
                        <div class="col-md-6">
                            <button class="btn btn-outline-secondary w-100 py-3 fw-bold rounded-pill" onclick="window.print()">
                                <i class="bi bi-printer"></i> Raporu PDF Olarak İndir
                            </button>
                        </div>
                    </div>

                </div>
            </div>
            
            <p class="text-center mt-4 text-muted small">
                * Bu rapor dijital bir ön teşhistir. Kesin tedavi planı klinik muayene sonrası netleşecektir.
            </p>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>