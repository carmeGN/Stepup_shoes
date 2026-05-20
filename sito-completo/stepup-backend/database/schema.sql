-- database/schema.sql
-- Esegui questo file una volta per creare il database e le tabelle

CREATE DATABASE IF NOT EXISTS stepup_shoes
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE stepup_shoes;

-- ─────────────────────────────────────────
-- CLIENTI
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS clienti (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(100) NOT NULL,
    cognome          VARCHAR(100) NOT NULL,
    email            VARCHAR(255) NOT NULL UNIQUE,
    password_hash    VARCHAR(255) NOT NULL,
    telefono         VARCHAR(20),
    data_nascita     DATE,
    indirizzo        VARCHAR(255),
    data_registrazione DATETIME DEFAULT CURRENT_TIMESTAMP,
    note             TEXT
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- DIPENDENTI
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS dipendenti (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    nome             VARCHAR(100) NOT NULL,
    cognome          VARCHAR(100) NOT NULL,
    ruolo            VARCHAR(100) NOT NULL,
    email            VARCHAR(255) NOT NULL UNIQUE,
    telefono         VARCHAR(20),
    data_assunzione  DATE,
    stipendio        DECIMAL(10,2),
    attivo           TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- PRODOTTI
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS prodotti (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(200) NOT NULL,
    marca       VARCHAR(100),
    categoria   VARCHAR(100),
    prezzo      DECIMAL(10,2) NOT NULL,
    descrizione TEXT,
    attivo      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- VARIANTI PRODOTTO
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS varianti_prodotto (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    prodotto_id INT NOT NULL,
    taglia      VARCHAR(20),
    colore      VARCHAR(50),
    sku         VARCHAR(100) UNIQUE,
    FOREIGN KEY (prodotto_id) REFERENCES prodotti(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- MAGAZZINO
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS magazzino (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    variante_id         INT NOT NULL UNIQUE,
    quantita            INT NOT NULL DEFAULT 0,
    soglia_minima       INT NOT NULL DEFAULT 5,
    ultimo_aggiornamento DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (variante_id) REFERENCES varianti_prodotto(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- ORDINI
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS ordini (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id       INT NOT NULL,
    dipendente_id    INT,
    data_ordine      DATETIME DEFAULT CURRENT_TIMESTAMP,
    stato            ENUM('in attesa','confermato','spedito','consegnato','annullato') DEFAULT 'in attesa',
    totale           DECIMAL(10,2) NOT NULL DEFAULT 0,
    metodo_pagamento VARCHAR(100),
    note             TEXT,
    FOREIGN KEY (cliente_id)    REFERENCES clienti(id),
    FOREIGN KEY (dipendente_id) REFERENCES dipendenti(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- DETTAGLI ORDINE
-- ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS dettagli_ordine (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    ordine_id        INT NOT NULL,
    variante_id      INT NOT NULL,
    quantita         INT NOT NULL DEFAULT 1,
    prezzo_unitario  DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (ordine_id)   REFERENCES ordini(id) ON DELETE CASCADE,
    FOREIGN KEY (variante_id) REFERENCES varianti_prodotto(id)
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- DATI DI ESEMPIO
-- ─────────────────────────────────────────
INSERT INTO prodotti (nome, marca, categoria, prezzo, descrizione) VALUES
('Air Jordan 4',              'Nike', 'Sneakers', 179.99, 'Iconiche Air Jordan 4 in colorazione classica.'),
('Air Jordan 5 Retro',        'Nike', 'Sneakers', 399.99, 'Retro alta performance, edizione limitata.'),
('Air Jordan 1 Retro High',   'Nike', 'Sneakers', 299.99, 'La scarpa che ha cambiato la storia.'),
('Air Jordan x Travis Scott', 'Nike', 'Collab',   499.99, 'Collaborazione esclusiva Travis Scott.'),
('Trophy Room x Air Jordan 7','Nike', 'Collab',   499.99, 'Edizione Trophy Room, pezzi rarissimi.'),
('Lebron Big 9',              'Nike', 'Basketball',199.99,'LeBron James signature shoe.'),
('Air Jordan 3 Retro Purple', 'Nike', 'Sneakers', 399.99, 'Colorazione viola esclusiva.'),
('Off-White x Air Force 1',   'Nike', 'Collab',   799.99, 'Virgil Abloh x Nike, pezzo da collezione.'),
('Air Jordan 9 Retro',        'Nike', 'Sneakers', 299.99, 'Retro classiche anni 90.'),
('Air Jordan 11 Midnight',    'Nike', 'Sneakers', 149.99, 'Colorazione midnight blue.'),
('Stussy x Air Penny',        'Nike', 'Collab',   149.99, 'Collaborazione Stussy edizione limitata.'),
('MB.01 Lo',                  'New Balance', 'Sneakers', 199.99, 'LaMelo Ball signature shoe bassa.');

INSERT INTO dipendenti (nome, cognome, ruolo, email, telefono, data_assunzione, stipendio) VALUES
('Leonardo', 'Raimondi', 'Admin', 'leonardo@stepupshoes.it', '+39 06 1234567', '2025-01-15', 2500.00);
