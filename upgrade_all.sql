-- LearnShare: upgrade ANY older olms_db to the newest version in ONE import (keeps users and materials).
-- phpMyAdmin: open http://localhost/phpmyadmin, click the olms_db database, open the Import tab, choose this file, click Import.
-- It is safe to run more than once.
USE olms_db;

DROP PROCEDURE IF EXISTS ls_add_col;
DELIMITER $$
CREATE PROCEDURE ls_add_col(IN t VARCHAR(64), IN c VARCHAR(64), IN def VARCHAR(255))
BEGIN
  IF NOT EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = t AND COLUMN_NAME = c) THEN
    SET @s = CONCAT('ALTER TABLE `', t, '` ADD COLUMN `', c, '` ', def);
    PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
  END IF;
END$$
DELIMITER ;

CALL ls_add_col('users', 'university_id', 'VARCHAR(20) NULL UNIQUE');
CALL ls_add_col('users', 'department', "VARCHAR(120) DEFAULT ''");
CALL ls_add_col('users', 'bio', 'TEXT');
CALL ls_add_col('users', 'photo', 'VARCHAR(255) NULL');
CALL ls_add_col('materials', 'file_type', 'VARCHAR(10) NULL');
CALL ls_add_col('materials', 'rejection_note', 'VARCHAR(500) DEFAULT NULL');
CALL ls_add_col('materials', 'downloads', 'INT NOT NULL DEFAULT 0');
CALL ls_add_col('materials', 'reviewed_at', 'DATETIME DEFAULT NULL');
CALL ls_add_col('materials', 'reviewed_by', 'INT DEFAULT NULL');
DROP PROCEDURE ls_add_col;

UPDATE materials SET file_type = LOWER(SUBSTRING_INDEX(original_name, '.', -1)) WHERE file_type IS NULL;

CREATE TABLE IF NOT EXISTS departments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL UNIQUE
);
CREATE TABLE IF NOT EXISTS courses (
 id INT AUTO_INCREMENT PRIMARY KEY,
 code VARCHAR(20) NOT NULL DEFAULT '',
 name VARCHAR(150) NOT NULL,
 dept_id INT NOT NULL,
 UNIQUE KEY uq_course (name, dept_id),
 FOREIGN KEY (dept_id) REFERENCES departments(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS downloads (
 id INT AUTO_INCREMENT PRIMARY KEY,
 material_id INT NOT NULL,
 user_id INT NOT NULL,
 downloaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS material_files (
 id INT AUTO_INCREMENT PRIMARY KEY,
 material_id INT NOT NULL,
 file_name VARCHAR(255) NOT NULL,
 original_name VARCHAR(255) NOT NULL,
 mime_type VARCHAR(120) NOT NULL,
 file_type VARCHAR(10) NULL,
 file_size INT NOT NULL,
 FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS ratings (
 material_id INT NOT NULL,
 user_id INT NOT NULL,
 stars TINYINT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (material_id, user_id),
 FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS favorites (
 material_id INT NOT NULL,
 user_id INT NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (material_id, user_id),
 FOREIGN KEY (material_id) REFERENCES materials(id) ON DELETE CASCADE,
 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT IGNORE INTO departments (name) VALUES
 ('Computer Science'), ('Information Technology'), ('Civil Engineering'),
 ('Electrical Engineering'), ('Natural Sciences');
INSERT IGNORE INTO departments (name) SELECT DISTINCT department FROM materials WHERE department <> '';
INSERT IGNORE INTO courses (code, name, dept_id) VALUES
 ('CoSc3051', 'Web Programming', 1),
 ('CoSc3061', 'Software Engineering', 1),
 ('CoSc2041', 'Operating Systems', 1),
 ('CoSc3021', 'Automata and Complexity Theory', 1),
 ('ECEg3011', 'Microprocessors', 4);
INSERT IGNORE INTO courses (name, dept_id)
 SELECT DISTINCT m.course, d.id FROM materials m JOIN departments d ON d.name = m.department WHERE m.course <> '';

-- every existing material gets its current file listed in material_files
INSERT INTO material_files (material_id, file_name, original_name, mime_type, file_type, file_size)
 SELECT id, file_name, original_name, mime_type, file_type, file_size FROM materials
 WHERE id NOT IN (SELECT material_id FROM material_files);

-- make department spellings match the official names (upper/lower case, extra spaces)
UPDATE users u JOIN departments d ON LOWER(TRIM(u.department)) = LOWER(d.name) SET u.department = d.name;
