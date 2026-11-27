-- ============================================================
-- GESTION RH SANTE — Schéma de base de données
-- MySQL 8 / InnoDB / utf8mb4_unicode_ci
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------- 1. ROLES ----------
CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    libelle VARCHAR(100) NOT NULL,
    description TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 2. PERMISSIONS ----------
CREATE TABLE permissions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) NOT NULL UNIQUE,
    libelle VARCHAR(150) NOT NULL,
    module VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 3. ROLE_PERMISSIONS ----------
CREATE TABLE role_permissions (
    role_id INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_rp_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_perm FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 4. SERVICES ----------
CREATE TABLE services (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    description TEXT NULL,
    localisation VARCHAR(150) NULL,
    responsable_user_id INT UNSIGNED NULL,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_services_statut (statut),
    INDEX idx_services_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 5. USERS ----------
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    avatar VARCHAR(255) NULL,
    statut ENUM('actif','suspendu','inactif') NOT NULL DEFAULT 'actif',
    agent_id INT UNSIGNED NULL,
    last_login_at DATETIME NULL,
    last_login_ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_statut (statut),
    INDEX idx_users_nom (nom, prenom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FK différée services.responsable_user_id
ALTER TABLE services
    ADD CONSTRAINT fk_services_responsable
    FOREIGN KEY (responsable_user_id) REFERENCES users(id) ON DELETE SET NULL;

-- ---------- 6. USER_ROLES ----------
CREATE TABLE user_roles (
    user_id INT UNSIGNED NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    CONSTRAINT fk_ur_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ur_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 7. CATEGORIES_PROFESSIONNELLES ----------
CREATE TABLE categories_professionnelles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    libelle VARCHAR(150) NOT NULL,
    description TEXT NULL,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 8. FONCTIONS ----------
CREATE TABLE fonctions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    libelle VARCHAR(150) NOT NULL,
    description TEXT NULL,
    categorie_id INT UNSIGNED NULL,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_fonctions_cat FOREIGN KEY (categorie_id)
        REFERENCES categories_professionnelles(id) ON DELETE SET NULL,
    INDEX idx_fonctions_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 9. AGENTS ----------
CREATE TABLE agents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    matricule VARCHAR(30) NOT NULL UNIQUE,
    photo VARCHAR(255) NULL,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    date_naissance DATE NULL,
    lieu_naissance VARCHAR(150) NULL,
    sexe ENUM('M','F','autre') NULL,
    nationalite VARCHAR(80) NULL,
    adresse VARCHAR(255) NULL,
    telephone VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    contact_urgence_nom VARCHAR(150) NULL,
    contact_urgence_tel VARCHAR(30) NULL,

    categorie_id INT UNSIGNED NULL,
    fonction_id INT UNSIGNED NULL,
    specialite VARCHAR(150) NULL,
    service_actuel_id INT UNSIGNED NULL,
    type_contrat ENUM('titulaire','contractuel','vacataire','stagiaire','autre') NULL,
    date_recrutement DATE NULL,
    date_prise_fonction DATE NULL,
    matricule_externe VARCHAR(50) NULL,
    numero_inscription_pro VARCHAR(80) NULL,
    statut ENUM('actif','suspendu','conge','inactif','archive') NOT NULL DEFAULT 'actif',

    date_debut_contrat DATE NULL,
    date_fin_contrat DATE NULL,
    situation_administrative VARCHAR(150) NULL,

    archived_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_agents_cat FOREIGN KEY (categorie_id)
        REFERENCES categories_professionnelles(id) ON DELETE SET NULL,
    CONSTRAINT fk_agents_fonction FOREIGN KEY (fonction_id)
        REFERENCES fonctions(id) ON DELETE SET NULL,
    CONSTRAINT fk_agents_service FOREIGN KEY (service_actuel_id)
        REFERENCES services(id) ON DELETE SET NULL,

    INDEX idx_agents_nom (nom, prenom),
    INDEX idx_agents_statut (statut),
    INDEX idx_agents_service (service_actuel_id),
    INDEX idx_agents_categorie (categorie_id),
    INDEX idx_agents_fonction (fonction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FK différée users.agent_id
ALTER TABLE users
    ADD CONSTRAINT fk_users_agent
    FOREIGN KEY (agent_id) REFERENCES agents(id) ON DELETE SET NULL;

-- ---------- 10. AFFECTATIONS ----------
CREATE TABLE affectations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id INT UNSIGNED NOT NULL,
    service_origine_id INT UNSIGNED NULL,
    service_destination_id INT UNSIGNED NOT NULL,
    fonction_id INT UNSIGNED NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NULL,
    motif VARCHAR(255) NULL,
    decision_reference VARCHAR(80) NULL,
    valide_par_user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_aff_agent FOREIGN KEY (agent_id)
        REFERENCES agents(id) ON DELETE CASCADE,
    CONSTRAINT fk_aff_origine FOREIGN KEY (service_origine_id)
        REFERENCES services(id) ON DELETE SET NULL,
    CONSTRAINT fk_aff_destination FOREIGN KEY (service_destination_id)
        REFERENCES services(id) ON DELETE RESTRICT,
    CONSTRAINT fk_aff_fonction FOREIGN KEY (fonction_id)
        REFERENCES fonctions(id) ON DELETE SET NULL,
    CONSTRAINT fk_aff_valide FOREIGN KEY (valide_par_user_id)
        REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_aff_agent (agent_id),
    INDEX idx_aff_date (date_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 11. DOCUMENTS_AGENTS ----------
CREATE TABLE documents_agents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id INT UNSIGNED NOT NULL,
    type_document VARCHAR(80) NOT NULL,
    titre VARCHAR(150) NOT NULL,
    chemin_fichier VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NULL,
    taille_octets INT UNSIGNED NULL,
    uploaded_by_user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_doc_agent FOREIGN KEY (agent_id)
        REFERENCES agents(id) ON DELETE CASCADE,
    CONSTRAINT fk_doc_uploader FOREIGN KEY (uploaded_by_user_id)
        REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_doc_agent (agent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 12. TYPES_CONGES ----------
CREATE TABLE types_conges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    libelle VARCHAR(150) NOT NULL,
    jours_max_annuel INT UNSIGNED NULL,
    paye TINYINT(1) NOT NULL DEFAULT 1,
    justificatif_requis TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Types de départ ; adapter les modalités de rémunération et justificatifs à la politique de la structure.
INSERT INTO types_conges (code, libelle, jours_max_annuel, paye, justificatif_requis, statut) VALUES
    ('ANNUEL', 'Congé annuel', NULL, 1, 0, 'actif'),
    ('MALADIE', 'Congé pour raison de santé', NULL, 1, 1, 'actif'),
    ('EXCEPTIONNEL', 'Congé exceptionnel', NULL, 1, 1, 'actif')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

-- ---------- 13. DEMANDES_CONGES ----------
CREATE TABLE demandes_conges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id INT UNSIGNED NOT NULL,
    type_conge_id INT UNSIGNED NOT NULL,
    date_debut DATE NOT NULL,
    date_fin DATE NOT NULL,
    nb_jours DECIMAL(5,1) NOT NULL,
    motif TEXT NULL,
    justificatif_path VARCHAR(255) NULL,
    statut ENUM('en_attente','approuvee','refusee','annulee') NOT NULL DEFAULT 'en_attente',
    valide_par_user_id INT UNSIGNED NULL,
    date_validation DATETIME NULL,
    motif_rejet TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_dc_agent FOREIGN KEY (agent_id)
        REFERENCES agents(id) ON DELETE CASCADE,
    CONSTRAINT fk_dc_type FOREIGN KEY (type_conge_id)
        REFERENCES types_conges(id) ON DELETE RESTRICT,
    CONSTRAINT fk_dc_valide FOREIGN KEY (valide_par_user_id)
        REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_dc_agent (agent_id),
    INDEX idx_dc_statut (statut),
    INDEX idx_dc_dates (date_debut, date_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 14. SOLDES_CONGES ----------
CREATE TABLE soldes_conges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id INT UNSIGNED NOT NULL,
    type_conge_id INT UNSIGNED NOT NULL,
    annee YEAR NOT NULL,
    jours_acquis DECIMAL(5,1) NOT NULL DEFAULT 0,
    jours_pris DECIMAL(5,1) NOT NULL DEFAULT 0,
    jours_reportes DECIMAL(5,1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_solde (agent_id, type_conge_id, annee),
    CONSTRAINT fk_sc_agent FOREIGN KEY (agent_id)
        REFERENCES agents(id) ON DELETE CASCADE,
    CONSTRAINT fk_sc_type FOREIGN KEY (type_conge_id)
        REFERENCES types_conges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 15. TYPES_ABSENCES ----------
CREATE TABLE types_absences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    libelle VARCHAR(150) NOT NULL,
    justifiee TINYINT(1) NOT NULL DEFAULT 0,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 16. PRESENCES ----------
CREATE TABLE presences (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NULL,
    date_presence DATE NOT NULL,
    statut ENUM('present','retard','absent_justifie','absent_non_justifie','mission','conge','repos','garde')
        NOT NULL DEFAULT 'present',
    heure_arrivee TIME NULL,
    heure_depart TIME NULL,
    minutes_retard INT UNSIGNED NOT NULL DEFAULT 0,
    type_absence_id INT UNSIGNED NULL,
    justification TEXT NULL,
    saisi_par_user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_presence (agent_id, date_presence),
    CONSTRAINT fk_pres_agent FOREIGN KEY (agent_id)
        REFERENCES agents(id) ON DELETE CASCADE,
    CONSTRAINT fk_pres_service FOREIGN KEY (service_id)
        REFERENCES services(id) ON DELETE SET NULL,
    CONSTRAINT fk_pres_type_abs FOREIGN KEY (type_absence_id)
        REFERENCES types_absences(id) ON DELETE SET NULL,
    CONSTRAINT fk_pres_saisi FOREIGN KEY (saisi_par_user_id)
        REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_pres_date (date_presence),
    INDEX idx_pres_service (service_id),
    INDEX idx_pres_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 17. HORAIRES ----------
CREATE TABLE horaires (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    libelle VARCHAR(80) NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    duree_heures DECIMAL(4,1) NOT NULL,
    type ENUM('matin','apres_midi','nuit','journee','repos') NOT NULL,
    statut ENUM('actif','inactif') NOT NULL DEFAULT 'actif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO horaires (code, libelle, heure_debut, heure_fin, duree_heures, type, statut) VALUES
    ('MATIN', 'Matin', '07:00:00', '14:00:00', 7.0, 'matin', 'actif'),
    ('APRES_MIDI', 'Après-midi', '14:00:00', '21:00:00', 7.0, 'apres_midi', 'actif'),
    ('NUIT', 'Nuit', '21:00:00', '07:00:00', 10.0, 'nuit', 'actif'),
    ('JOURNEE', 'Journée', '08:00:00', '17:00:00', 9.0, 'journee', 'actif'),
    ('REPOS', 'Repos', '00:00:00', '00:00:00', 0.0, 'repos', 'actif')
ON DUPLICATE KEY UPDATE libelle = VALUES(libelle);

-- ---------- 18. PLANNINGS ----------
CREATE TABLE plannings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    horaire_id INT UNSIGNED NOT NULL,
    date_planning DATE NOT NULL,
    equipe VARCHAR(50) NULL,
    notes TEXT NULL,
    created_by_user_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_planning (agent_id, date_planning, horaire_id),
    CONSTRAINT fk_pl_agent FOREIGN KEY (agent_id)
        REFERENCES agents(id) ON DELETE CASCADE,
    CONSTRAINT fk_pl_service FOREIGN KEY (service_id)
        REFERENCES services(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pl_horaire FOREIGN KEY (horaire_id)
        REFERENCES horaires(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pl_creator FOREIGN KEY (created_by_user_id)
        REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_pl_date (date_planning),
    INDEX idx_pl_agent_date (agent_id, date_planning)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 19. GARDES ----------
CREATE TABLE gardes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    agent_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    date_garde DATE NOT NULL,
    heure_debut TIME NOT NULL,
    heure_fin TIME NOT NULL,
    type_garde ENUM('jour','nuit') NOT NULL,
    responsable_user_id INT UNSIGNED NULL,
    statut ENUM('planifiee','effectuee','annulee') NOT NULL DEFAULT 'planifiee',
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_garde (agent_id, date_garde, type_garde),
    CONSTRAINT fk_gd_agent FOREIGN KEY (agent_id)
        REFERENCES agents(id) ON DELETE CASCADE,
    CONSTRAINT fk_gd_service FOREIGN KEY (service_id)
        REFERENCES services(id) ON DELETE RESTRICT,
    CONSTRAINT fk_gd_responsable FOREIGN KEY (responsable_user_id)
        REFERENCES users(id) ON DELETE SET NULL,

    INDEX idx_gd_date (date_garde),
    INDEX idx_gd_service (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 20. NOTIFICATIONS ----------
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    type VARCHAR(50) NOT NULL,
    titre VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    lien VARCHAR(255) NULL,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_notif_user_lu (user_id, lu, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 21. HISTORIQUE_ACTIONS ----------
CREATE TABLE historique_actions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(80) NOT NULL,
    entite VARCHAR(80) NULL,
    entite_id INT UNSIGNED NULL,
    ip VARCHAR(45) NULL,
    user_agent VARCHAR(255) NULL,
    details JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_hist_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_hist_user (user_id),
    INDEX idx_hist_entite (entite, entite_id),
    INDEX idx_hist_date (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 22. PARAMETRES ----------
CREATE TABLE parametres (
    cle VARCHAR(80) NOT NULL PRIMARY KEY,
    valeur TEXT NULL,
    description VARCHAR(255) NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- 23. JOURS_FERIES ----------
CREATE TABLE jours_feries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    date_ferie DATE NOT NULL UNIQUE,
    libelle VARCHAR(150) NOT NULL,
    recurrent TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;