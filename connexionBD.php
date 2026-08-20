<?php
    $serveur = "localhost";
    $user = "root";
    $pwd = "";
    $db = "gestion_pont";
    try{
        $cnx = new PDO('mysql:host='.$serveur.';dbname='.$db.'',$user,$pwd);
    }catch(exception $e){
        die("Erreur de connexion au server".$e->getMessage());
    }
?>