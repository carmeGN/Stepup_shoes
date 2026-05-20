<?php
// api/ordini.php — Gestione ordini del cliente loggato
// POST /api/ordini.php              → crea un nuovo ordine (checkout carrello)
// GET  /api/ordini.php              → lista ordini del cliente loggato
// GET  /api/ordini.php?id=3         → dettaglio ordine (solo se è del cliente)

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';

setCorsHeaders();

$clienteId = requireAuth();
$db        = getDB();
$method    = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    creaOrdine($db, $clienteId);
} elseif ($method === 'GET') {
    if (isset($_GET['id'])) {
        dettaglioOrdine($db, $clienteId, (int) $_GET['id']);
    } else {
        listaOrdini($db, $clienteId);
    }
} else {
    jsonResponse(['error' => 'Metodo non consentito.'], 405);
}

// ─── CREA ORDINE ──────────────────────────────────────────────────────────────
function creaOrdine(PDO $db, int $clienteId): void {
    $data = getJsonBody();
    requireFields($data, ['items', 'metodo_pagamento']);

    $items           = $data['items'];           // [{ variante_id, quantita }, …]
    $metodoPagamento = trim($data['metodo_pagamento']);
    $note            = $data['note'] ?? null;

    if (!is_array($items) || count($items) === 0) {
        jsonResponse(['error' => 'Il carrello è vuoto.'], 400);
    }

    $db->beginTransaction();

    try {
        $totale = 0.0;
        $righe  = [];

        foreach ($items as $item) {
            if (empty($item['variante_id']) || empty($item['quantita'])) {
                throw new Exception('Ogni item deve avere variante_id e quantita.');
            }

            $varianteId = (int) $item['variante_id'];
            $quantita   = (int) $item['quantita'];

            // Verifica variante + prezzo del prodotto padre
            $stmt = $db->prepare(
                'SELECT vp.id, vp.sku, p.prezzo, p.nome AS prodotto_nome,
                        COALESCE(m.quantita, 0) AS disponibile
                 FROM varianti_prodotto vp
                 JOIN prodotti p ON p.id = vp.prodotto_id AND p.attivo = 1
                 LEFT JOIN magazzino m ON m.variante_id = vp.id
                 WHERE vp.id = ?'
            );
            $stmt->execute([$varianteId]);
            $variante = $stmt->fetch();

            if (!$variante) {
                throw new Exception("Variante ID $varianteId non trovata o prodotto non attivo.");
            }
            if ($variante['disponibile'] < $quantita) {
                throw new Exception(
                    "Disponibilità insufficiente per {$variante['prodotto_nome']} (disponibili: {$variante['disponibile']})."
                );
            }

            $prezzoUnitario = (float) $variante['prezzo'];
            $totale        += $prezzoUnitario * $quantita;
            $righe[]        = [
                'variante_id'     => $varianteId,
                'quantita'        => $quantita,
                'prezzo_unitario' => $prezzoUnitario,
            ];
        }

        // Inserisci l'ordine
        $stmt = $db->prepare(
            'INSERT INTO ordini (cliente_id, stato, totale, metodo_pagamento, note)
             VALUES (?, \'in attesa\', ?, ?, ?)'
        );
        $stmt->execute([$clienteId, round($totale, 2), $metodoPagamento, $note]);
        $ordineId = (int) $db->lastInsertId();

        // Inserisci le righe e scala il magazzino
        $stmtRiga = $db->prepare(
            'INSERT INTO dettagli_ordine (ordine_id, variante_id, quantita, prezzo_unitario)
             VALUES (?, ?, ?, ?)'
        );
        $stmtMag = $db->prepare(
            'UPDATE magazzino SET quantita = quantita - ? WHERE variante_id = ?'
        );

        foreach ($righe as $r) {
            $stmtRiga->execute([$ordineId, $r['variante_id'], $r['quantita'], $r['prezzo_unitario']]);
            $stmtMag->execute([$r['quantita'], $r['variante_id']]);
        }

        $db->commit();

        jsonResponse([
            'message'  => 'Ordine creato con successo!',
            'ordine_id' => $ordineId,
            'totale'   => round($totale, 2),
        ], 201);

    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(['error' => $e->getMessage()], 422);
    }
}

// ─── LISTA ORDINI ─────────────────────────────────────────────────────────────
function listaOrdini(PDO $db, int $clienteId): void {
    $stmt = $db->prepare(
        'SELECT id, data_ordine, stato, totale, metodo_pagamento, note
         FROM ordini
         WHERE cliente_id = ?
         ORDER BY data_ordine DESC'
    );
    $stmt->execute([$clienteId]);
    jsonResponse($stmt->fetchAll());
}

// ─── DETTAGLIO ORDINE ─────────────────────────────────────────────────────────
function dettaglioOrdine(PDO $db, int $clienteId, int $ordineId): void {
    $stmt = $db->prepare(
        'SELECT id, data_ordine, stato, totale, metodo_pagamento, note
         FROM ordini WHERE id = ? AND cliente_id = ?'
    );
    $stmt->execute([$ordineId, $clienteId]);
    $ordine = $stmt->fetch();

    if (!$ordine) {
        jsonResponse(['error' => 'Ordine non trovato.'], 404);
    }

    // Righe dettaglio
    $stmt = $db->prepare(
        'SELECT do.id, do.quantita, do.prezzo_unitario,
                vp.taglia, vp.colore, vp.sku,
                p.nome AS prodotto_nome, p.marca
         FROM dettagli_ordine do
         JOIN varianti_prodotto vp ON vp.id = do.variante_id
         JOIN prodotti p ON p.id = vp.prodotto_id
         WHERE do.ordine_id = ?'
    );
    $stmt->execute([$ordineId]);
    $ordine['items'] = $stmt->fetchAll();

    jsonResponse($ordine);
}
