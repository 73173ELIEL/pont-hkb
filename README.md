Automatisation de la gestion du péage du Pont HKB
📌 Description du projet

Automatisation de la gestion d’un pont à péage : cas du Pont Henri Konan Bédié (HKB) est une application web développée dans le but de moderniser et d’automatiser la gestion des passages et des paiements au niveau d’un péage.

Le projet permet de centraliser les informations relatives aux véhicules, aux usagers, aux passages et aux paiements dans une interface d’administration. Il intègre également des technologies de reconnaissance faciale et de reconnaissance optique de caractères (OCR) afin d'améliorer l'identification et le traitement des informations liées aux véhicules.

L'objectif principal est de proposer une solution permettant de réduire les interventions manuelles, faciliter le suivi des passages et améliorer la gestion des recettes du péage.

🎯 Objectifs

Le projet a pour objectifs de :

Automatiser l'enregistrement des passages au péage.
Faciliter la gestion des véhicules et des usagers.
Enregistrer et suivre les paiements effectués.
Calculer et consulter les recettes générées.
Centraliser les données dans une base de données.
Faciliter le suivi de l'activité grâce à un tableau de bord.
Utiliser l'OCR pour récupérer automatiquement certaines informations présentes sur les plaques d'immatriculation.
Explorer l'utilisation de la reconnaissance faciale pour l'identification.
Réduire les erreurs liées à la saisie manuelle des informations.
⚙️ Fonctionnalités principales
🚗 Gestion des véhicules

L'administrateur peut gérer les informations relatives aux véhicules utilisant le péage :

Enregistrement d'un véhicule.
Consultation des véhicules.
Modification des informations.
Suppression d'un véhicule.
Association d'un véhicule à un passage.
👤 Gestion des usagers

L'application permet également de gérer les informations concernant les usagers :

Ajout d'un usager.
Consultation des informations.
Modification.
Suppression.
Association avec les véhicules et les passages.
🎫 Gestion des passages

Chaque passage effectué au niveau du péage peut être enregistré dans le système.

Les informations peuvent notamment comprendre :

Le véhicule concerné.
La date du passage.
L'heure du passage.
Le montant payé.
Les informations relatives à l'usager.

Cela permet d'assurer un meilleur suivi de l'activité du péage.

💰 Gestion des paiements

Le système permet d'enregistrer les paiements associés aux passages.

Les données enregistrées permettent notamment de :

connaître le montant payé pour chaque passage ;
consulter l'historique des paiements ;
suivre les recettes ;
calculer les recettes journalières ou globales.
📊 Tableau de bord

Une interface d'administration permet de visualiser rapidement les informations importantes du système.

Le dashboard peut notamment afficher :

Le nombre de passages.
Le nombre de véhicules enregistrés.
Le nombre d'usagers.
Les paiements enregistrés.
Les recettes générées.
Des statistiques sur l'activité du péage.
🤖 Reconnaissance faciale

Le projet expérimente également l'utilisation de la reconnaissance faciale avec face-api.js.

Cette fonctionnalité peut être utilisée pour analyser une image ou une capture provenant d'une caméra afin d'identifier ou de comparer un visage enregistré dans le système.

L'objectif est d'étudier comment les technologies d'intelligence artificielle peuvent être intégrées dans un système automatisé de gestion du péage.

🔎 Reconnaissance des plaques avec OCR

Le projet utilise également la technologie OCR (Optical Character Recognition) avec Tesseract.js.

L'objectif est de permettre au système de détecter et d'extraire automatiquement les caractères présents sur une plaque d'immatriculation à partir d'une image.

Le processus peut être résumé ainsi :

📷 Image du véhicule
        ↓
🔎 Détection de la plaque
        ↓
🤖 OCR avec Tesseract.js
        ↓
🔤 Extraction du numéro
        ↓
🗄️ Enregistrement dans la base de données

Cette approche permet de limiter la saisie manuelle des numéros de plaques.

🗄️ Base de données

Les informations de l'application sont stockées dans une base de données MySQL.

La base permet notamment de gérer les relations entre :

les usagers ;
les véhicules ;
les passages ;
les paiements.

Une modélisation des données a été réalisée avec la méthode Merise, notamment à travers le MCD (Modèle Conceptuel de Données).

🛠️ Technologies utilisées
Front-end
HTML5
CSS3
JavaScript
Chart.js
Back-end
PHP
Base de données
MySQL
phpMyAdmin
Intelligence artificielle / traitement d'image
face-api.js — reconnaissance faciale
Tesseract.js — OCR et reconnaissance de caractères
Modélisation
Merise
MCD
MLD
Environnement de développement
Visual Studio Code
WAMP
Git
GitHub
🏗️ Architecture générale
                    👤 Administrateur
                           │
                           ▼
                  🖥️ Interface Web
                           │
            ┌──────────────┼──────────────┐
            │              │              │
            ▼              ▼              ▼
        🚗 Véhicules    🎫 Passages    💰 Paiements
            │              │              │
            └──────────────┼──────────────┘
                           ▼
                    ⚙️ PHP / Backend
                           │
                           ▼
                     🗄️ MySQL
                           │
              ┌────────────┴────────────┐
              ▼                         ▼
       🔎 Tesseract.js            🤖 face-api.js
            OCR                  Reconnaissance
                                    faciale
📊 Exemple de données exploitées

Le système peut notamment exploiter des données telles que :

Donnée	Description
Véhicule	Informations du véhicule
Plaque	Numéro d'immatriculation
Usager	Informations du conducteur/usager
Passage	Date et heure du passage
Paiement	Montant payé
Recette	Total des paiements enregistrés
🔐 Gestion et sécurité

Le projet prévoit également des mécanismes permettant de protéger les données de l'application, notamment :

Gestion des accès à l'administration.
Validation des données saisies.
Utilisation de requêtes SQL sécurisées.
Organisation des données dans une base relationnelle.
Contrôle des opérations CRUD.
🚀 Améliorations futures

Plusieurs fonctionnalités pourraient être ajoutées dans une version future :

📷 Intégration complète de caméras en temps réel.
🚘 Détection automatique des véhicules.
🔎 Reconnaissance automatique des plaques en temps réel.
💳 Paiement électronique.
📱 Application mobile.
📈 Statistiques plus avancées.
🔔 Système de notifications.
👥 Gestion de plusieurs administrateurs avec différents niveaux d'accès.
☁️ Déploiement sur un serveur distant.
🔐 Renforcement de la sécurité et de l'authentification.
🎓 Contexte académique

Ce projet a été réalisé dans un contexte académique et pédagogique afin de mettre en pratique plusieurs compétences en développement informatique, notamment :

Analyse et conception avec Merise.
Développement web.
Programmation PHP/JavaScript.
Gestion de bases de données MySQL.
Création d'interfaces d'administration.
Manipulation d'API et de bibliothèques JavaScript.
Introduction à la reconnaissance faciale.
Traitement d'images et OCR.
👨‍💻 Auteur

Hounas Titonou

Étudiant en Réseaux et Génie Logiciel (RGL)
Développeur web / Full-Stack en formation.