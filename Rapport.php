<?php
require 'session.php';

if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

/* ── Paramètres filtre ── */
$periodes   = ['mensuelle' => 'Mensuelle', 'annuelle' => 'Annuelle'];
$mois_noms  = [1=>'Janvier',2=>'Février',3=>'Mars',4=>'Avril',5=>'Mai',6=>'Juin',
               7=>'Juillet',8=>'Août',9=>'Septembre',10=>'Octobre',11=>'Novembre',12=>'Décembre'];

$periode_sel = $_GET['periode'] ?? 'mensuelle';
$mois_sel    = (int)($_GET['mois']    ?? date('m'));
$annee_sel   = (int)($_GET['annee']   ?? date('Y'));
$guichet_sel = $_GET['guichet'] ?? 'tous';

/* ── Export CSV ── */
if (isset($_GET['export']) && $_GET['export'] === '1') {
    $where  = "WHERE YEAR(date_heure_Passage) = :annee";
    $params = [':annee' => $annee_sel];
    if ($periode_sel === 'mensuelle') { $where .= " AND MONTH(date_heure_Passage) = :mois"; $params[':mois'] = $mois_sel; }
    if ($guichet_sel !== 'tous')      { $where .= " AND code_Guichet = :guichet"; $params[':guichet'] = $guichet_sel; }

    $req = $cnx->prepare("SELECT * FROM passages $where ORDER BY date_heure_Passage DESC");
    $req->execute($params);
    $rows = $req->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rapport_recettes.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['N°','Plaque','Classe','Montant (FCFA)','Mode','Guichet','Date et heure']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['numero_Passage'],$r['plaque_entite_passage'],$r['code_Entite'],$r['paiement_Passage'],$r['mode_paiement_Passage'],$r['code_Guichet'],$r['date_heure_Passage']]);
    }
    fclose($out); exit;
}

/* ── Where clause ── */
$where  = "WHERE YEAR(date_heure_Passage) = :annee";
$params = [':annee' => $annee_sel];
if ($periode_sel === 'mensuelle') { $where .= " AND MONTH(date_heure_Passage) = :mois"; $params[':mois'] = $mois_sel; }
if ($guichet_sel !== 'tous')      { $where .= " AND code_Guichet = :guichet"; $params[':guichet'] = $guichet_sel; }

/* ── KPI ── */
$kpi = $cnx->prepare("SELECT COALESCE(SUM(paiement_Passage),0) AS total, COUNT(*) AS nb FROM passages $where");
$kpi->execute($params);
$kpi = $kpi->fetch();
$recette_totale = (int)$kpi['total'];
$nb_passages    = (int)$kpi['nb'];

$req_modes = $cnx->prepare("SELECT mode_paiement_Passage, COALESCE(SUM(paiement_Passage),0) AS montant FROM passages $where GROUP BY mode_paiement_Passage");
$req_modes->execute($params);
$montant_especes = $montant_badge = 0;
foreach ($req_modes->fetchAll() as $m) {
    $ml = strtolower($m['mode_paiement_Passage']);
    if (str_contains($ml,'espece') || str_contains($ml,'espèce') || $ml==='cash') $montant_especes += (int)$m['montant'];
    else $montant_badge += (int)$m['montant'];
}
$pct_especes = $recette_totale > 0 ? round($montant_especes / $recette_totale * 100, 1) : 0;
$pct_badge   = $recette_totale > 0 ? round($montant_badge   / $recette_totale * 100, 1) : 0;

/* ── Graphe jours ── */
$req_j = $cnx->prepare("SELECT DAY(date_heure_Passage) AS jour, SUM(paiement_Passage) AS montant FROM passages $where GROUP BY DAY(date_heure_Passage) ORDER BY jour ASC");
$req_j->execute($params);
$labels_jours = $montants_jours = [];
foreach ($req_j->fetchAll() as $j) { $labels_jours[] = $j['jour']; $montants_jours[] = (int)$j['montant']; }

/* ── Graphe classes ── */
$req_c = $cnx->prepare("SELECT code_Entite, SUM(paiement_Passage) AS montant, COUNT(*) AS nb FROM passages $where GROUP BY code_Entite");
$req_c->execute($params);
$classes_data = $req_c->fetchAll();
$labels_classes   = array_column($classes_data, 'code_Entite');
$montants_classes = array_map(fn($r)=>(int)$r['montant'], $classes_data);

/* ── Liste guichets pour filtre ── */
$guichets = $cnx->query("SELECT DISTINCT code_Guichet FROM passages ORDER BY code_Guichet")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport des recettes — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="rapport.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('rapport'); ?>

    <main class="main-content">
        <header class="topbar">
            <h1><i class="fa fa-chart-pie" style="margin-right:10px;color:#0d6efd;"></i>Rapport des recettes</h1>
            <a href="?<?= http_build_query(array_merge($_GET, ['export' => '1'])) ?>" class="btn-export">
                <i class="fa fa-download"></i> Exporter CSV
            </a>
        </header>

        <!-- FILTRES -->
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label>Période</label>
                <select name="periode" class="filter-select">
                    <?php foreach ($periodes as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $periode_sel === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group" id="grpMois">
                <label>Mois</label>
                <select name="mois" class="filter-select" <?= $periode_sel === 'annuelle' ? 'disabled' : '' ?>>
                    <?php foreach ($mois_noms as $n => $nom): ?>
                    <option value="<?= $n ?>" <?= $mois_sel === $n ? 'selected' : '' ?>><?= $nom ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Année</label>
                <select name="annee" class="filter-select">
                    <?php for ($y = (int)date('Y'); $y >= 2022; $y--): ?>
                    <option value="<?= $y ?>" <?= $annee_sel === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Guichet</label>
                <select name="guichet" class="filter-select">
                    <option value="tous" <?= $guichet_sel === 'tous' ? 'selected' : '' ?>>Tous</option>
                    <?php foreach ($guichets as $g): ?>
                    <option value="<?= htmlspecialchars($g['code_Guichet']) ?>" <?= $guichet_sel === $g['code_Guichet'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['code_Guichet']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-generer"><i class="fa fa-chart-bar"></i> Générer</button>
        </form>

        <!-- KPI -->
        <div class="kpi-grid">
            <div class="kpi-card kpi-total">
                <p class="kpi-label">Recette totale</p>
                <h2 class="kpi-value"><?= number_format($recette_totale, 0, ',', ' ') ?> FCFA</h2>
            </div>
            <div class="kpi-card kpi-passages">
                <p class="kpi-label">Nombre de passages</p>
                <h2 class="kpi-value"><?= number_format($nb_passages, 0, ',', ' ') ?></h2>
            </div>
            <div class="kpi-card kpi-especes">
                <p class="kpi-label">Espèces</p>
                <h2 class="kpi-value"><?= number_format($montant_especes, 0, ',', ' ') ?> FCFA</h2>
                <span class="kpi-pct"><?= $pct_especes ?>%</span>
            </div>
            <div class="kpi-card kpi-badge">
                <p class="kpi-label">Badge</p>
                <h2 class="kpi-value"><?= number_format($montant_badge, 0, ',', ' ') ?> FCFA</h2>
                <span class="kpi-pct"><?= $pct_badge ?>%</span>
            </div>
        </div>

        <!-- CHARTS -->
        <div class="charts-grid">
            <div class="chart-box">
                <h3 class="chart-title">
                    Recettes par jour
                    (<?= $periode_sel === 'mensuelle' ? $mois_noms[$mois_sel].' '.$annee_sel : $annee_sel ?>)
                </h3>
                <div class="chart-wrapper"><canvas id="chartJours"></canvas></div>
            </div>
            <div class="chart-box">
                <h3 class="chart-title">Répartition par classe</h3>
                <div class="chart-wrapper chart-wrapper-donut"><canvas id="chartClasses"></canvas></div>
                <ul class="chart-legend">
                    <?php
                        $couleurs = ['#2563eb','#60a5fa','#bfdbfe','#93c5fd','#1d4ed8'];
                        foreach ($classes_data as $i => $c): $col = $couleurs[$i % count($couleurs)];
                    ?>
                    <li class="legend-item">
                        <span class="legend-dot" style="background:<?= $col ?>;"></span>
                        <span class="legend-label">Classe <?= $c['code_Entite'] ?> (<?= number_format((int)$c['montant'],0,',',' ') ?> FCFA)</span>
                        <span class="legend-pct"><?= $recette_totale > 0 ? round($c['montant']/$recette_totale*100,1) : 0 ?>%</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </main>
</div>

<script>
    const labelsJours    = <?= json_encode($labels_jours) ?>;
    const montantsJours  = <?= json_encode($montants_jours) ?>;
    const labelsClasses  = <?= json_encode($labels_classes) ?>;
    const montantsClasses= <?= json_encode($montants_classes) ?>;

    new Chart(document.getElementById('chartJours'), {
        type:'bar',
        data:{ labels:labelsJours, datasets:[{ label:'Recette (FCFA)', data:montantsJours, backgroundColor:'#2563eb', borderRadius:4, borderSkipped:false }] },
        options:{ responsive:true, maintainAspectRatio:false,
            plugins:{ legend:{display:false}, tooltip:{callbacks:{label:ctx=>ctx.parsed.y.toLocaleString('fr-FR')+' FCFA'}} },
            scales:{ x:{grid:{display:false},ticks:{color:'#6b7280',font:{size:11}}},
                    y:{grid:{color:'#f3f4f6'},ticks:{color:'#6b7280',font:{size:11},callback:v=>(v/1000).toFixed(0)+'k'},beginAtZero:true} } }
    });

    new Chart(document.getElementById('chartClasses'), {
        type:'doughnut',
        data:{ labels:labelsClasses, datasets:[{ data:montantsClasses, backgroundColor:['#2563eb','#60a5fa','#bfdbfe','#93c5fd','#1d4ed8'], borderWidth:2, borderColor:'#fff' }] },
        options:{ responsive:true, maintainAspectRatio:false, cutout:'60%',
            plugins:{ legend:{display:false}, tooltip:{callbacks:{label:ctx=>ctx.label+' : '+ctx.parsed.toLocaleString('fr-FR')+' FCFA'}} } }
    });

    document.querySelector('select[name="periode"]').addEventListener('change', function(){
        document.querySelector('select[name="mois"]').disabled = this.value === 'annuelle';
    });
</script>
</body>
</html>