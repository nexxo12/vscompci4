<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Label <?= esc($aset['KODE_ASET']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; }
        .label { width: 320px; border: 2px solid #111; padding: 12px; margin: 10px; }
        .label strong { font-size: 18px; }
    </style>
</head>
<body onload="window.print()">
    <div class="label">
        <strong><?= esc($aset['KODE_ASET']); ?></strong><br>
        <?= esc($aset['NAMA_ASET']); ?><br>
        Tgl Perolehan: <?= esc($aset['TGL_PEROLEHAN']); ?><br>
        Lokasi: <?= esc($aset['LOKASI_PENEMPATAN'] ?: '-'); ?>
    </div>
</body>
</html>
