-- Base de données : emissions_tv
CREATE DATABASE IF NOT EXISTS emissions_tv CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE emissions_tv;

-- Table de la personne (profil)
CREATE TABLE IF NOT EXISTS profil (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  titre VARCHAR(150),
  biographie TEXT,
  photo_url VARCHAR(255),
  twitter VARCHAR(100),
  instagram VARCHAR(100),
  facebook VARCHAR(100),
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table des émissions
CREATE TABLE IF NOT EXISTS emissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(200) NOT NULL,
  chaine VARCHAR(100) NOT NULL,
  description TEXT,
  date_emission DATE NOT NULL,
  heure_debut TIME NOT NULL,
  heure_fin TIME,
  lien_stream VARCHAR(500),
  lien_replay VARCHAR(500),
  thumbnail_url VARCHAR(500),
  couleur_badge VARCHAR(7) DEFAULT '#e63946',
  est_en_direct TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table admin (authentification)
CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Données de démo : profil
INSERT INTO profil (nom, titre, biographie, photo_url) VALUES (
  'Marie Kouassi',
  'Journaliste & Présentatrice TV',
  'Journaliste passionnée avec plus de 10 ans d\'expérience dans les médias audiovisuels. Présentatrice de plusieurs émissions phares sur les grandes chaînes du continent.',
  'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?w=400&h=400&fit=crop&crop=face'
);

-- Données de démo : émissions
INSERT INTO emissions (titre, chaine, description, date_emission, heure_debut, heure_fin, lien_stream, couleur_badge) VALUES
('Le Grand Journal', 'Canal+', 'L\'émission politique du soir avec les grands invités de la semaine.', CURDATE(), '20:00:00', '21:30:00', 'https://www.youtube.com/embed/dQw4w9WgXcQ', '#e63946'),
('Débat du Matin', 'RFI TV', 'Analyse de l\'actualité avec nos experts invités.', CURDATE(), '08:00:00', '09:00:00', 'https://www.youtube.com/embed/dQw4w9WgXcQ', '#2196f3'),
('Culture & Société', 'Africa24', 'Magazine culturel hebdomadaire sur les tendances africaines.', DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:30:00', '19:30:00', NULL, '#4caf50'),
('Femmes Leaders', 'TV5Monde', 'Talk-show dédié aux femmes qui font bouger les lignes.', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '21:00:00', '22:00:00', NULL, '#9c27b0'),
('L\'Invité du Week-end', 'Canal+', 'Grand entretien exclusif avec une personnalité internationale.', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '19:00:00', '20:00:00', NULL, '#e63946');

-- Compte admin par défaut (mot de passe: admin123 — à changer!)
INSERT INTO admin (username, password_hash) VALUES (
  'admin',
  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);
