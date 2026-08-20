<?php
require 'session.php';

// Page réservée à l'administrateur
if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

// ─── Statistiques ─────────────────────────────────────────────────────────────
$totalPassages = $cnx->query("SELECT COUNT(*) AS n FROM passages WHERE DATE(date_heure_Passage) = CURDATE()")->fetch()['n'] ?? 0;
$totalRecettes = $cnx->query("SELECT COALESCE(SUM(paiement_Passage),0) AS n FROM passages WHERE DATE(date_heure_Passage) = CURDATE()")->fetch()['n'] ?? 0;
$guichetsActifs = $cnx->query("SELECT COUNT(*) AS n FROM guichets WHERE statut_Guichet = 'actif'")->fetch()['n'] ?? 0;
$camerasLigne   = $guichetsActifs; // même table

// ─── Graphique 7 jours ────────────────────────────────────────────────────────
$reqG = $cnx->query("
    SELECT DATE(date_heure_Passage) AS jour, SUM(paiement_Passage) AS total
    FROM passages
    WHERE date_heure_Passage >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(date_heure_Passage)
    ORDER BY jour ASC
");
$joursData = $recettesData = [];
while ($r = $reqG->fetch()) { $joursData[] = $r['jour']; $recettesData[] = (int)$r['total']; }

// ─── Répartition paiements ────────────────────────────────────────────────────
$reqP = $cnx->query("SELECT mode_paiement_Passage AS mode, COUNT(*) AS total FROM passages GROUP BY mode_paiement_Passage");
$paiementLabels = $paiementData = [];
while ($r = $reqP->fetch()) { $paiementLabels[] = $r['mode']; $paiementData[] = (int)$r['total']; }

// ─── Derniers passages ────────────────────────────────────────────────────────
$derniers = $cnx->query("SELECT plaque_entite_passage, code_Entite, paiement_Passage, date_heure_Passage FROM passages ORDER BY date_heure_Passage DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('dashboard'); ?>

    <main class="main-content">
        <header class="topbar">
            <h1><i class="fa fa-chart-line" style="margin-right:10px;color:#0d6efd;"></i>Tableau de bord</h1>
            <div class="profile-box">
                <i class="fa fa-user-shield" style="color:#0d6efd;"></i>
                <span><?= htmlspecialchars($nom_user) ?></span>
            </div>
        </header>

        <!-- KPI cards -->
        <section class="cards-grid">
            <div class="card">
                <div class="card-icon blue"><i class="fa fa-car"></i></div>
                <div>
                    <h3><?= number_format($totalPassages) ?></h3>
                    <p>Passages aujourd'hui</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon green"><i class="fa fa-money-bill"></i></div>
                <div>
                    <h3><?= number_format($totalRecettes, 0, ',', ' ') ?> FCFA</h3>
                    <p>Recettes du jour</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon orange"><i class="fa fa-store"></i></div>
                <div>
                    <h3><?= $guichetsActifs ?></h3>
                    <p>Guichets actifs</p>
                </div>
            </div>
            <div class="card">
                <div class="card-icon red"><i class="fa fa-camera"></i></div>
                <div>
                    <h3><?= $camerasLigne ?></h3>
                    <p>Caméras en ligne</p>
                </div>
            </div>
        </section>

        <!-- Charts -->
        <section class="chart">
            <div class="chart-card large-chart">
                <h3>Recettes des 7 derniers jours</h3>
                <canvas id="graphiqueRecettes"></canvas>
            </div>
            <div class="chart-card small-chart">
                <h3>Répartition des paiements</h3>
                <canvas id="graphiquePaiement"></canvas>
            </div>
        </section>

        <!-- Derniers passages -->
        <section class="dashboard-section">
            <span class="lienp"><a href="Listes_Passages.php">Voir tous les passages</a></span>
            <div class="table-box">
                <div class="section-title"><h2>Derniers passages</h2></div>
                <table>
                    <thead>
                        <tr>
                            <th>Plaque</th>
                            <th>Classe</th>
                            <th>Montant</th>
                            <th>Date et heure</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($derniers as $l): ?>
                        <tr>
                            <td><?= htmlspecialchars($l['plaque_entite_passage']) ?></td>
                            <td><?= htmlspecialchars($l['code_Entite']) ?></td>
                            <td><?= number_format($l['paiement_Passage'], 0, ',', ' ') ?> FCFA</td>
                            <td><?= htmlspecialchars($l['date_heure_Passage']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($derniers)): ?>
                        <tr><td colspan="4" style="text-align:center;color:#9ca3af;">Aucun passage enregistré</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<script>
const joursData     = <?= json_encode($joursData) ?>;
const recettesData  = <?= json_encode($recettesData) ?>;
const paiementLabels= <?= json_encode($paiementLabels) ?>;
const paiementData  = <?= json_encode($paiementData) ?>;

new Chart(document.getElementById('graphiqueRecettes'), {
    type: 'line',
    data: {
        labels: joursData,
        datasets: [{
            label: 'Recettes FCFA',
            data: recettesData,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13,110,253,0.12)',
            fill: true, borderWidth: 3, tension: 0.4,
            pointBackgroundColor: '#0d6efd', pointRadius: 4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false,
        scales: { y: { beginAtZero: true } } }
});

new Chart(document.getElementById('graphiquePaiement'), {
    type: 'doughnut',
    data: {
        labels: paiementLabels,
        datasets: [{
            data: paiementData,
            backgroundColor: ['#0d6efd','#16c784','#ff9800','#ff4d4d'],
            borderWidth: 0
        }]
    },
    options: { responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } } }
});
</script>
</body>
</html>