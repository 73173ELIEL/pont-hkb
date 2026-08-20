<?php
require 'session.php';

// Réservé à l'administrateur
if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

$recherche = trim($_GET['recherche'] ?? '');

if ($recherche !== '') {
    $req = $cnx->prepare("
        SELECT * FROM passages
        WHERE numero_Passage LIKE :r
           OR plaque_entite_passage LIKE :r
           OR code_Entite LIKE :r
           OR mode_paiement_Passage LIKE :r
           OR paiement_Passage LIKE :r
           OR date_heure_Passage LIKE :r
        ORDER BY date_heure_Passage DESC
    ");
    $req->execute([':r' => '%'.$recherche.'%']);
} else {
    $req = $cnx->query("SELECT * FROM passages ORDER BY date_heure_Passage DESC");
}

$passages = $req->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des passages — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('passages'); ?>

    <main class="main-content">
        <header class="topbar">
            <h1><i class="fa fa-road" style="margin-right:10px;color:#0d6efd;"></i>Liste des passages</h1>
            <div class="profile-box">
                <i class="fa fa-user-shield" style="color:#0d6efd;"></i>
                <span><?= htmlspecialchars($nom_user) ?></span>
            </div>
        </header>

        <div class="table-box">
            <!-- Barre de recherche -->
            <div class="search-bar">
                <form method="GET" action="" style="display:flex;gap:10px;width:100%;">
                    <input
                        type="text"
                        name="recherche"
                        class="search-input"
                        placeholder="Rechercher par plaque, classe, mode…"
                        value="<?= htmlspecialchars($recherche) ?>"
                        style="flex:1;padding:12px 16px;border:1px solid #d1d5db;border-radius:10px;font-size:15px;"
                    />
                    <button type="submit" class="btn-primary">
                        <i class="fa fa-search"></i> Rechercher
                    </button>
                    <?php if ($recherche !== ''): ?>
                    <a href="Listes_Passages.php" class="btn-primary" style="background:#6b7280;text-decoration:none;display:flex;align-items:center;gap:6px;">
                        <i class="fa fa-times"></i> Effacer
                    </a>
                    <?php endif; ?>
                </form>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Plaque</th>
                        <th>Classe</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Guichet</th>
                        <th>Date et heure</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($passages)): ?>
                    <?php foreach ($passages as $p): ?>
                    <tr>
                        <td><?= $p['numero_Passage'] ?></td>
                        <td><strong><?= htmlspecialchars($p['plaque_entite_passage']) ?></strong></td>
                        <td><?= htmlspecialchars($p['code_Entite']) ?></td>
                        <td><?= number_format($p['paiement_Passage'], 0, ',', ' ') ?> FCFA</td>
                        <td>
                            <?php if ($p['mode_paiement_Passage'] === 'Badge'): ?>
                                <span style="background:#e0f2fe;color:#0369a1;padding:4px 10px;border-radius:20px;font-size:13px;">
                                    <i class="fa fa-id-card"></i> Badge
                                </span>
                            <?php else: ?>
                                <span style="background:#ecfdf5;color:#065f46;padding:4px 10px;border-radius:20px;font-size:13px;">
                                    <i class="fa fa-money-bill"></i> Espèces
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($p['code_Guichet']) ?></td>
                        <td><?= htmlspecialchars($p['date_heure_Passage']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:#9ca3af;padding:30px;">
                            <i class="fa fa-circle-xmark" style="color:#ef4444;margin-right:6px;"></i>
                            Aucun passage trouvé
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>

            <div style="margin-top:14px;color:#6b7280;font-size:14px;">
                <?= count($passages) ?> passage(s) affiché(s)
                <?= $recherche !== '' ? '— Résultats pour : <strong>'.htmlspecialchars($recherche).'</strong>' : '' ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>