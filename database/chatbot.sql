-- Assistant Aslema : tables ajoutées, aucune table existante n'est modifiée.
CREATE TABLE IF NOT EXISTS chatbot_connaissance (
  id_connaissance INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL UNIQUE,
  module VARCHAR(20) NOT NULL,
  donnees VARCHAR(30) NOT NULL,
  parametre VARCHAR(30) NULL,
  page VARCHAR(50) NULL,
  titre_fr VARCHAR(150) NOT NULL,
  titre_ar VARCHAR(150) NOT NULL,
  contenu_fr TEXT NULL,
  contenu_ar TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chatbot_exemple (
  id_exemple INT AUTO_INCREMENT PRIMARY KEY,
  id_connaissance INT NOT NULL,
  phrase VARCHAR(255) NOT NULL,
  vecteur MEDIUMTEXT NOT NULL,
  CONSTRAINT chatbot_exemple_connaissance FOREIGN KEY (id_connaissance) REFERENCES chatbot_connaissance (id_connaissance) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chatbot_conversation (
  id_conversation INT AUTO_INCREMENT PRIMARY KEY,
  id_citoyen INT NULL,
  date_debut DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chatbot_conversation_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen (id_citoyen) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Une ligne par question. Les réponses sur un dossier personnel ne sont pas conservées.
CREATE TABLE IF NOT EXISTS chatbot_message (
  id_message INT AUTO_INCREMENT PRIMARY KEY,
  id_conversation INT NOT NULL,
  question VARCHAR(1000) NOT NULL,
  langue VARCHAR(10) NOT NULL,
  id_connaissance INT NULL,
  score DECIMAL(4,3) NULL,
  reponse TEXT NULL,
  controle VARCHAR(20) NULL,
  latence_ms INT NULL,
  date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chatbot_message_conversation FOREIGN KEY (id_conversation) REFERENCES chatbot_conversation (id_conversation) ON DELETE CASCADE,
  CONSTRAINT chatbot_message_connaissance FOREIGN KEY (id_connaissance) REFERENCES chatbot_connaissance (id_connaissance) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chatbot_feedback (
  id_message INT NOT NULL PRIMARY KEY,
  utile TINYINT(1) NOT NULL,
  date_avis DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chatbot_feedback_message FOREIGN KEY (id_message) REFERENCES chatbot_message (id_message) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Étape 8. Question transmise à un agent par le citoyen (bouton « Demander à un agent »). La question est déjà masquée.
CREATE TABLE IF NOT EXISTS chatbot_ticket (
  id_ticket INT AUTO_INCREMENT PRIMARY KEY,
  id_message INT NOT NULL UNIQUE,
  id_citoyen INT NOT NULL,
  module VARCHAR(20) NOT NULL,
  question VARCHAR(1000) NOT NULL,
  statut VARCHAR(20) NOT NULL DEFAULT 'ouvert',
  reponse TEXT NULL,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  date_reponse DATETIME NULL,
  CONSTRAINT chatbot_ticket_message FOREIGN KEY (id_message) REFERENCES chatbot_message (id_message) ON DELETE CASCADE,
  CONSTRAINT chatbot_ticket_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen (id_citoyen) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications montrées dans la bulle : changement de statut d'un dossier, impôt proche de sa date limite, réponse d'un agent.
CREATE TABLE IF NOT EXISTS chatbot_notification (
  id_notification INT AUTO_INCREMENT PRIMARY KEY,
  id_citoyen INT NOT NULL,
  cle VARCHAR(60) NOT NULL,
  module VARCHAR(20) NOT NULL,
  titre_fr VARCHAR(150) NOT NULL,
  titre_ar VARCHAR(150) NOT NULL,
  texte_fr VARCHAR(1600) NOT NULL,
  texte_ar VARCHAR(1600) NOT NULL,
  page VARCHAR(50) NULL,
  lue TINYINT(1) NOT NULL DEFAULT 0,
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY chatbot_notification_cle (id_citoyen, cle),
  CONSTRAINT chatbot_notification_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen (id_citoyen) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Conversation du citoyen connecté, affichée de nouveau dans la bulle. Effacée après 24 heures.
CREATE TABLE IF NOT EXISTS chatbot_historique (
  id_historique INT AUTO_INCREMENT PRIMARY KEY,
  id_citoyen INT NOT NULL,
  id_message INT NULL,
  genre VARCHAR(10) NOT NULL,
  contenu MEDIUMTEXT NOT NULL,
  sens VARCHAR(4) NOT NULL DEFAULT 'auto',
  date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY chatbot_historique_date (date_creation),
  KEY chatbot_historique_citoyen (id_citoyen, id_historique),
  CONSTRAINT chatbot_historique_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen (id_citoyen) ON DELETE CASCADE,
  CONSTRAINT chatbot_historique_message FOREIGN KEY (id_message) REFERENCES chatbot_message (id_message) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dernier statut connu de chaque dossier : seul un changement après ce point donne une notification.
CREATE TABLE IF NOT EXISTS chatbot_etat (
  id_citoyen INT NOT NULL,
  cle VARCHAR(40) NOT NULL,
  statut VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_citoyen, cle),
  CONSTRAINT chatbot_etat_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen (id_citoyen) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;