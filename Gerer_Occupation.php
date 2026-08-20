<?php
require 'session.php';

if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

$message_succes = '';
$message_erreur = '';

if (isset($_POST['affecter'])) {
    $guichet = $_POST['code_Guichet'];
    $employe = $_POST['code_Employe'];
    $date    = $_POST['date_occupation'];
    $debut   = $_POST['heure_debut'];
    $fin     = $_POST['heure_fin'];

    // Vérifier statut guichet
    $chk = $cnx->prepare("SELECT statut_Guichet FROM guichets WHERE code_Guichet = ?");
    $chk->execute([$guichet]);
    $g = $chk->fetch();

    if ($g && strtolower($g['statut_Guichet']) === 'inactif') {
        $message_erreur = 'Ce guichet est inactif. Impossible d\'affecter un employé.';
    } else {
        // Vérifier doublon (même guichet + même date + même employé)
        $dup = $cnx->prepare("SELECT 1 FROM occuper WHERE code_Guichet=? AND code_Employe=? AND date_occupation_Guichet=?");
        $dup->execute([$guichet, $employe, $date]);
        if ($dup->fetch()) {
            $message_erreur = 'Cet employé est déjà affecté à ce guichet pour cette date.';
        } else {
            $req = $cnx->prepare("
                INSERT INTO occuper (code_Guichet, code_Employe, date_occupation_Guichet, heure_debut_occupation, heure_fin_occupation)
                VALUES (?, ?, ?, ?, ?)
            ");
            $req->execute([$guichet, $employe, $date, $debut, $fin]);

            // Activer le guichet si nécessaire
            $cnx->prepare("UPDATE guichets SET statut_Guichet='actif' WHERE code_Guichet=?")->execute([$guichet]);
            $message_succes = 'Affectation réussie et guichet activé.';
        }
    }
}

$guichets = $cnx->query("SELECT * FROM guichets ORDER BY code_Guichet ASC")->fetchAll();
$employes = $cnx->query("SELECT * FROM employes ORDER BY nom_prenom_Employe ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des occupations — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .form-card { background:white;border-radius:18px;padding:32px;box-shadow:0 10px 25px rgba(0,0,0,.08);max-width:680px; }
        .form-grid  { display:grid;grid-template-columns:repeat(2,1fr);gap:18px; }
        .form-group { display:flex;flex-direction:column; }
        .form-group.full { grid-column:span 2; }
        .form-label { margin-bottom:8px;font-weight:600;font-size:14px;color:#374151; }
        .form-input,.form-select {
            padding:12px 14px;border:1px solid #d1d5db;border-radius:10px;
            font-size:15px;outline:none;transition:.3s;
        }
        .form-input:focus,.form-select:focus { border-color:#0d6efd;box-shadow:0 0 0 3px rgba(13,110,253,.1); }
    </style>
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('occupations'); ?>

    <main class="main-content">
        <header class="topbar">
            <div>
                <span style="font-size:13px;color:#9ca3af;">
                    <a href="Occupations.php" style="color:#0d6efd;text-decoration:none;">Occupations</a>
                    <i class="fa fa-chevron-right" style="font-size:11px;margin:0 6px;"></i>
                    Affectation
                </span>
                <h1 style="margin-top:4px;"><i class="fa fa-user-clock" style="margin-right:10px;color:#0d6efd;"></i>Affectation des guichets</h1>
            </div>
        </header>

        <?php if ($message_succes): ?>
        <div class="alert alert-succes"><i class="fa fa-check-circle"></i> <?= htmlspecialchars($message_succes) ?></div>
        <?php endif; ?>
        <?php if ($message_erreur): ?>
        <div class="alert alert-erreur"><i class="fa fa-circle-xmark"></i> <?= htmlspecialchars($message_erreur) ?></div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" class="form-grid">

                <div class="form-group">
                    <label class="form-label">Guichet <span style="color:#ef4444;">*</span></label>
                    <select name="code_Guichet" class="form-select" required>
                        <option value="">— Choisir un guichet —</option>
                        <?php foreach ($guichets as $g): ?>
                        <option value="<?= $g['code_Guichet'] ?>">
                            <?= htmlspecialchars($g['code_Guichet']) ?> — <?= htmlspecialchars($g['emplacement_Guichet']) ?>
                            (<?= $g['statut_Guichet'] ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Employé <span style="color:#ef4444;">*</span></label>
                    <select name="code_Employe" class="form-select" required>
                        <option value="">— Choisir un employé —</option>
                        <?php foreach ($employes as $e): ?>
                        <option value="<?= $e['code_Employe'] ?>">
                            <?= htmlspecialchars($e['nom_prenom_Employe']) ?> (<?= $e['code_Employe'] ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Date d'occupation <span style="color:#ef4444;">*</span></label>
                    <input type="date" name="date_occupation" class="form-input"
                        value="<?= date('Y-m-d') ?>" required />
                </div>

                <div class="form-group" style="grid-column:span 1;"><!-- placeholder --></div>

                <div class="form-group">
                    <label class="form-label">Heure de début <span style="color:#ef4444;">*</span></label>
                    <input type="time" name="heure_debut" class="form-input" required />
                </div>

                <div class="form-group">
                    <label class="form-label">Heure de fin <span style="color:#ef4444;">*</span></label>
                    <input type="time" name="heure_fin" class="form-input" required />
                </div>

                <div class="form-group full" style="display:flex;gap:12px;margin-top:8px;">
                    <a href="Occupations.php" style="padding:13px 22px;background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:12px;text-decoration:none;font-weight:600;display:flex;align-items:center;gap:6px;">
                        <i class="fa fa-arrow-left"></i> Retour
                    </a>
                    <button type="submit" name="affecter" class="btn-primary" style="flex:1;padding:13px;font-size:15px;">
                        <i class="fa fa-user-check"></i> Affecter
                    </button>
                </div>

            </form>
        </div>
    </main>
</div>
</body>
</html>