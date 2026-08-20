<?php
require 'session.php';

// SEULS les employés peuvent enregistrer des passages
if (!$est_employe) {
    header('Location: tableau_de_bord.php');
    exit;
}

require 'connexionBD.php';

/* =========================
   RÉCUPÉRATION EMPLOYE + GUICHET DU JOUR
========================= */
$employe_data   = null;
$guichet_employe = null;

$req_emp = $cnx->prepare("
    SELECT e.*, g.code_Guichet, g.emplacement_Guichet, g.service_Guichet
    FROM employes e
    LEFT JOIN occuper o
        ON  o.code_Employe = e.code_Employe
        AND o.date_occupation_Guichet = CURDATE()
        AND (o.heure_fin_occupation IS NULL OR o.heure_fin_occupation >= CURTIME())
    LEFT JOIN guichets g ON g.code_Guichet = o.code_Guichet
    WHERE e.code_Employe = :code
    LIMIT 1
");
$req_emp->execute([':code' => $code_user]);
$employe_data = $req_emp->fetch();

if ($employe_data && !empty($employe_data['code_Guichet'])) {
    $guichet_employe = $employe_data;
}

/* =========================
   ENREGISTREMENT DU PASSAGE
========================= */
$message_succes = '';
$message_erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enregistrer') {
    $plaque           = strtoupper(trim($_POST['plaque']           ?? ''));
    $photo_conducteur = trim($_POST['photo_conducteur'] ?? '');
    $photo_plaque     = trim($_POST['photo_plaque']     ?? '');
    $code_entite      = trim($_POST['code_entite']      ?? '');
    $mode_paiement    = trim($_POST['mode_paiement']    ?? '');
    $montant          = (int)($_POST['montant']         ?? 0);
    $code_guichet     = trim($_POST['code_guichet']     ?? '');

    if ($plaque && $code_entite && $mode_paiement && $montant && $code_guichet) {
        $req_insert = $cnx->prepare("
            INSERT INTO passages (
                plaque_entite_passage, code_Entite, mode_paiement_Passage,
                paiement_Passage, code_Guichet,
                photo_conducteur_Passage, photo_plaque_Passage, date_heure_Passage
            ) VALUES (
                :plaque, :code_entite, :mode_paiement,
                :montant, :code_guichet,
                :photo_conducteur, :photo_plaque, NOW()
            )
        ");
        $ok = $req_insert->execute([
            ':plaque'           => $plaque,
            ':code_entite'      => $code_entite,
            ':mode_paiement'    => $mode_paiement,
            ':montant'          => $montant,
            ':code_guichet'     => $code_guichet,
            ':photo_conducteur' => $photo_conducteur ?: null,
            ':photo_plaque'     => $photo_plaque     ?: null,
        ]);
        if ($ok) {
            $message_succes = 'Passage enregistré avec succès !';
        } else {
            $message_erreur = 'Erreur lors de l\'enregistrement.';
        }
    } else {
        $message_erreur = 'Veuillez remplir tous les champs obligatoires.';
    }
}

/* =========================
   GUICHETS ACTIFS + TARIFS
========================= */
$req_guichets = $cnx->query("SELECT * FROM guichets WHERE statut_Guichet = 'actif' ORDER BY code_Guichet ASC");
$guichets     = $req_guichets ? $req_guichets->fetchAll() : [];

$tarifs = [
    'classe 1' => ['label' => 'Classe 1 — Motocyclettes et véhicules légers', 'montant' => 500],
    'classe 2' => ['label' => 'Classe 2 — Véhicules à deux (02) essieux',         'montant' => 1500],
    'classe 3' => ['label' => 'Classe 3 — Véhicules à trois (03) essieux',             'montant' => 3000],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enregistrer un passage — Pont HKB</title>
    <link rel="stylesheet" href="indexss.css"/>
    <link rel="stylesheet" href="index.css"/>
    <link rel="stylesheet" href="enreg_Passage.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@4/dist/tesseract.min.js"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
</head>

<body>
<div class="layout">

    <?php afficher_sidebar('enregistrer'); ?>

    <main class="main-content">

        <header class="topbar">
            <div class="topbar-left">
                <span class="breadcrumb">
                    <i class="fa fa-plus-circle" style="color:#0d6efd;margin-right:6px;"></i>
                    <span class="cur">Nouveau passage</span>
                </span>
                <h1>Nouveau passage</h1>
            </div>
            <div class="profile-box">
                <i class="fa fa-user" style="color:#0d6efd;"></i>
                <span><?= htmlspecialchars($nom_user) ?></span>
            </div>
        </header>

        <?php if ($message_succes): ?>
        <div class="alert alert-succes"><i class="fa fa-check-circle"></i> <?= $message_succes ?></div>
        <?php endif; ?>
        <?php if ($message_erreur): ?>
        <div class="alert alert-erreur"><i class="fa fa-times-circle"></i> <?= $message_erreur ?></div>
        <?php endif; ?>

        <?php if (!$guichet_employe): ?>
        <div class="alert alert-warning">
            <i class="fa fa-triangle-exclamation"></i>
            Vous n'êtes affecté à aucun guichet actif aujourd'hui. Contactez l'administrateur.
        </div>
        <?php endif; ?>

        <!-- GRILLE PRINCIPALE -->
        <div class="passage-grid">

            <!-- ===== FORMULAIRE ===== -->
            <div class="form-card">
                <div class="form-card-header">
                    <h2>Informations du passage</h2>
                </div>

                <form method="POST" action="" id="formPassage">
                    <input type="hidden" name="action"           value="enregistrer">
                    <input type="hidden" name="montant"          id="montantHidden" value="500">
                    <input type="hidden" name="photo_conducteur" id="photoCondHidden">
                    <input type="hidden" name="photo_plaque"     id="photoPlaqueHidden">

                    <div class="form-body">

                        <!-- GUICHET -->
                        <div class="form-group">
                            <label class="form-label">Guichet <span class="req">*</span></label>
                            <select name="code_guichet" id="selectGuichet" class="form-select">
                                <?php foreach ($guichets as $g):
                                    $selected = ($guichet_employe && $guichet_employe['code_Guichet'] === $g['code_Guichet']) ? 'selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($g['code_Guichet']) ?>" <?= $selected ?>>
                                    <?= htmlspecialchars($g['code_Guichet']) ?> — <?= htmlspecialchars($g['emplacement_Guichet']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($guichet_employe): ?>
                            <p class="form-hint"><i class="fa fa-info-circle"></i> Guichet attribué automatiquement selon votre occupation en cours</p>
                            <?php endif; ?>
                        </div>

                        <!-- PLAQUE -->
                        <div class="form-group">
                            <label class="form-label">Plaque d'immatriculation <span class="req">*</span></label>
                            <div class="input-with-btn">
                                <input type="text" name="plaque" id="plateInput" class="form-input mono" placeholder="Ex: 5588JH01" autocomplete="off">
                                <button type="button" class="btn-ocr" id="btnOCR" onclick="triggerOCR()">
                                    <i class="fa fa-search"></i> Reconnaître
                                </button>
                            </div>
                        </div>

                        <!-- CLASSE -->
                        <div class="form-group">
                            <label class="form-label">Classe de véhicule <span class="req">*</span></label>
                            <select name="code_entite" id="selectClasse" class="form-select" onchange="updateMontant()">
                                <?php foreach ($tarifs as $code => $t): ?>
                                <option value="<?= $code ?>" data-montant="<?= $t['montant'] ?>">
                                    <?= $t['label'] ?> (<?= number_format($t['montant'], 0, ',', ' ') ?> FCFA)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- MODE PAIEMENT -->
                        <div class="form-group">
                            <label class="form-label">Mode de paiement <span class="req">*</span></label>
                            <div class="radio-group">
                                <label class="radio-label">
                                    <input type="radio" name="mode_paiement" value="Espèces" checked>
                                    <span><i class="fa fa-money-bill-wave"></i> Espèces</span>
                                </label>
                                <label class="radio-label">
                                    <input type="radio" name="mode_paiement" value="Badge">
                                    <span><i class="fa fa-id-card"></i> Badge</span>
                                </label>
                            </div>
                        </div>

                        <!-- MONTANT -->
                        <div class="form-group">
                            <label class="form-label">Montant (FCFA)</label>
                            <div class="montant-display">
                                <span id="montantAffiche">500</span>
                                <span class="montant-devise">FCFA</span>
                            </div>
                        </div>

                        <!-- DATE HEURE -->
                        <div class="form-group">
                            <label class="form-label">Date et heure</label>
                            <div class="input-icon">
                                <input type="text" id="dtField" class="form-input" readonly>
                                <i class="fa fa-calendar-alt input-icon-i"></i>
                            </div>
                        </div>

                    </div>

                    <div class="form-footer">
                        <button type="button" class="btn-annuler" onclick="resetForm()">Annuler</button>
                        <button type="submit" class="btn-enregistrer" id="btnSav">
                            <i class="fa fa-save"></i> Enregistrer le passage
                        </button>
                    </div>
                </form>
            </div>

            <!-- ===== CAMERA + CAPTURES ===== -->
            <div class="right-col">

                <!-- CAMERA -->
                <div class="camera-card">
                    <div class="camera-card-header">
                        <span class="camera-card-title"><i class="fa fa-video"></i> Flux caméra</span>
                        <span class="cam-badge-live" id="camBadge">● EN DIRECT</span>
                    </div>
                    <div class="cam-feed-wrap">
                        <video id="mainVideo" autoplay muted playsinline></video>
                        <div class="scan-line" id="scanLine"></div>
                        <div class="face-box" id="faceBox"><span class="face-box-label">✓ Conducteur</span></div>
                        <div class="cam-status cs-load" id="camSt">⏳ Démarrage...</div>
                        <div class="cam-actions">
                            <button class="cam-btn active" id="btnAI" onclick="toggleAI()"><i class="fa fa-brain"></i> IA</button>
                            <button class="cam-btn" onclick="captureManual()"><i class="fa fa-camera"></i> Capturer</button>
                            <button class="cam-btn" onclick="toggleCam()"><i class="fa fa-video"></i></button>
                        </div>
                    </div>
                </div>

                <!-- PHOTO CONDUCTEUR -->
                <div class="photo-card">
                    <div class="photo-card-header">
                        <span class="photo-card-title">Photo du conducteur</span>
                        <span class="photo-badge badge-ai" id="drvBadge">face-api.js</span>
                    </div>
                    <div class="photo-card-body">
                        <div class="photo-frame" id="drvFrame">
                            <div class="photo-placeholder" id="drvPH"><i class="fa fa-user"></i><span>Attente détection...</span></div>
                            <img id="drvImg" alt="Conducteur" style="display:none;">
                        </div>
                        <div class="photo-status" id="drvSt">
                            <div class="status-dot-anim"></div><span>Analyse en cours...</span>
                        </div>
                    </div>
                </div>

                <!-- PHOTO PLAQUE -->
                <div class="photo-card">
                    <div class="photo-card-header">
                        <span class="photo-card-title">Photo de la plaque</span>
                        <span class="photo-badge badge-ocr" id="pltBadge">Tesseract OCR</span>
                    </div>
                    <div class="photo-card-body">
                        <div class="photo-frame photo-frame-plate" id="pltFrame">
                            <div class="photo-placeholder" id="pltPH"><i class="fa fa-car"></i><span>Zone plaque...</span></div>
                            <img id="pltImg" alt="Plaque" style="display:none;">
                        </div>
                        <div id="pltVisWrap" style="display:none;">
                            <div class="plate-ci">
                                <div class="plate-flag">
                                    <div style="background:#F77F00;"></div>
                                    <div style="background:#ffffff;"></div>
                                    <div style="background:#009A44;"></div>
                                </div>
                                <span id="pltVisText" class="plate-text">——</span>
                                <div class="plate-ci-label">CI</div>
                            </div>
                        </div>
                        <div class="photo-status" id="pltSt">
                            <div class="status-dot-anim"></div><span>En attente...</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>
</div>

<canvas id="capCvs" style="display:none;"></canvas>
<canvas id="faceCvs" style="display:none;"></canvas>
<canvas id="pltCvs" style="display:none;"></canvas>

<div class="toast" id="toast"><span id="tIco"></span><span id="tMsg"></span></div>

<script>
const video   = document.getElementById('mainVideo');
const capCvs  = document.getElementById('capCvs');
const faceCvs = document.getElementById('faceCvs');
const pltCvs  = document.getElementById('pltCvs');
const drvImg  = document.getElementById('drvImg');
const drvPH   = document.getElementById('drvPH');
const pltImg  = document.getElementById('pltImg');
const pltPH   = document.getElementById('pltPH');
const faceBox = document.getElementById('faceBox');
const camSt   = document.getElementById('camSt');
const plateInput = document.getElementById('plateInput');

let stream=null, aiOn=true, detInt=null, faceLoaded=false, camOn=false;
let lastDet=null, faceStableFrom=null, autoCaptured=false;
const AUTO_DELAY = 2000;

function tick(){
    const n = new Date();
    document.getElementById('dtField').value = n.toLocaleDateString('fr-FR') + ' ' + n.toLocaleTimeString('fr-FR');
}
setInterval(tick, 1000); tick();

function updateMontant(){
    const sel = document.getElementById('selectClasse');
    const montant = sel.options[sel.selectedIndex].getAttribute('data-montant');
    document.getElementById('montantAffiche').textContent = parseInt(montant).toLocaleString('fr-FR');
    document.getElementById('montantHidden').value = montant;
}

function toast(msg, type='ok'){
    const t = document.getElementById('toast');
    document.getElementById('tMsg').textContent = msg;
    document.getElementById('tIco').textContent = type==='ok' ? '✅' : type==='er' ? '❌' : '⚠️';
    t.className = 'toast show ' + (type==='ok'?'ok':'er');
    clearTimeout(t._t);
    t._t = setTimeout(() => t.classList.remove('show'), 3200);
}

async function startCam(){
    setSt('cs-load','⏳ Démarrage...');
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video:{width:1280,height:720,facingMode:'user'}, audio:false });
        video.srcObject = stream;
        await new Promise(r => video.onloadedmetadata = r);
        camOn = true;
        setSt('cs-live','● EN DIRECT');
        document.getElementById('camBadge').textContent = '● EN DIRECT';
        document.getElementById('camBadge').classList.add('live');
        loadFaceApi();
    } catch(e) {
        setSt('cs-off','✗ Caméra indisponible');
        toast('Impossible d\'accéder à la caméra','er');
    }
}

function toggleCam(){
    if(camOn){ stream&&stream.getTracks().forEach(t=>t.stop()); video.srcObject=null; camOn=false; stopDet(); faceBox.style.display='none'; setSt('cs-off','⏹ Arrêtée'); }
    else { startCam(); }
}

function setSt(cls,txt){ camSt.className='cam-status '+cls; camSt.textContent=txt; }

async function loadFaceApi(){
    if(typeof faceapi==='undefined'){ setTimeout(loadFaceApi,600); return; }
    try {
        const U = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights';
        await Promise.all([ faceapi.nets.tinyFaceDetector.loadFromUri(U), faceapi.nets.faceLandmark68TinyNet.loadFromUri(U) ]);
        faceLoaded=true; toast('Modèles IA chargés ✓'); startDet();
    } catch(e){ toast('Erreur chargement modèles IA','er'); }
}

function startDet(){ if(!faceLoaded||detInt) return; detInt=setInterval(detectFace,700); }
function stopDet(){ if(detInt){ clearInterval(detInt); detInt=null; } }

async function detectFace(){
    if(!video.videoWidth||!camOn||!faceLoaded) return;
    try {
        const opts = new faceapi.TinyFaceDetectorOptions({inputSize:224,scoreThreshold:0.4});
        const det = await faceapi.detectSingleFace(video,opts);
        if(det){
            lastDet=det;
            const{x,y,width,height}=det.box;
            const sX=video.offsetWidth/video.videoWidth, sY=video.offsetHeight/video.videoHeight;
            faceBox.style.cssText=`display:block;left:${x*sX}px;top:${y*sY}px;width:${width*sX}px;height:${height*sY}px`;
            setDrvSt('det','🔍 Visage stable, capture imminente...');
            if(!autoCaptured){ if(!faceStableFrom) faceStableFrom=Date.now(); if(Date.now()-faceStableFrom>=AUTO_DELAY){ autoCaptured=true; autoCaptureAll(det); } }
        } else { lastDet=null; faceStableFrom=null; faceBox.style.display='none'; if(!autoCaptured) setDrvSt('','En attente de visage...'); }
    } catch(e){ console.warn(e); }
}

function autoCaptureAll(det){ doCaptureFace(det); doCapturePlate(); toast('Capture automatique effectuée ✓'); }

function captureManual(){
    if(!camOn){ toast('Caméra inactive','er'); return; }
    autoCaptured=false; faceStableFrom=null;
    if(lastDet) doCaptureFace(lastDet);
    else{ grabFrame(); const w=video.videoWidth,h=Math.floor(video.videoHeight*.6); faceCvs.width=w; faceCvs.height=h; faceCvs.getContext('2d').drawImage(capCvs,0,0,w,h,0,0,w,h); showDrv(faceCvs.toDataURL('image/png')); setDrvSt('cap','✓ Photo capturée (manuel)'); }
    doCapturePlate(); toast('Capture manuelle effectuée');
}

function toggleAI(){
    aiOn=!aiOn;
    const b=document.getElementById('btnAI');
    if(aiOn){ b.classList.add('active'); b.innerHTML='<i class="fa fa-brain"></i> IA'; if(faceLoaded) startDet(); }
    else { b.classList.remove('active'); b.innerHTML='<i class="fa fa-brain"></i> OFF'; stopDet(); faceBox.style.display='none'; }
}

function grabFrame(){ capCvs.width=video.videoWidth; capCvs.height=video.videoHeight; capCvs.getContext('2d').drawImage(video,0,0); }

function doCaptureFace(det){
    const{x,y,width,height}=det.box; const pad=35;
    const fx=Math.max(0,x-pad),fy=Math.max(0,y-pad);
    const fw=Math.min(video.videoWidth-fx,width+pad*2), fh=Math.min(video.videoHeight-fy,height+pad*2);
    grabFrame(); faceCvs.width=fw; faceCvs.height=fh;
    faceCvs.getContext('2d').drawImage(capCvs,fx,fy,fw,fh,0,0,fw,fh);
    const dataUrl=faceCvs.toDataURL('image/png'); showDrv(dataUrl);
    document.getElementById('photoCondHidden').value=dataUrl;
    setDrvSt('cap','✓ Visage capturé automatiquement');
    document.getElementById('drvBadge').textContent='Capturé ✓';
    document.getElementById('drvBadge').className='photo-badge badge-ok';
}

function showDrv(src){ drvImg.src=src; drvImg.style.display='block'; drvPH.style.display='none'; }

async function doCapturePlate(){
    if(!video.videoWidth) return;
    grabFrame();
    const pw=video.videoWidth, ph=Math.floor(video.videoHeight*.28), py=video.videoHeight-ph;
    pltCvs.width=pw; pltCvs.height=ph;
    pltCvs.getContext('2d').drawImage(capCvs,0,py,pw,ph,0,0,pw,ph);
    const data=pltCvs.toDataURL('image/png');
    pltImg.src=data; pltImg.style.display='block'; pltPH.style.display='none';
    document.getElementById('photoPlaqueHidden').value=data;
    setPltSt('det','🔍 OCR en cours...');
    await runOCR(data);
}

async function runOCR(img){
    try {
        const r=await Tesseract.recognize(img,'eng',{logger:()=>{},tessedit_char_whitelist:'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'});
        const txt=r.data.text.replace(/[^A-Z0-9]/g,'').trim();
        if(txt.length>=4){
            plateInput.value=txt;
            document.getElementById('pltVisText').textContent=txt;
            document.getElementById('pltVisWrap').style.display='block';
            setPltSt('cap',`✓ Plaque: ${txt}`);
            document.getElementById('pltBadge').textContent='Lue ✓';
            document.getElementById('pltBadge').className='photo-badge badge-ok';
        } else { setPltSt('','OCR: saisir manuellement'); }
    } catch(e){ setPltSt('err','Erreur OCR'); }
}

function triggerOCR(){
    if(!camOn){ toast('Caméra inactive','er'); return; }
    const b=document.getElementById('btnOCR'); b.disabled=true; b.innerHTML='⏳ ...';
    doCapturePlate().finally(()=>{ b.disabled=false; b.innerHTML='<i class="fa fa-search"></i> Reconnaître'; });
}

function setDrvSt(cls,msg){ const e=document.getElementById('drvSt'); e.className='photo-status '+(cls==='det'?'det':cls==='cap'?'cap':cls==='err'?'err':''); e.innerHTML=`<div class="status-dot-anim"></div><span>${msg}</span>`; }
function setPltSt(cls,msg){ const e=document.getElementById('pltSt'); e.className='photo-status '+(cls==='det'?'det':cls==='cap'?'cap':cls==='err'?'err':''); e.innerHTML=`<div class="status-dot-anim"></div><span>${msg}</span>`; }

function resetForm(){
    document.getElementById('formPassage').reset();
    drvImg.style.display='none'; drvPH.style.display='flex';
    pltImg.style.display='none'; pltPH.style.display='flex';
    document.getElementById('pltVisWrap').style.display='none';
    setDrvSt('','Analyse en cours...'); setPltSt('','En attente...');
    autoCaptured=false; faceStableFrom=null;
    document.getElementById('drvBadge').textContent='face-api.js'; document.getElementById('drvBadge').className='photo-badge badge-ai';
    document.getElementById('pltBadge').textContent='Tesseract OCR'; document.getElementById('pltBadge').className='photo-badge badge-ocr';
    document.getElementById('montantAffiche').textContent='500'; document.getElementById('montantHidden').value='500';
    toast('Formulaire réinitialisé');
}

startCam();
</script>
</body>
</html>