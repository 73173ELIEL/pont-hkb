<?php
require 'session.php';

if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

if (isset($_POST['update_statut'])) {
    $req = $cnx->prepare("UPDATE guichets SET statut_Guichet = ? WHERE code_Guichet = ?");
    $req->execute([$_POST['statut_Guichet'], $_POST['code_Guichet']]);
}

$guichets = $cnx->query("SELECT * FROM guichets ORDER BY code_Guichet ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Guichets — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .badge-actif   { background:#ecfdf5;color:#065f46;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:600; }
        .badge-inactif { background:#fef2f2;color:#991b1b;padding:5px 12px;border-radius:20px;font-size:13px;font-weight:600; }
        .radio-toggle  { display:flex;gap:10px;align-items:center; }
        .radio-toggle label { cursor:pointer;font-size:14px; }
    </style>
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('guichets'); ?>

    <main class="main-content">
        <header class="topbar">
            <h1><i class="fa fa-building" style="margin-right:10px;color:#0d6efd;"></i>Gestion des guichets</h1>
            <div class="profile-box">
                <i class="fa fa-user-shield" style="color:#0d6efd;"></i>
                <span><?= htmlspecialchars($nom_user) ?></span>
            </div>
        </header>

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Emplacement</th>
                        <th>Caméra</th>
                        <th>Service</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($guichets as $g): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($g['code_Guichet']) ?></strong></td>
                    <td><?= htmlspecialchars($g['emplacement_Guichet']) ?></td>
                    <td><i class="fa fa-camera" style="color:#6b7280;margin-right:4px;"></i><?= htmlspecialchars($g['numero_Camera_Guichet']) ?></td>
                    <td><?= htmlspecialchars($g['service_Guichet']) ?></td>
                    <td>
                        <?php if ($g['statut_Guichet'] === 'actif'): ?>
                            <span class="badge-actif"><i class="fa fa-circle" style="font-size:8px;margin-right:4px;"></i>Actif</span>
                        <?php else: ?>
                            <span class="badge-inactif"><i class="fa fa-circle" style="font-size:8px;margin-right:4px;"></i>Inactif</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <form method="POST" class="radio-toggle">
                            <input type="hidden" name="code_Guichet" value="<?= $g['code_Guichet'] ?>">
                            <input type="hidden" name="update_statut" value="1">
                            <label>
                                <input type="radio" name="statut_Guichet" value="actif"
                                    <?= $g['statut_Guichet'] === 'actif' ? 'checked' : '' ?>
                                    onchange="this.form.submit()">
                                Actif
                            </label>
                            <label>
                                <input type="radio" name="statut_Guichet" value="inactif"
                                    <?= $g['statut_Guichet'] === 'inactif' ? 'checked' : '' ?>
                                    onchange="this.form.submit()">
                                Inactif
                            </label>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($guichets)): ?>
                <tr><td colspan="6" style="text-align:center;color:#9ca3af;">Aucun guichet trouvé</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>