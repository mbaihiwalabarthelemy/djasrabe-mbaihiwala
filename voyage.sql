-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 25 mars 2026 à 06:41
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `voyage`
--

-- --------------------------------------------------------

--
-- Structure de la table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nom_complet` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('super_admin','admin','gestionnaire') DEFAULT 'admin',
  `active` tinyint(1) DEFAULT 1,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp(),
  `dernier_connexion` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `nom_complet`, `email`, `role`, `active`, `date_creation`, `dernier_connexion`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur Principal', 'admin@expressvoyage.com', 'super_admin', 1, '2026-03-24 17:34:00', NULL),
(2, 'gestion', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gestionnaire', 'gestion@expressvoyage.com', 'gestionnaire', 1, '2026-03-24 17:34:00', NULL),
(3, 'KILAR', '$2y$10$53lQakc4832zUjOEsJRUc.qwAWkwA1N/6dkRWKuYyPhiNIMnzq0Fa', 'KILAR', 'KILAR@gmail.com', 'admin', 1, '2026-03-24 17:36:57', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `agences`
--

CREATE TABLE `agences` (
  `id` int(11) NOT NULL,
  `code_agence` varchar(20) NOT NULL,
  `nom_agence` varchar(100) NOT NULL,
  `ville` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `agences`
--

INSERT INTO `agences` (`id`, `code_agence`, `nom_agence`, `ville`, `email`, `telephone`, `adresse`, `active`, `date_creation`) VALUES
(1, 'NDJ001', 'Agence N\'Djamena Centre', 'NDJAMENA', 'ndjamena@expressvoyage.com', '+235 66 12 34 56', 'Avenue Charles de Gaulle', 1, '2026-03-24 20:24:33'),
(2, 'MOU001', 'Agence Moundou', 'MOUNDOU', 'moundou@expressvoyage.com', '+235 66 45 67 89', 'Avenue Mobutu', 1, '2026-03-24 20:24:33'),
(3, 'SAR001', 'Agence Sarh', 'SARH', 'sarh@expressvoyage.com', '+235 66 67 89 01', 'Boulevard du Tchad', 1, '2026-03-24 20:24:33'),
(4, 'DOB001', 'Agence Doba', 'DOBA', 'doba@expressvoyage.com', '+235 66 56 78 90', 'Quartier Commercial', 1, '2026-03-24 20:24:33'),
(5, 'KOU001', 'Agence Abeche', 'KOUMRA', 'koumra@expressvoyage.com', '+235 66 89 01 23', 'Place du Marché', 1, '2026-03-24 20:24:33'),
(6, 'BON001', 'Agence Bongor', 'BONGOR', 'bongor@expressvoyage.com', '+235 66 23 45 67', 'Place de l\'Indépendance', 1, '2026-03-24 20:24:33'),
(7, 'KEL001', 'Agence Kelo', 'KELO', 'kelo@expressvoyage.com', '+235 66 34 56 78', 'Rue Principale', 1, '2026-03-24 20:24:33');

-- --------------------------------------------------------

--
-- Structure de la table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `reference` varchar(20) NOT NULL,
  `utilisateur_id` int(11) DEFAULT NULL,
  `trajet_id` int(11) DEFAULT NULL,
  `nombre_places` int(11) NOT NULL,
  `montant_total` decimal(10,2) NOT NULL,
  `mode_paiement` varchar(50) DEFAULT 'especes',
  `reference_paiement` varchar(100) DEFAULT NULL,
  `statut_paiement` enum('en_attente','paye','annule') DEFAULT 'en_attente',
  `mode_reservation` enum('en_ligne','agence') DEFAULT 'en_ligne',
  `code_qr` text DEFAULT NULL,
  `date_reservation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `reservations`
--

INSERT INTO `reservations` (`id`, `reference`, `utilisateur_id`, `trajet_id`, `nombre_places`, `montant_total`, `mode_paiement`, `reference_paiement`, `statut_paiement`, `mode_reservation`, `code_qr`, `date_reservation`) VALUES
(1, 'PRES202603248936', 10, 1, 1, 5000.00, 'especes', NULL, 'paye', 'agence', NULL, '2026-03-24 18:43:54'),
(2, 'PRES202603252770', 3, 1, 1, 5000.00, 'especes', NULL, 'paye', 'agence', NULL, '2026-03-25 04:25:38');

-- --------------------------------------------------------

--
-- Structure de la table `trajets`
--

CREATE TABLE `trajets` (
  `id` int(11) NOT NULL,
  `ville_depart_id` int(11) DEFAULT NULL,
  `ville_arrivee_id` int(11) DEFAULT NULL,
  `date_depart` date NOT NULL,
  `heure_depart` time NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `places_disponibles` int(11) NOT NULL,
  `places_totales` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `trajets`
--

INSERT INTO `trajets` (`id`, `ville_depart_id`, `ville_arrivee_id`, `date_depart`, `heure_depart`, `prix`, `places_disponibles`, `places_totales`) VALUES
(1, 16, 11, '2026-03-27', '19:20:00', 5000.00, 41, 43),
(2, 1, 13, '2026-03-26', '21:46:00', 30000.00, 53, 53),
(3, 1, 13, '2026-03-26', '01:46:00', 30000.00, 53, 53);

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `telephone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `date_inscription` timestamp NOT NULL DEFAULT current_timestamp(),
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `nom`, `prenom`, `telephone`, `password`, `email`, `date_inscription`, `active`) VALUES
(1, 'DIALLO', 'Amadou', '66123456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'amadou@test.com', '2026-03-24 16:29:08', 1),
(2, 'MBALLA', 'Fatima', '66234567', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'fatima@test.com', '2026-03-24 16:29:08', 1),
(3, 'maman', 'papa', '690806226', '$2y$10$9dkq6FqeqwVl.SqXulmJA.n4/wYqqAVKqA56RB5YQ8uKwMl2n5mZW', 'papa@gmail.com', '2026-03-24 16:42:03', 1),
(10, 'TATA', 'TATAA', '690806226', '', 'tata@gmail.com', '2026-03-24 18:43:54', 1);

-- --------------------------------------------------------

--
-- Structure de la table `villes`
--

CREATE TABLE `villes` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `region` varchar(50) DEFAULT NULL,
  `code_postal` varchar(10) DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `villes`
--

INSERT INTO `villes` (`id`, `nom`, `region`, `code_postal`, `active`) VALUES
(1, 'NDJAMENA', 'N\'Djamena', NULL, 1),
(2, 'MOUNDOU', 'Logone Occidental', NULL, 1),
(3, 'SARH', 'Moyen-Chari', NULL, 1),
(4, 'KOUMRA', 'Ouaddaï', NULL, 1),
(5, 'BONGOR', 'Mayo-Kebbi Est', NULL, 1),
(6, 'KELO', 'Tandjilé', NULL, 1),
(7, 'DOBA', 'Logone Oriental', NULL, 1);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Index pour la table `agences`
--
ALTER TABLE `agences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code_agence` (`code_agence`);

--
-- Index pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `trajets`
--
ALTER TABLE `trajets`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `villes`
--
ALTER TABLE `villes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `agences`
--
ALTER TABLE `agences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `trajets`
--
ALTER TABLE `trajets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `villes`
--
ALTER TABLE `villes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
