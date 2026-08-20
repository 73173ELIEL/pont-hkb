<?php
require 'session.php';
require 'connexionBD.php';

// Filtres
$filtre_guichet = $_GET['guichet'] ?? '';
$filtre_employe = $_GET['employe'] ?? '';
$filtre_date    = $_GET['date']    ?? '';

// Si employé connecté → forcer le filtre sur son code
if ($est_employe) {
    $filtre_employe = $code_user;
}

$sql    = "SELECT o.*, e.nom_prenom_Employe, g.emplacement_Guichet FROM occuper o
           JOIN employes e ON e.code_Employe = o.code_Employe
           JOIN guichets  g ON g.code_Guichet  = o.code_Guichet
           WHERE 1=1";
$params = [];

if ($filtre_guichet) { $sql .= " AND o.code_Guichet  = ?"; $params[] = $filtre_guichet; }
if ($filtre_employe) { $sql .= " AND o.code_Employe  = ?"; $params[] = $filtre_employe; }
if ($filtre_date)    { $sql .= " AND o.date_occupation_Guichet = ?"; $params[] = $filtre_date; }

$sql .= " ORDER BY o.date_occupation_Guichet DESC, o.heure_debut_occupation DESC";

$req = $cnx->prepare($sql);
$req->execute($params);
$occupations = $req->fetchAll();

$guichets = $cnx->query("SELECT * FROM guichets ORDER BY code_Guichet ASC")->fetchAll();
$employes = $cnx->query("SELECT * FROM employes ORDER BY nom_prenom_Employe ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Occupations — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .filter-bar {
            background: white;
            padding: 18px 20px;
            border-radius: 14px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.07);
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: flex-end;
            margin-bottom: 24px;
        }
        .filter-bar select, .filter-bar input[type=date] {
            padding: 10px 14px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            min-width: 180px;
            outline: none;
            transition: .3s;
        }
        .filter-bar select:focus, .filter-bar input[type=date]:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13,110,253,.1);
        }
    </style>
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('occupations'); ?>

    <main class="main-content">
        <header class="topbar">
            <h1><i class="fa fa-clock" style="margin-right:10px;color:#0d6efd;"></i>
                <?= $est_admin ? 'Occupation des guichets' : 'Mes occupations' ?>
            </h1>
            <?php if ($est_admin): ?>
            <a href="Gerer_Occupation.php" class="btn-primary">
                <i class="fa fa-plus"></i> Gérer les occupations
            </a>
            <?php endif; ?>
        </header>

        <!-- Filtres (admin seulement pour guichet/employé) -->
        <form method="GET" class="filter-bar">
            <?php if ($est_admin): ?>
            <select name="guichet">
                <option value="">Tous les guichets</option>
                <?php foreach ($guichets as $g): ?>
                <option value="<?= $g['code_Guichet'] ?>" <?= $filtre_guichet === $g['code_Guichet'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($g['code_Guichet']) ?> — <?= htmlspecialchars($g['emplacement_Guichet']) ?>
                </option>
                <?php endforeach; ?>
            </select>

            <select name="employe">
                <option value="">Tous les employés</option>
                <?php foreach ($employes as $e): ?>
                <option value="<?= $e['code_Employe'] ?>" <?= $filtre_employe === $e['code_Employe'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($e['nom_prenom_Employe']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>

            <input type="date" name="date" value="<?= htmlspecialchars($filtre_date) ?>">

            <button type="submit" class="btn-primary">
                <i class="fa fa-filter"></i> Filtrer
            </button>
            <?php if ($filtre_guichet || ($est_admin && $filtre_employe) || $filtre_date): ?>
            <a href="Occupations.php" class="btn-primary" style="background:#6b7280;text-decoration:none;display:flex;align-items:center;gap:6px;">
                <i class="fa fa-times"></i> Effacer
            </a>
            <?php endif; ?>
        </form>

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Guichet</th>
                        <th>Emplacement</th>
                        <th>Employé</th>
                        <th>Date</th>
                        <th>Début</th>
                        <th>Fin</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($occupations)): ?>
                    <?php foreach ($occupations as $o): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($o['code_Guichet']) ?></strong></td>
                        <td><?= htmlspecialchars($o['emplacement_Guichet']) ?></td>
                        <td><?= htmlspecialchars($o['nom_prenom_Employe']) ?></td>
                        <td><?= htmlspecialchars($o['date_occupation_Guichet']) ?></td>
                        <td><?= htmlspecialchars($o['heure_debut_occupation']) ?></td>
                        <td><?= htmlspecialchars($o['heure_fin_occupation']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;color:#9ca3af;padding:24px;">
                        <i class="fa fa-circle-xmark" style="color:#ef4444;margin-right:6px;"></i>
                        Aucune occupation trouvée
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>