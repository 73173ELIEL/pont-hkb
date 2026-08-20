<?php
require 'session.php';

if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

$guichets = $cnx->query("SELECT * FROM guichets WHERE statut_Guichet = 'actif' ORDER BY code_Guichet ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surveillance caméras — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="cameras.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('cameras'); ?>

    <main class="main-content">
        <header class="topbar">
            <h1><i class="fa fa-camera" style="margin-right:10px;color:#0d6efd;"></i>Surveillance des caméras</h1>
            <div class="profile-box">
                <span style="background:#ecfdf5;color:#065f46;padding:6px 14px;border-radius:20px;font-size:13px;font-weight:600;">
                    <i class="fa fa-circle" style="font-size:8px;margin-right:4px;"></i>
                    <?= count($guichets) ?> caméra(s) en ligne
                </span>
            </div>
        </header>

        <div class="cameras-grid">
        <?php if (!empty($guichets)): ?>
            <?php foreach ($guichets as $guichet): ?>
            <div class="camera-card">
                <div class="camera-header">
                    <span class="camera-name">
                        <i class="fa fa-video"></i>
                        <?= htmlspecialchars($guichet['numero_Camera_Guichet']) ?>
                        — <?= htmlspecialchars($guichet['emplacement_Guichet']) ?>
                    </span>
                    <span class="camera-status en-ligne">
                        <span class="status-dot"></span> En ligne
                    </span>
                </div>

                <div class="camera-feed">
                    <video
                        id="cam-<?= htmlspecialchars($guichet['code_Guichet']) ?>"
                        autoplay muted playsinline
                        class="camera-video"
                    ></video>
                    <div class="camera-error" id="err-<?= htmlspecialchars($guichet['code_Guichet']) ?>" style="display:none;">
                        <i class="fa fa-exclamation-triangle"></i>
                        <p>Accès caméra refusé</p>
                    </div>
                    <div class="camera-overlay">
                        <span class="camera-info">
                            <?= htmlspecialchars($guichet['code_Guichet']) ?> — <?= htmlspecialchars($guichet['service_Guichet']) ?>
                        </span>
                        <span class="camera-timestamp" data-guichet="<?= $guichet['code_Guichet'] ?>">
                            <?= date('d/m/Y H:i:s') ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="cameras-empty">
                <i class="fa fa-video-slash"></i>
                <p>Aucun guichet actif pour le moment</p>
            </div>
        <?php endif; ?>
        </div>
    </main>
</div>

<script>
async function demarrerCamera() {
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
        document.querySelectorAll('.camera-video').forEach(v => { v.srcObject = stream; });
    } catch(err) {
        document.querySelectorAll('.camera-video').forEach(v => { v.style.display = 'none'; });
        document.querySelectorAll('[id^="err-"]').forEach(el => { el.style.display = 'flex'; });
    }
}
demarrerCamera();

function updateTimestamps() {
    const n = new Date();
    const f = `${String(n.getDate()).padStart(2,'0')}/${String(n.getMonth()+1).padStart(2,'0')}/${n.getFullYear()} ${String(n.getHours()).padStart(2,'0')}:${String(n.getMinutes()).padStart(2,'0')}:${String(n.getSeconds()).padStart(2,'0')}`;
    document.querySelectorAll('.camera-timestamp').forEach(el => { el.textContent = f; });
}
setInterval(updateTimestamps, 1000);
updateTimestamps();
</script>
</body>
</html>