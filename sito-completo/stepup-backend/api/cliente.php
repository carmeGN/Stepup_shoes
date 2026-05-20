<?php
// api/cliente.php — Profilo cliente: visualizza e modifica
// GET  /api/cliente.php        → dati profilo
// PUT  /api/cliente.php        → aggiorna profilo (no password)
// PUT  /api/cliente.php?action=password → cambia password

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';

setCorsHeaders();

$clienteId = requireAuth();
$db        = getDB();
$method    = $_SERVER['REQUEST_METHOD'];
$action    = $_GET['action'] ?? '';

if ($method === 'GET') {
    getProfilo($db, $clienteId);
} elseif ($method === 'PUT' && $action === 'password') {
    cambiaPassword($db, $clienteId);
} elseif ($method === 'PUT') {
    aggiornaProfilo($db, $clienteId);
} else {
    jsonResponse(['error' => 'Metodo non consentito.'], 405);
}

// ─── VISUALIZZA PROFILO ───────────────────────────────────────────────────────
function getProfilo(PDO $db, int $id): void {
    $stmt = $db->prepare(
        'SELECT id, nome, cognome, email, telefono, data_nascita, indirizzo, data_registrazione, note
         FROM clienti WHERE id = ?'
    );
    $stmt->execute([$id]);
    $c = $stmt->fetch();
    if (!$c) jsonResponse(['error' => 'Cliente non trovato.'], 404);
    jsonResponse($c);
}

// ─── AGGIORNA PROFILO ─────────────────────────────────────────────────────────
function aggiornaProfilo(PDO $db, int $id): void {
    $data = getJsonBody();

    // Campi aggiornabili (no email, no password qui)
    $allowed = ['nome', 'cognome', 'telefono', 'data_nascita', 'indirizzo', 'note'];
    $set     = [];
    $params  = [];

    foreach ($allowed as $field) {
        if (array_key_exists($field, $data)) {
            $set[]    = "$field = ?";
            $params[] = $data[$field] !== '' ? $data[$field] : null;
        }
    }

    if (empty($set)) {
        jsonResponse(['error' => 'Nessun campo da aggiornare.'], 400);
    }

    $params[] = $id;
    $db->prepare('UPDATE clienti SET ' . implode(', ', $set) . ' WHERE id = ?')
       ->execute($params);

    jsonResponse(['message' => 'Profilo aggiornato.']);
}

// ─── CAMBIA PASSWORD ──────────────────────────────────────────────────────────
function cambiaPassword(PDO $db, int $id): void {
    $data = getJsonBody();
    requireFields($data, ['password_attuale', 'nuova_password']);

    $stmt = $db->prepare('SELECT password_hash FROM clienti WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($data['password_attuale'], $row['password_hash'])) {
        jsonResponse(['error' => 'Password attuale non corretta.'], 401);
    }
    if (strlen($data['nuova_password']) < 6) {
        jsonResponse(['error' => 'La nuova password deve avere almeno 6 caratteri.'], 400);
    }

    $hash = password_hash($data['nuova_password'], PASSWORD_BCRYPT);
    $db->prepare('UPDATE clienti SET password_hash = ? WHERE id = ?')
       ->execute([$hash, $id]);

    jsonResponse(['message' => 'Password aggiornata.']);
}
