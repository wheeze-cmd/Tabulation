-- DTech Multi-Event Dynamic Tabulation System | tabulation_database.sql | import via phpMyAdmin > Import
CREATE DATABASE IF NOT EXISTS dtech_tabulation CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dtech_tabulation;

CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','judge','scorer') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS app_settings (
  setting_key VARCHAR(100) PRIMARY KEY,
  setting_value TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE events (
  event_id INT AUTO_INCREMENT PRIMARY KEY,
  event_title VARCHAR(150) NOT NULL,
  event_type ENUM('Criteria_Judging','Sports_Tournament') NOT NULL,
  department VARCHAR(100) DEFAULT NULL,
  status ENUM('Draft','Active','Closed') NOT NULL DEFAULT 'Draft',
  reveal_winners TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE event_criteria (
  criteria_id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  portion_name VARCHAR(100) NOT NULL,
  criteria_name VARCHAR(150) NOT NULL,
  weight_percent DECIMAL(5,2) NOT NULL,
  max_score DECIMAL(6,2) NOT NULL DEFAULT 100,
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE contestants (
  contestant_id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  entry_number INT NOT NULL,
  contestant_name VARCHAR(150) NOT NULL,
  lrn VARCHAR(20) DEFAULT NULL,
  grade_section VARCHAR(60) DEFAULT NULL,
  picture_path VARCHAR(255) DEFAULT NULL,
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE event_judges (
  assignment_id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  judge_id INT NOT NULL,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  locked_at DATETIME DEFAULT NULL,
  UNIQUE KEY uq_assign (event_id, judge_id),
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  FOREIGN KEY (judge_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE event_scorers (
  assignment_id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  scorer_id INT NOT NULL,
  UNIQUE KEY uq_event_scorer (event_id, scorer_id),
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  FOREIGN KEY (scorer_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE judge_scores (
  score_id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  judge_id INT NOT NULL,
  contestant_id INT NOT NULL,
  criteria_id INT NOT NULL,
  raw_score DECIMAL(6,2) NOT NULL,
  weighted_score DECIMAL(7,4) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_score (judge_id, contestant_id, criteria_id),
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  FOREIGN KEY (judge_id) REFERENCES users(user_id) ON DELETE CASCADE,
  FOREIGN KEY (contestant_id) REFERENCES contestants(contestant_id) ON DELETE CASCADE,
  FOREIGN KEY (criteria_id) REFERENCES event_criteria(criteria_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE sports_standings (
  standing_id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  contestant_id INT NOT NULL,
  sport_category VARCHAR(100) NOT NULL,
  medal ENUM('Gold','Silver','Bronze') NOT NULL,
  points_earned INT NOT NULL DEFAULT 0,
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  FOREIGN KEY (contestant_id) REFERENCES contestants(contestant_id) ON DELETE CASCADE
) ENGINE=InnoDB;

DELIMITER $$
-- weighted_score = (raw_score / max_score) * weight_percent
CREATE TRIGGER trg_scores_bi BEFORE INSERT ON judge_scores FOR EACH ROW
BEGIN
  SET NEW.weighted_score = (NEW.raw_score / (SELECT max_score FROM event_criteria WHERE criteria_id = NEW.criteria_id))
                         * (SELECT weight_percent FROM event_criteria WHERE criteria_id = NEW.criteria_id);
END$$
-- same rule when a judge edits an existing score (auto-save upsert)
CREATE TRIGGER trg_scores_bu BEFORE UPDATE ON judge_scores FOR EACH ROW
BEGIN
  SET NEW.weighted_score = (NEW.raw_score / (SELECT max_score FROM event_criteria WHERE criteria_id = NEW.criteria_id))
                         * (SELECT weight_percent FROM event_criteria WHERE criteria_id = NEW.criteria_id);
END$$
DELIMITER ;

-- Demo accounts: every password is "password" (change after first login)
INSERT INTO users (full_name, username, password_hash, role) VALUES
('Tabulation Chair','admin','$2y$10$l1uzTdAOTTTjqVmVCZqjjOfH0xhY9NpsiqJlIrFMyxOEmNWB13l6W','admin'),
('Sports Scorer','scorer','$2y$10$l1uzTdAOTTTjqVmVCZqjjOfH0xhY9NpsiqJlIrFMyxOEmNWB13l6W','scorer'),
('Judge 1','judge1','$2y$10$l1uzTdAOTTTjqVmVCZqjjOfH0xhY9NpsiqJlIrFMyxOEmNWB13l6W','judge'),
('Judge 2','judge2','$2y$10$l1uzTdAOTTTjqVmVCZqjjOfH0xhY9NpsiqJlIrFMyxOEmNWB13l6W','judge'),
('Judge 3','judge3','$2y$10$l1uzTdAOTTTjqVmVCZqjjOfH0xhY9NpsiqJlIrFMyxOEmNWB13l6W','judge');
