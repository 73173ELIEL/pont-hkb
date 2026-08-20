-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1:3306
-- Généré le : ven. 29 mai 2026 à 01:39
-- Version du serveur : 8.4.7
-- Version de PHP : 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `gestion_pont`
--

-- --------------------------------------------------------

--
-- Structure de la table `employes`
--

DROP TABLE IF EXISTS `employes`;
CREATE TABLE IF NOT EXISTS `employes` (
  `code_Employe` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `md_passe_Employe` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `nom_prenom_Employe` varchar(150) COLLATE utf8mb4_general_ci NOT NULL,
  `contact_Employe` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `photo_Employe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`code_Employe`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `employes`
--

INSERT INTO `employes` (`code_Employe`, `md_passe_Employe`, `nom_prenom_Employe`, `contact_Employe`, `photo_Employe`) VALUES
('EMP001', 'mdpemp001', 'Titonou Anani Hounas', '0151583623', '6a1866630268b_1779983971.jpg'),
('EMP002', 'mdpemp002', 'Kouame Valery', '0158236529', '6a1874814b8bb_1779987585.jpg'),
('EMP003', 'mdpemp0032', 'Mariko Mariam', '0788299458', '6a1869554e48f_1779984725.jpg'),
('EMP004', 'mdpemp004', 'Kouakou benjamin', '0458232659', '6a1874ab76c5b_1779987627.jpg'),
('EMP005', 'mdpemp005', 'Kra Nathan', '0759557871', '6a1874dcab904_1779987676.jpg'),
('EMP006', 'mdpemp006', 'Yeo Yekini', '0809010206', '6a187501a4157_1779987713.jpg'),
('EMP007', 'mdpemp007', 'Kra sarah', '0205040809', '6a18752e592f3_1779987758.jpg'),
('EMP008', 'mdpemp008', 'Kra namikaze', '0809070405', '6a18755511eb7_1779987797.jpg');

-- --------------------------------------------------------

--
-- Structure de la table `entites`
--

DROP TABLE IF EXISTS `entites`;
CREATE TABLE IF NOT EXISTS `entites` (
  `code_Entite` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `libelle_Entite` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`code_Entite`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `guichets`
--

DROP TABLE IF EXISTS `guichets`;
CREATE TABLE IF NOT EXISTS `guichets` (
  `code_Guichet` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `emplacement_Guichet` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `numero_Camera_Guichet` varchar(8) COLLATE utf8mb4_general_ci NOT NULL,
  `service_Guichet` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `statut_Guichet` varchar(15) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`code_Guichet`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `guichets`
--

INSERT INTO `guichets` (`code_Guichet`, `emplacement_Guichet`, `numero_Camera_Guichet`, `service_Guichet`, `statut_Guichet`) VALUES
('GUC01', 'Cocody - Marcory - Voie 1', 'CAM001', 'badge et espece', 'actif'),
('GUC02', 'Cocody - Marcory - Voie 2', 'CAM002', 'badge et espece', 'actif'),
('GUC03', 'Cocody - Marcory - Voie 3', 'CAM003', 'badge', 'actif'),
('GUC04', 'Cocody - Marcory - Voie 4', 'CAM004', 'badge et espece', 'actif'),
('GUC05', 'Marcory - Cocody - Voie 1', 'CAM005', 'badge', 'actif'),
('GUC06', 'Marcory - Cocody - Voie 2', 'CAM006', 'badge et espece', 'actif'),
('GUC07', 'Marcory - Cocody - Voie 3', 'CAM007', 'badge et espece', 'actif'),
('GUC08', 'Marcory - Cocody - Voie 4', 'CAM008', 'badge et espece', 'actif');

-- --------------------------------------------------------

--
-- Structure de la table `occuper`
--

DROP TABLE IF EXISTS `occuper`;
CREATE TABLE IF NOT EXISTS `occuper` (
  `code_Guichet` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `code_Employe` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `date_occupation_Guichet` date NOT NULL,
  `heure_debut_occupation` varchar(5) COLLATE utf8mb4_general_ci NOT NULL,
  `heure_fin_occupation` varchar(5) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`date_occupation_Guichet`,`code_Guichet`,`code_Employe`),
  KEY `code_Employe` (`code_Employe`),
  KEY `code_Guichet` (`code_Guichet`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `occuper`
--

INSERT INTO `occuper` (`code_Guichet`, `code_Employe`, `date_occupation_Guichet`, `heure_debut_occupation`, `heure_fin_occupation`) VALUES
('GUC01', 'EMP001', '2026-05-29', '00:00', '13:00'),
('GUC02', 'EMP005', '2026-05-29', '00:00', '13:00'),
('GUC03', 'EMP002', '2026-05-29', '00:00', '13:00'),
('GUC04', 'EMP003', '2026-05-29', '00:00', '13:00'),
('GUC05', 'EMP004', '2026-05-29', '00:00', '13:00'),
('GUC06', 'EMP006', '2026-05-29', '00:00', '13:00'),
('GUC07', 'EMP007', '2026-05-29', '00:00', '13:00'),
('GUC08', 'EMP008', '2026-05-29', '00:00', '13:00');

-- --------------------------------------------------------

--
-- Structure de la table `passages`
--

DROP TABLE IF EXISTS `passages`;
CREATE TABLE IF NOT EXISTS `passages` (
  `numero_Passage` int NOT NULL AUTO_INCREMENT,
  `date_heure_Passage` datetime NOT NULL,
  `mode_paiement_Passage` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `photo_conducteur_Passage` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `photo_plaque_Passage` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `plaque_entite_passage` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `paiement_Passage` int NOT NULL,
  `code_Entite` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `code_Guichet` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`numero_Passage`),
  UNIQUE KEY `code_Guichet_2` (`code_Guichet`),
  KEY `code_Entite` (`code_Entite`),
  KEY `code_Guichet` (`code_Guichet`)
) ENGINE=InnoDB AUTO_INCREMENT=214 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `occuper`
--
ALTER TABLE `occuper`
  ADD CONSTRAINT `occuper_ibfk_1` FOREIGN KEY (`code_Employe`) REFERENCES `employes` (`code_Employe`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `occuper_ibfk_2` FOREIGN KEY (`code_Guichet`) REFERENCES `guichets` (`code_Guichet`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `passages`
--
ALTER TABLE `passages`
  ADD CONSTRAINT `passages_ibfk_1` FOREIGN KEY (`code_Entite`) REFERENCES `entites` (`code_Entite`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `passages_ibfk_2` FOREIGN KEY (`code_Guichet`) REFERENCES `guichets` (`code_Guichet`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
