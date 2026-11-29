<?php
require_once 'includes/baslangic.php';

yetki_kontrol(['admin']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $islem = $_POST['islem'] ?? '';

    if ($islem == 'okundu') {
        sorgu("UPDATE iletisim_mesajlari SET okundu = 1 WHERE id = ?", [$id]);
        mesaj_ekle('basari', 'Mesaj okundu olarak işaretlendi.');
    } elseif ($islem == 'sil') {
        sorgu("DELETE FROM iletisim_mesajlari WHERE id = ?", [$id]);
        mesaj_ekle('basari', 'Mesaj silindi.');
    }
    yonlendir('mesajlar.php' . (isset($_GET['tumu']) ? '?tumu=1' : ''));
}

// Varsayılan olarak yalnızca okunmamış mesajlar listelenir
$tumu = isset($_GET['tumu']);
$sql = "SELECT * FROM iletisim_mesajlari";
if (!$tumu) {
    $sql .= " WHERE okundu = 0";
}
$mesajlar = satirlar_getir($sql . " ORDER BY tarih DESC");

$sayfa_basligi = 'Mesajlar';
$aktif_sayfa = 'mesajlar';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>İletişim Mesajları</h1>
        <p>Ziyaretçilerin iletişim formundan gönderdiği mesajlar.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde" style="max-width:900px">
    <?php mesajlari_goster(); ?>

    <nav class="sekmeler">
        <a href="mesajlar.php" class="<?= !$tumu ? 'aktif' : '' ?>">Okunmamış</a>
        <a href="mesajlar.php?tumu=1" class="<?= $tumu ? 'aktif' : '' ?>">Tüm mesajlar</a>
    </nav>

    <?php if (count($mesajlar) == 0): ?>
        <div class="kart bos-durum"><?= ikon('mesaj', 36) ?><p>Gösterilecek mesaj yok.</p></div>
    <?php endif; ?>

    <?php foreach ($mesajlar as $m): ?>
        <div class="kart mesaj-karti bosluk-alt <?= $m['okundu'] ? '' : 'okunmamis' ?>">
            <div class="kart-baslik">
                <div>
                    <strong><?= e($m['ad_soyad']) ?></strong>
                    <span class="kucuk-bilgi" style="display:inline-flex;margin-left:8px">
                        <span><?= ikon('posta', 14) ?> <a href="mailto:<?= e($m['eposta']) ?>"><?= e($m['eposta']) ?></a></span>
                        <span><?= ikon('saat', 14) ?> <?= tarih_tr($m['tarih']) ?></span>
                    </span>
                </div>
                <span class="etiket etiket-yolda"><?= e($m['konu']) ?></span>
            </div>
            <p><?= e($m['mesaj']) ?></p>
            <div class="islemler">
                <?php if (!$m['okundu']): ?>
                    <form method="post">
                        <input type="hidden" name="id" value="<?= $m['id'] ?>">
                        <input type="hidden" name="islem" value="okundu">
                        <button type="submit" class="buton buton-kucuk"><?= ikon('onay', 14) ?> Okundu</button>
                    </form>
                <?php endif; ?>
                <form method="post" data-onay="Mesaj silinsin mi?">
                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                    <input type="hidden" name="islem" value="sil">
                    <button type="submit" class="buton buton-gri buton-kucuk"><?= ikon('sil', 14) ?> Sil</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require 'includes/footer.php'; ?>
