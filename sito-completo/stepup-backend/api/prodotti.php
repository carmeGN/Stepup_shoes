<?php
// api/prodotti.php — Catalogo prodotti con varianti e disponibilità magazzino
// GET /api/prodotti.php              → lista tutti i prodotti attivi
// GET /api/prodotti.php?id=5         → dettaglio prodotto con varianti
// GET /api/prodotti.php?categoria=Collab  → filtra per categoria
// GET /api/prodotti.php?cerca=jordan → ricerca per nome

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Metodo non consentito.'], 405);
}

$db = getDB();

// ─── Dettaglio singolo prodotto ───────────────────────────────────────────────
if (isset($_GET['id'])) {
    $id = (int) $_GET['id'];

    $stmt = $db->prepare(
        'SELECT id, nome, marca, categoria, prezzo, descrizione
         FROM prodotti WHERE id = ? AND attivo = 1'
    );
    $stmt->execute([$id]);
    $prodotto = $stmt->fetch();

    if (!$prodotto) {
        jsonResponse(['error' => 'Prodotto non trovato.'], 404);
    }

    // Varianti con disponibilità magazzino
    $stmt = $db->prepare(
        'SELECT vp.id, vp.taglia, vp.colore, vp.sku,
                COALESCE(m.quantita, 0) AS quantita_disponibile,
                m.soglia_minima
         FROM varianti_prodotto vp
         LEFT JOIN magazzino m ON m.variante_id = vp.id
         WHERE vp.prodotto_id = ?
         ORDER BY vp.taglia, vp.colore'
    );
    $stmt->execute([$id]);
    $prodotto['varianti'] = $stmt->fetchAll();

    jsonResponse($prodotto);
}

// ─── Lista prodotti (con filtri opzionali) ────────────────────────────────────
$where  = ['p.attivo = 1'];
$params = [];

if (!empty($_GET['categoria'])) {
    $where[]  = 'p.categoria = ?';
    $params[] = $_GET['categoria'];
}

if (!empty($_GET['cerca'])) {
    $where[]  = '(p.nome LIKE ? OR p.marca LIKE ? OR p.descrizione LIKE ?)';
    $term     = '%' . $_GET['cerca'] . '%';
    $params   = array_merge($params, [$term, $term, $term]);
}

$sql = 'SELECT p.id, p.nome, p.marca, p.categoria, p.prezzo, p.descrizione
        FROM prodotti p
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.nome';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$prodotti = $stmt->fetchAll();

// Aggiungi il numero di varianti disponibili per ogni prodotto
foreach ($prodotti as &$p) {
    $stmt = $db->prepare(
        'SELECT COUNT(*) AS tot_varianti,
                SUM(COALESCE(m.quantita, 0)) AS tot_disponibile
         FROM varianti_prodotto vp
         LEFT JOIN magazzino m ON m.variante_id = vp.id
         WHERE vp.prodotto_id = ?'
    );
    $stmt->execute([$p['id']]);
    $info = $stmt->fetch();
    $p['tot_varianti']    = (int) $info['tot_varianti'];
    $p['tot_disponibile'] = (int) $info['tot_disponibile'];
}
unset($p);

// Categorie disponibili (per i filtri del frontend)
$categorie = $db->query(
    'SELECT DISTINCT categoria FROM prodotti WHERE attivo = 1 AND categoria IS NOT NULL ORDER BY categoria'
)->fetchAll(PDO::FETCH_COLUMN);

jsonResponse([
    'prodotti'   => $prodotti,
    'categorie'  => $categorie,
    'totale'     => count($prodotti),
]);
