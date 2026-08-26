-- MediLink — Web-Based Healthcare Management Platform
-- Database schema: 14 tables, matching the project proposal's data model.

CREATE DATABASE IF NOT EXISTS medilink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE medilink;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. users — central authentication layer with role-based routing
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120) NOT NULL,
    email           VARCHAR(160) NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('patient', 'doctor', 'admin') NOT NULL,
    phone           VARCHAR(30) NULL,
    status          ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. specialties — normalised list of medical specialties
-- ---------------------------------------------------------------------
CREATE TABLE specialties (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name    VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. patients — patient-specific profile data
-- ---------------------------------------------------------------------
CREATE TABLE patients (
    user_id         INT UNSIGNED PRIMARY KEY,
    date_of_birth   DATE NULL,
    gender          ENUM('male', 'female', 'other') NULL,
    address         VARCHAR(255) NULL,
    blood_group     VARCHAR(5) NULL,
    CONSTRAINT fk_patients_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. doctors — practice profile; availability stored as JSON per proposal
-- ---------------------------------------------------------------------
CREATE TABLE doctors (
    user_id                INT UNSIGNED PRIMARY KEY,
    specialty_id           INT UNSIGNED NOT NULL,
    license_no             VARCHAR(60) NOT NULL,
    bio                    TEXT NULL,
    consultation_fee       DECIMAL(10,2) NOT NULL DEFAULT 0,
    availability_json      JSON NULL COMMENT 'e.g. {"mon":["09:00-12:00"],"wed":["14:00-17:00"]}',
    verification_status    ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    rating_avg              DECIMAL(3,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_doctors_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_doctors_specialty FOREIGN KEY (specialty_id) REFERENCES specialties(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. doctor_verifications — verification requests reviewed by admins
-- ---------------------------------------------------------------------
CREATE TABLE doctor_verifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id       INT UNSIGNED NOT NULL,
    document_path   VARCHAR(255) NULL,
    status          ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewed_by     INT UNSIGNED NULL,
    reviewed_at     DATETIME NULL,
    submitted_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_verif_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_verif_admin FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. appointments — booking core
-- ---------------------------------------------------------------------
CREATE TABLE appointments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id      INT UNSIGNED NOT NULL,
    doctor_id       INT UNSIGNED NOT NULL,
    scheduled_at    DATETIME NOT NULL,
    mode            ENUM('online', 'in_person') NOT NULL DEFAULT 'online',
    status          ENUM('pending_payment', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending_payment',
    reason          VARCHAR(255) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES patients(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. consultations — a live chat/video session tied to an appointment
-- ---------------------------------------------------------------------
CREATE TABLE consultations (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id  INT UNSIGNED NOT NULL UNIQUE,
    room_id         VARCHAR(64) NOT NULL UNIQUE,
    status          ENUM('waiting', 'active', 'ended') NOT NULL DEFAULT 'waiting',
    started_at      DATETIME NULL,
    ended_at        DATETIME NULL,
    CONSTRAINT fk_consult_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. messages — AJAX-powered in-session chat
-- ---------------------------------------------------------------------
CREATE TABLE messages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT UNSIGNED NOT NULL,
    sender_id       INT UNSIGNED NOT NULL,
    body            TEXT NOT NULL,
    sent_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_msg_consult FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE,
    CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. prescriptions — header record (built via PrescriptionBuilder)
-- ---------------------------------------------------------------------
CREATE TABLE prescriptions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id  INT UNSIGNED NOT NULL,
    doctor_id       INT UNSIGNED NOT NULL,
    patient_id      INT UNSIGNED NOT NULL,
    notes           TEXT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_presc_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    CONSTRAINT fk_presc_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_presc_patient FOREIGN KEY (patient_id) REFERENCES patients(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 10. prescription_items — normalised multi-medicine lines
-- ---------------------------------------------------------------------
CREATE TABLE prescription_items (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT UNSIGNED NOT NULL,
    medicine_name   VARCHAR(150) NOT NULL,
    dosage          VARCHAR(60) NOT NULL,
    frequency       VARCHAR(60) NOT NULL,
    duration        VARCHAR(60) NOT NULL,
    CONSTRAINT fk_item_presc FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 11. payments — four Bangladesh-specific methods
-- ---------------------------------------------------------------------
CREATE TABLE payments (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id      INT UNSIGNED NOT NULL,
    patient_id          INT UNSIGNED NOT NULL,
    amount              DECIMAL(10,2) NOT NULL,
    method              ENUM('card', 'bkash', 'nagad', 'rocket') NOT NULL,
    status              ENUM('pending', 'success', 'failed') NOT NULL DEFAULT 'pending',
    transaction_ref     VARCHAR(80) NULL,
    paid_at             DATETIME NULL,
    CONSTRAINT fk_pay_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_patient FOREIGN KEY (patient_id) REFERENCES patients(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 12. reviews — patient ratings of doctors
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id       INT UNSIGNED NOT NULL,
    patient_id      INT UNSIGNED NOT NULL,
    appointment_id  INT UNSIGNED NOT NULL UNIQUE,
    rating          TINYINT UNSIGNED NOT NULL,
    comment         VARCHAR(500) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_review_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_review_patient FOREIGN KEY (patient_id) REFERENCES patients(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_review_appt FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 13. notifications — in-app notification feed (Observer + Decorator output)
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    type            VARCHAR(50) NOT NULL,
    title           VARCHAR(150) NOT NULL,
    message         TEXT NOT NULL,
    is_read         TINYINT(1) NOT NULL DEFAULT 0,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 14. audit_logs — admin/system action trail
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id        INT UNSIGNED NULL,
    action          VARCHAR(100) NOT NULL,
    details         VARCHAR(500) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Seed data
-- ---------------------------------------------------------------------
INSERT INTO specialties (name) VALUES
    ('General Physician'), ('Cardiologist'), ('Dermatologist'),
    ('Pediatrician'), ('Gynecologist'), ('Neurologist'),
    ('Orthopedic'), ('Psychiatrist'), ('ENT Specialist'), ('Dentist');

-- The default admin account is created by running `php database/seed.php`
-- after this schema is imported (password_hash() needs PHP to run, not SQL).
