<?php
session_start();

// ─── Déjà connecté → redirection ─────────────────────────────────────────────
if (!empty($_SESSION['connecte'])) {
    $dest = ($_SESSION['role'] === 'admin') ? 'tableau_de_bord.php' : 'Enregistrer_Passage.php';
    header('Location: ' . $dest);
    exit;
}

require 'connexionBD.php';

$erreur = '';

// ─── Traitement du formulaire ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code']  ?? '');
    $mdp  = trim($_POST['mdp']   ?? '');

    if ($code === '' || $mdp === '') {
        $erreur = 'Veuillez remplir tous les champs.';
    } else {

        // 1) Vérifier si c'est l'administrateur (compte fixe)
        if ($code === 'ADMIN' && $mdp === 'adminPONT') {
            $_SESSION['connecte'] = true;
            $_SESSION['role']     = 'admin';
            $_SESSION['code_user']= 'ADMIN';
            $_SESSION['nom_user'] = 'Administrateur';
            header('Location: tableau_de_bord.php');
            exit;
        }

        // 2) Vérifier dans la table employes
        $req = $cnx->prepare("
            SELECT code_Employe, nom_prenom_Employe
            FROM employes
            WHERE code_Employe = :code
              AND md_passe_Employe = :mdp
            LIMIT 1
        ");
        $req->execute([':code' => $code, ':mdp' => $mdp]);
        $emp = $req->fetch();

        if ($emp) {
            $_SESSION['connecte']  = true;
            $_SESSION['role']      = 'employe';
            $_SESSION['code_user'] = $emp['code_Employe'];
            $_SESSION['nom_user']  = $emp['nom_prenom_Employe'];
            // Stocker aussi l'id_employe utilisé dans Enregistrer_Passage.php
            $_SESSION['id_employe'] = $emp['code_Employe'];
            header('Location: Enregistrer_Passage.php');
            exit;
        }

        $erreur = 'Code ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Pont HKB — Connexion</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .login-image::before {
            background: url("hkb.jpg") center center/cover no-repeat;
        }
        .error-msg {
            background: #fff0f0;
            border: 1px solid #f5c2c2;
            color: #c0392b;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            gap: 8px;
            animation: fadeIn .4s ease;
        }
        @keyframes fadeIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:translateY(0)} }
        .login-input-icon { position:relative; }
        .login-input-icon .login-input { padding-right: 44px; }
        .login-input-icon i {
            position:absolute; right:14px; top:50%; transform:translateY(-50%);
            color:#9ca3af; font-size:16px; cursor:pointer;
        }
    </style>
</head>
<body>
<div class="page-container">
    <div class="login-card">

        <!-- Image côté gauche -->
        <div class="login-image">
            <div class="login-overlay">
                <img src="hkb.jpg" alt="Pont HKB" class="login-image-content"/>
            </div>
        </div>

        <!-- Formulaire côté droit -->
        <div class="login-form-side">
            <div class="login-form-content">

                <div class="login-logo">
                    <img src="logohkb.png" alt="Logo Pont HKB" class="login-logo-image"/>
                </div>

                <div class="login-title">Pont HKB</div>
                <div class="login-subtitle">Système de gestion des recettes</div>

                <?php if ($erreur): ?>
                <div class="error-msg">
                    <i class="fa fa-circle-exclamation"></i>
                    <?= htmlspecialchars($erreur) ?>
                </div>
                <?php endif; ?>

                <form method="POST" action="" autocomplete="off">

                    <div class="login-input-group">
                        <label class="login-label" for="code">
                            <i class="fa fa-id-badge" style="margin-right:6px;color:#0057d9;"></i>
                            Code utilisateur
                        </label>
                        <div class="login-input-icon">
                            <input
                                type="text"
                                id="code"
                                name="code"
                                class="login-input"
                                placeholder="Ex : EMP001 ou ADMIN"
                                value="<?= htmlspecialchars($_POST['code'] ?? '') ?>"
                                autofocus
                            />
                            <i class="fa fa-user"></i>
                        </div>
                    </div>

                    <div class="login-input-group">
                        <label class="login-label" for="mdp">
                            <i class="fa fa-lock" style="margin-right:6px;color:#0057d9;"></i>
                            Mot de passe
                        </label>
                        <div class="login-input-icon">
                            <input
                                type="password"
                                id="mdp"
                                name="mdp"
                                class="login-input"
                                placeholder="Entrez votre mot de passe"
                            />
                            <i class="fa fa-eye" id="toggleMdp" onclick="togglePass()" style="cursor:pointer;"></i>
                        </div>
                    </div>

                    <button type="submit" class="login-button">
                        <i class="fa fa-right-to-bracket" style="margin-right:8px;"></i>
                        Se connecter
                    </button>

                </form>

                <div class="login-footer">
                    © <?= date('Y') ?> Pont HKB. Tous droits réservés.
                </div>

            </div>
        </div>

    </div>
</div>

<script>
function togglePass() {
    const inp  = document.getElementById('mdp');
    const icon = document.getElementById('toggleMdp');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        inp.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</body>
</html>