<?php

/**
 * @var string $tittle
 */
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle); ?></title>
    <?= $this->include('layout/header_head'); ?>
</head>

<body class="fixed-left">
    <div id="wrapper">
        <?= $this->include('layout/sidebar_left'); ?>
        <div class="content-page">
            <div class="content">
                <?= $this->include('layout/header'); ?>
                <div class="page-content-wrapper">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="page-title-box">
                                    <h4 class="page-title">Detail User</h4>
                                </div>
                            </div>
                        </div>
                        <?php if (session()->getFlashdata('error')) : ?>
                            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div>
                        <?php endif; ?>
                        <div class="card">
                            <div class="card-body">
                                <dl class="row mb-0">
                                    <dt class="col-sm-3">Username</dt>
                                    <dd class="col-sm-9"><?= esc($user['USERNAME'] ?? ''); ?></dd>
                                    <dt class="col-sm-3">Nama Lengkap</dt>
                                    <dd class="col-sm-9"><?= esc($user['NAMA_LOGIN'] ?? ''); ?></dd>
                                    <dt class="col-sm-3">Alamat</dt>
                                    <dd class="col-sm-9"><?= esc($user['ALAMAT_LOGIN'] ?? ''); ?></dd>
                                    <dt class="col-sm-3">Level</dt>
                                    <dd class="col-sm-9"><?= esc($user['LEVEL'] ?? ''); ?></dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <footer class="footer"><?= $this->include('layout/footerc'); ?></footer>
        </div>
    </div>
    <?= $this->include('layout/footer_js'); ?>
</body>

</html>