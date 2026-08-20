<?php
/**
 * session.php — Gestion centralisée des sessions
 * À inclure en tête de chaque page protégée.
 *
 * Variables exposées après inclusion :
 *   $est_admin   (bool)   – true si l'utilisateur est administrateur
 *   $est_employe (bool)   – true si c'est un employé
 *   $code_user   (string) – identifiant de session
 *   $nom_user    (string) – nom complet affiché
 *   $role_user   (string) – libellé du rôle
 *
 * Usage :
 *   require 'session.php';
 *   // rediriger si l'admin essaie d'accéder à une page réservée aux employés :
 *   if($est_admin) { header('Location: tableau_de_bord.php'); exit; }
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Redirection si non connecté ─────────────────────────────────────────────
if (empty($_SESSION['connecte'])) {
    header('Location: page_connexion.php');
    exit;
}

// ─── Variables de session ────────────────────────────────────────────────────
$est_admin   = ($_SESSION['role'] ?? '') === 'admin';
$est_employe = ($_SESSION['role'] ?? '') === 'employe';
$code_user   = $_SESSION['code_user']  ?? '';
$nom_user    = $_SESSION['nom_user']   ?? ($est_admin ? 'Admin' : 'Employé');
$role_user   = $est_admin ? 'Administrateur' : 'Employé';

// ─── Fonction helper : construit le HTML du sidebar ──────────────────────────
/**
 * afficher_sidebar(string $page_active)
 *
 * $page_active : 'dashboard' | 'passages' | 'guichets' | 'employes'
 *               | 'occupations' | 'rapport' | 'cameras'
 *
 * Menu différencié :
 *   - Administrateur : accès à tout sauf « Enregistrer un passage »
 *   - Employé        : accès à « Enregistrer un passage » uniquement
 *                      (+ son guichet / ses occupations en lecture)
 */
function afficher_sidebar(string $page_active = ''): void
{
    global $est_admin, $est_employe, $nom_user, $role_user;

    // Liens admin
    $liens_admin = [
        'dashboard'   => ['href' => 'tableau_de_bord.php',  'icon' => 'fa-chart-line',  'label' => 'Tableau de bord'],
        'passages'    => ['href' => 'Listes_Passages.php',   'icon' => 'fa-road',        'label' => 'Passages'],
        'guichets'    => ['href' => 'Listes_Guichets.php',   'icon' => 'fa-building',    'label' => 'Guichets'],
        'employes'    => ['href' => 'Liste_Employes.php',    'icon' => 'fa-users',       'label' => 'Employés'],
        'occupations' => ['href' => 'Occupations.php',       'icon' => 'fa-clock',       'label' => 'Occupations'],
        'rapport'     => ['href' => 'Rapport.php',           'icon' => 'fa-chart-pie',   'label' => 'Rapports'],
        'cameras'     => ['href' => 'camera.php',            'icon' => 'fa-camera',      'label' => 'Caméras'],
    ];

    // Liens employé
    $liens_employe = [
        'enregistrer' => ['href' => 'Enregistrer_Passage.php', 'icon' => 'fa-plus-circle', 'label' => 'Enregistrer un passage'],
        'occupations' => ['href' => 'Occupations.php',          'icon' => 'fa-clock',       'label' => 'Mes occupations'],
    ];

    $liens = $est_admin ? $liens_admin : $liens_employe;
    ?>
    <aside class="sidebar">
        <div class="sidebar-top">
            <div class="logo-box">
                <div class="logo-icon"><i class="fa fa-road"></i></div>
                <div>
                    <h2>Pont HKB</h2>
                    <p>Péage intelligent</p>
                </div>
            </div>
        </div>

        <ul class="sidebar-menu">
        <?php foreach ($liens as $key => $lien): ?>
            <li class="sidebar-item <?= ($page_active === $key) ? 'active' : '' ?>">
                <a href="<?= $lien['href'] ?>">
                    <i class="fa <?= $lien['icon'] ?>"></i>
                    <span><?= $lien['label'] ?></span>
                </a>
            </li>
        <?php endforeach; ?>
        </ul>

        <div class="sidebar-bottom">
            <div class="admin-box">
                <i class="fa fa-user"></i>
                <div>
                    <h4><?= htmlspecialchars($nom_user) ?></h4>
                    <p><?= htmlspecialchars($role_user) ?></p>
                </div>
            </div>
            <a href="deconnexion.php" class="btn-logout">
                <i class="fa fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>
    </aside>
    <?php
}
?>