-- ============================================================
-- VocLab
-- Initial database schema
-- MySQL / MariaDB
-- Charset: utf8mb4
--
-- Application scope:
-- - Authenticated users
-- - Vocabulary upload from CSV/TSV templates
-- - RDF vocabulary import (Turtle, N-Triples and RDF/XML)
-- - Persistent RDF import reports
-- - Vocabulary validation, visualization and SKOS export
-- - Optional public visibility for valid vocabularies
-- ============================================================


-- ------------------------------------------------------------
-- Optional: create and select the database.
-- Uncomment these lines when setting up the database from scratch.
-- ------------------------------------------------------------
-- CREATE USER voclab_user@'localhost' IDENTIFIED BY '<password>';
-- CREATE DATABASE IF NOT EXISTS voclab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ;
-- GRANT ALL  ON voclab.*  TO 'voclab_user'@'localhost' with grant option;
--
-- USE voclab;


-- ============================================================
-- 1. Users table
--
-- username:
--   Short identifier used for login.
--
-- full_name:
--   Full name or display name of the user.
--
-- email:
--   Email address used as an alternative login identifier.
--
-- password_hash:
--   Password hash generated with PHP password_hash().
--   It may initially be left as an empty string for the administrator
--   account, so the application can request the initial password on
--   first execution.
--
-- role:
--   admin -> global administrator
--   user  -> regular user
--
-- preferred_language:
--   Preferred interface language for the user.
-- ============================================================

CREATE TABLE voclab_users (
	id INT AUTO_INCREMENT PRIMARY KEY,

	username VARCHAR(100) NOT NULL UNIQUE,
	full_name VARCHAR(150) NOT NULL,
	email VARCHAR(255) NOT NULL UNIQUE,
	password_hash VARCHAR(255) NOT NULL DEFAULT '',
	role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
	preferred_language VARCHAR(20) NOT NULL DEFAULT 'es',
	session_version INT UNSIGNED NOT NULL DEFAULT 0,

	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

	INDEX idx_voclab_users_username (username),
	INDEX idx_voclab_users_email (email),
	INDEX idx_voclab_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 2. Vocabularies table
--
-- Each record represents one vocabulary uploaded from a tabular
-- template or imported from an RDF document.
--
-- created_by:
--   User who originally created the vocabulary.
--   This user is considered the vocabulary owner.
--   The owner and administrators can modify metadata,
--   replace the source file, manage user permissions
--   and delete the vocabulary.
--
-- title:
--   Vocabulary title.
--
-- description:
--   General description of the vocabulary.
--
-- base_uri:
--   Base URI used to build resource URIs when exporting to SKOS/RDF.
--
-- prefix:
--   Optional compact prefix used when exporting vocabulary resources.
--
-- available_languages:
--   Comma-separated list of languages allowed in the vocabulary.
--   Example: es,en,fr
--
-- original_filename:
--   Original name of the uploaded or imported source file.
--
-- source_format:
--   Internal tabular source format: csv or tsv.
--   RDF documents are converted to CSV during import.
--
-- source_content:
--   Complete internal tabular vocabulary content stored as text.
--
-- import_report:
--   JSON report of the most recent successful RDF import.
--   Contains the original filename, RDF format, import timestamp,
--   validation status, import statistics and warnings.
--
--   NULL indicates that no RDF import report is available.
--   Manual vocabulary editing preserves the report.
--   Replacing the source file with a tabular file clears the report.
--   A new successful RDF import replaces the previous report.
--
-- validation_status:
--   pending -> uploaded but not yet validated
--   valid   -> successfully validated
--   invalid -> validation completed with errors
--
-- is_public:
--   0 -> private
--   1 -> public
--
-- If is_public = 1, the vocabulary can be viewed without login.
-- Public visibility does not grant permission to edit or delete it.
-- ============================================================

CREATE TABLE voclab_vocabularies (
	id INT AUTO_INCREMENT PRIMARY KEY,
	created_by INT NULL,

	alias VARCHAR(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
	title VARCHAR(255) NOT NULL,
	description TEXT NULL,

	base_uri VARCHAR(500) NOT NULL,
	prefix VARCHAR(50) NULL,
	available_languages TEXT NOT NULL,

	original_filename VARCHAR(255) NULL,
	source_format ENUM('csv', 'tsv') NOT NULL DEFAULT 'tsv',
	source_content LONGTEXT NOT NULL,
	import_report JSON NULL,
	settings JSON NULL,

	validation_status ENUM('pending', 'valid', 'invalid') NOT NULL DEFAULT 'pending',

	is_public TINYINT(1) NOT NULL DEFAULT 0,

	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,

	CONSTRAINT fk_voclab_vocabularies_created_by
		FOREIGN KEY (created_by)
		REFERENCES voclab_users(id)
		ON DELETE SET NULL,
	
	UNIQUE INDEX uq_voclab_vocabularies_alias (alias),
	INDEX idx_voclab_vocabularies_title (title),
	INDEX idx_voclab_vocabularies_status (validation_status),
	INDEX idx_voclab_vocabularies_public (is_public),
	INDEX idx_voclab_vocabularies_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 3. User-vocabulary assignment table
--
-- This table defines which vocabularies are assigned to each user.
--
-- This table stores user assignments to vocabularies.
--
-- Assigned users can:
-- - view the vocabulary
-- - edit concepts and collections
-- - validate vocabulary content
-- - export the vocabulary
-- - view and download import reports
--
-- Assigned users cannot:
-- - modify vocabulary metadata
-- - replace the source file
-- - change public visibility
-- - manage user permissions
-- - delete the vocabulary
--
-- The vocabulary owner is identified by:
-- voclab_vocabularies.created_by
--
-- Owners and administrators have full management permissions.
-- Owners cannot be detached from their own vocabularies
-- through the permission management interface.
--
-- Public visibility is controlled separately through:
-- voclab_vocabularies.is_public
-- ============================================================

CREATE TABLE voclab_vocabulary_users (
	id INT AUTO_INCREMENT PRIMARY KEY,

	vocabulary_id INT NOT NULL,
	user_id INT NOT NULL,

	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

	CONSTRAINT fk_voclab_vocabulary_users_vocabulary
		FOREIGN KEY (vocabulary_id)
		REFERENCES voclab_vocabularies(id)
		ON DELETE CASCADE,

	CONSTRAINT fk_voclab_vocabulary_users_user
		FOREIGN KEY (user_id)
		REFERENCES voclab_users(id)
		ON DELETE CASCADE,

	UNIQUE KEY unique_voclab_vocabulary_user (vocabulary_id, user_id),

	INDEX idx_voclab_vocabulary_users_vocabulary (vocabulary_id),
	INDEX idx_voclab_vocabulary_users_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- 4. Initial administrator account
--
-- password_hash is intentionally left empty ('').
--
-- On first execution, the application checks whether the admin user
-- has an empty password_hash. If it is empty, the application shows
-- the initial password setup page.
--
-- The password is then stored using PHP password_hash().
-- ============================================================

INSERT INTO voclab_users (
	username,
	full_name,
	email,
	password_hash,
	role,
	preferred_language
) VALUES (
	'admin',
	'',
	'',
	'',
	'admin',
	'es'
);



-- ============================================================
-- 5. Password recovery tokens
--
-- This table stores temporary tokens used to reset user passwords.
--
-- For security reasons, only the SHA-256 hash of each token is
-- stored. The original token is sent to the user by email as
-- part of a password reset link.
--
-- Each token is associated with a user account and has an
-- expiration date. Once the password has been reset, the token
-- is deleted to prevent reuse.
-- ============================================================

CREATE TABLE IF NOT EXISTS voclab_password_resets (
	id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
	user_id INT NOT NULL,
	token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
	expires_at DATETIME NOT NULL,
	created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

	UNIQUE KEY uq_password_reset_token (token_hash),
	INDEX idx_password_reset_user (user_id),
	INDEX idx_password_reset_expiration (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



-- ============================================================
-- End of the initial VocLab schema
-- ============================================================




