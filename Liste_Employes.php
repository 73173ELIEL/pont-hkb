<?php
require 'session.php';

if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

// Suppression
if (isset($_POST['supprimer'])) {
    $code = $_POST['code_Employe'];
    $sel = $cnx->prepare("SELECT photo_Employe FROM employes WHERE code_Employe = ?");
    $sel->execute([$code]);
    $emp = $sel->fetch();
    if ($emp && !empty($emp['photo_Employe'])) {
        $chemin = "uploads/" . $emp['photo_Employe'];
        if (file_exists($chemin)) unlink($chemin);
    }
    $cnx->prepare("DELETE FROM employes WHERE code_Employe = ?")->execute([$code]);
    header('Location: Liste_Employes.php?msg=supprime');
    exit;
}

$employes = $cnx->query("SELECT * FROM employes ORDER BY nom_prenom_Employe ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employés — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('employes'); ?>

    <main class="main-content">
        <header class="topbar">
            <h1><i class="fa fa-users" style="margin-right:10px;color:#0d6efd;"></i>Gestion des employés</h1>
            <a href="Ajout_Employe.php" class="btn-primary">
                <i class="fa fa-user-plus"></i> Ajouter un employé
            </a>
        </header>

        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'supprime'): ?>
        <div class="alert alert-succes">
            <i class="fa fa-check-circle"></i> Employé supprimé avec succès.
        </div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'ajoute'): ?>
        <div class="alert alert-succes">
            <i class="fa fa-check-circle"></i> Employé ajouté avec succès.
        </div>
        <?php endif; ?>

        <div class="employee-grid">
        <?php if (!empty($employes)): ?>
            <?php foreach ($employes as $emp): ?>
            <div class="employee-card">
                <img
                    src="uploads/<?= htmlspecialchars($emp['photo_Employe']) ?>"
                    alt="Photo de <?= htmlspecialchars($emp['nom_prenom_Employe']) ?>"
                    onerror="this.src='https://ui-avatars.com/api/?name=<?= urlencode($emp['nom_prenom_Employe']) ?>&background=0d6efd&color=fff&size=110'"
                />
                <h3><?= htmlspecialchars($emp['nom_prenom_Employe']) ?></h3>
                <p><i class="fa fa-id-badge" style="color:#0d6efd;margin-right:4px;"></i><?= htmlspecialchars($emp['code_Employe']) ?></p>
                <p><i class="fa fa-phone" style="color:#16c784;margin-right:4px;"></i><?= htmlspecialchars($emp['contact_Employe']) ?></p>

                <form method="POST" style="margin-top:15px;"
                    onsubmit="return confirm('Confirmer la suppression de cet employé ?');">
                    <input type="hidden" name="code_Employe" value="<?= $emp['code_Employe'] ?>">
                    <button type="submit" name="supprimer"
                        style="width:100%;background:#ef4444;border:none;color:white;padding:10px;border-radius:10px;cursor:pointer;font-weight:600;transition:.3s;"
                        onmouseover="this.style.background='#dc2626'"
                        onmouseout="this.style.background='#ef4444'">
                        <i class="fa fa-trash"></i> Supprimer
                    </button>
                </form>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="padding:20px;color:#9ca3af;">Aucun employé enregistré.</p>
        <?php endif; ?>
        </div>
    </main>
</div>
</body>
</html>