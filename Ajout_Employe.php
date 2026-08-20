<?php
require 'session.php';

if (!$est_admin) {
    header('Location: Enregistrer_Passage.php');
    exit;
}

require 'connexionBD.php';

$message_succes = '';
$message_erreur = '';

if (isset($_POST['ajouter'])) {
    $code    = trim($_POST['code_Employe'] ?? '');
    $nom     = trim($_POST['nom_prenom_Employe'] ?? '');
    $contact = trim($_POST['contact_Employe'] ?? '');
    $mdp     = trim($_POST['md_passe_Employe'] ?? '');
    $photoName = '';

    if (!empty($_FILES['photo_Employe']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo_Employe']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif'])) {
            $photoName = uniqid() . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['photo_Employe']['tmp_name'], 'uploads/' . $photoName);
        } else {
            $message_erreur = 'Format de photo non autorisé (jpg, jpeg, png, gif).';
        }
    }

    if ($message_erreur === '' && $code && $nom && $contact && $mdp) {
        // Vérifier doublon
        $chk = $cnx->prepare("SELECT code_Employe FROM employes WHERE code_Employe = ?");
        $chk->execute([$code]);
        if ($chk->fetch()) {
            $message_erreur = 'Ce code employé existe déjà.';
        } else {
            $req = $cnx->prepare("
                INSERT INTO employes (code_Employe, md_passe_Employe, nom_prenom_Employe, contact_Employe, photo_Employe)
                VALUES (?, ?, ?, ?, ?)
            ");
            $req->execute([$code, $mdp, $nom, $contact, $photoName]);
            header('Location: Liste_Employes.php?msg=ajoute');
            exit;
        }
    } elseif ($message_erreur === '') {
        $message_erreur = 'Veuillez remplir tous les champs obligatoires.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un employé — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .form-card {
            background: white;
            border-radius: 18px;
            padding: 32px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            max-width: 560px;
        }
        .form-card h2 {
            margin-bottom: 24px;
            font-size: 20px;
            color: #1f2937;
        }
        .form-group { margin-bottom: 20px; }
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: #374151;
        }
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
            transition: .3s;
        }
        .form-input:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 3px rgba(13,110,253,.12);
        }
        .form-footer { display: flex; gap: 12px; margin-top: 28px; }
        .btn-save {
            flex: 1; padding: 13px; background: #0d6efd; color: white;
            border: none; border-radius: 12px; font-size: 15px;
            font-weight: 700; cursor: pointer; transition: .3s;
        }
        .btn-save:hover { background: #0056d6; }
        .btn-cancel {
            padding: 13px 22px; background: #f3f4f6; color: #374151;
            border: 1px solid #d1d5db; border-radius: 12px;
            font-size: 15px; font-weight: 600; cursor: pointer;
            text-decoration: none; display: flex; align-items: center;
            transition: .3s;
        }
        .btn-cancel:hover { background: #e5e7eb; }
    </style>
</head>
<body>
<div class="layout">

    <?php afficher_sidebar('employes'); ?>

    <main class="main-content">
        <header class="topbar">
            <div>
                <span style="font-size:13px;color:#9ca3af;">
                    <a href="Liste_Employes.php" style="color:#0d6efd;text-decoration:none;">Employés</a>
                    <i class="fa fa-chevron-right" style="font-size:11px;margin:0 6px;"></i>
                    Ajouter
                </span>
                <h1 style="margin-top:4px;"><i class="fa fa-user-plus" style="margin-right:10px;color:#0d6efd;"></i>Ajouter un employé</h1>
            </div>
        </header>

        <?php if ($message_erreur): ?>
        <div class="alert alert-erreur"><i class="fa fa-circle-xmark"></i> <?= htmlspecialchars($message_erreur) ?></div>
        <?php endif; ?>

        <div class="form-card">
            <h2><i class="fa fa-user-tie" style="color:#0d6efd;margin-right:8px;"></i>Informations de l'employé</h2>

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label class="form-label" for="code">Code employé <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="code" name="code_Employe" class="form-input"
                        placeholder="Ex : EMP009" value="<?= htmlspecialchars($_POST['code_Employe'] ?? '') ?>" required />
                </div>

                <div class="form-group">
                    <label class="form-label" for="nom">Nom & prénom <span style="color:#ef4444;">*</span></label>
                    <input type="text" id="nom" name="nom_prenom_Employe" class="form-input"
                        placeholder="Ex : Koné Aminata" value="<?= htmlspecialchars($_POST['nom_prenom_Employe'] ?? '') ?>" required />
                </div>

                <div class="form-group">
                    <label class="form-label" for="contact">Contact <span style="color:#ef4444;">*</span></label>
                    <input type="tel" id="contact" name="contact_Employe" class="form-input"
                        placeholder="Ex : 0701020304" value="<?= htmlspecialchars($_POST['contact_Employe'] ?? '') ?>" required />
                </div>

                <div class="form-group">
                    <label class="form-label" for="mdp">Mot de passe <span style="color:#ef4444;">*</span></label>
                    <input type="password" id="mdp" name="md_passe_Employe" class="form-input"
                        placeholder="Mot de passe de connexion" required />
                </div>

                <div class="form-group">
                    <label class="form-label" for="photo">Photo (optionnelle)</label>
                    <input type="file" id="photo" name="photo_Employe" class="form-input"
                        accept="image/jpg,image/jpeg,image/png,image/gif" style="padding:8px;" />
                </div>

                <div class="form-footer">
                    <a href="Liste_Employes.php" class="btn-cancel">
                        <i class="fa fa-arrow-left" style="margin-right:6px;"></i> Annuler
                    </a>
                    <button type="submit" name="ajouter" class="btn-save">
                        <i class="fa fa-user-plus" style="margin-right:8px;"></i> Ajouter l'employé
                    </button>
                </div>

            </form>
        </div>
    </main>
</div>
</body>
</html>