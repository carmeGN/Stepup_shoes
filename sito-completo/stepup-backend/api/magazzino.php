<?php
// api/magazzino.php — Disponibilità magazzino
// GET /api/magazzino.php?variante_id=3   → disponibilità di una variante
// GET /api/magazzino.php?prodotto_id=1   → disponibilità di tutte le varianti di un prodotto
// GET /api/magazzino.php?sotto_soglia=1  → varianti con quantità sotto la soglia minima (uso interno)

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Metodo non consentito.'], 405);
}

$db = getDB();

// Disponibilità singola variante
if (isset($_GET['variante_id'])) {
    $id   = (int) $_GET['variante_id'];
    $stmt = $db->prepare(
        'SELECT m.variante_id, m.quantita, m.soglia_minima, m.ultimo_aggiornamento,
                vp.taglia, vp.colore, vp.sku
         FROM magazzino m
         JOIN varianti_prodotto vp ON vp.id = m.variante_id
         WHERE m.variante_id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) jsonResponse(['error' => 'Variante non trovata in magazzino.'], 404);
    jsonResponse($row);
}

// Tutte le varianti di un prodotto
if (isset($_GET['prodotto_id'])) {
    $id   = (int) $_GET['prodotto_id'];
    $stmt = $db->prepare(
        'SELECT vp.id AS variante_id, vp.taglia, vp.colore, vp.sku,
                COALESCE(m.quantita, 0) AS quantita,
                COALESCE(m.soglia_minima, 5) AS soglia_minima
         FROM varianti_prodotto vp
         LEFT JOIN magazzino m ON m.variante_id = vp.id
         WHERE vp.prodotto_id = ?
         ORDER BY vp.taglia, vp.colore'
    );
    $stmt->execute([$id]);
    jsonResponse($stmt->fetchAll());
}

// Varianti sotto soglia (riservato ad admin, non protetto qui — aggiungere auth admin)
if (isset($_GET['sotto_soglia'])) {
    $stmt = $db->query(
        'SELECT m.variante_id, m.quantita, m.soglia_minima, m.ultimo_aggiornamento,
                vp.taglia, vp.colore, vp.sku,
                p.nome AS prodotto_nome, p.marca
         FROM magazzino m
         JOIN varianti_prodotto vp ON vp.id = m.variante_id
         JOIN prodotti p ON p.id = vp.prodotto_id
         WHERE m.quantita <= m.soglia_minima
         ORDER BY m.quantita ASC'
    );
    jsonResponse($stmt->fetchAll());
}

jsonResponse(['error' => 'Specifica variante_id, prodotto_id o sotto_soglia.'], 400);
