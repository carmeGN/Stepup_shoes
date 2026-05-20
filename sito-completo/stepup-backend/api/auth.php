<?php
// api/auth.php — Registrazione e Login clienti
// POST /api/auth.php?action=register
// POST /api/auth.php?action=login
// POST /api/auth.php?action=logout
// GET  /api/auth.php?action=me

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../config/db.php';

setCorsHeaders();

$action = $_GET['action'] ?? '';

match ($action) {
    'register' => handleRegister(),
    'login'    => handleLogin(),
    'logout'   => handleLogout(),
    'me'       => handleMe(),
    default    => jsonResponse(['error' => 'Azione non valida.'], 400),
};

// ─── REGISTER ────────────────────────────────────────────────────────────────
function handleRegister(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'Metodo non consentito.'], 405);
    }

    $data = getJsonBody();
    requireFields($data, ['nome', 'cognome', 'email', 'password']);

    $nome     = trim($data['nome']);
    $cognome  = trim($data['cognome']);
    $email    = strtolower(trim($data['email']));
    $password = $data['password'];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonResponse(['error' => 'Email non valida.'], 400);
    }
    if (strlen($password) < 6) {
        jsonResponse(['error' => 'La password deve avere almeno 6 caratteri.'], 400);
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT id FROM clienti WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'Email già registrata.'], 409);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare(
        'INSERT INTO clienti (nome, cognome, email, password_hash, telefono, data_nascita, indirizzo, note)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $nome,
        $cognome,
        $email,
        $hash,
        $data['telefono']    ?? null,
        $data['data_nascita'] ?? null,
        $data['indirizzo']   ?? null,
        $data['note']        ?? null,
    ]);

    $id = (int) $db->lastInsertId();
    $_SESSION['cliente_id'] = $id;

    jsonResponse([
        'message' => 'Registrazione completata.',
        'cliente' => ['id' => $id, 'nome' => $nome, 'cognome' => $cognome, 'email' => $email],
    ], 201);
}

// ─── LOGIN ────────────────────────────────────────────────────────────────────
function handleLogin(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonResponse(['error' => 'Metodo non consentito.'], 405);
    }

    $data = getJsonBody();
    requireFields($data, ['email', 'password']);

    $email    = strtolower(trim($data['email']));
    $password = $data['password'];

    $db   = getDB();
    $stmt = $db->prepare('SELECT id, nome, cognome, email, password_hash FROM clienti WHERE email = ?');
    $stmt->execute([$email]);
    $cliente = $stmt->fetch();

    if (!$cliente || !password_verify($password, $cliente['password_hash'])) {
        jsonResponse(['error' => 'Credenziali non valide.'], 401);
    }

    $_SESSION['cliente_id'] = $cliente['id'];
    unset($cliente['password_hash']);

    jsonResponse(['message' => 'Login effettuato.', 'cliente' => $cliente]);
}

// ─── LOGOUT ───────────────────────────────────────────────────────────────────
function handleLogout(): void {
    session_destroy();
    jsonResponse(['message' => 'Logout effettuato.']);
}

// ─── ME ───────────────────────────────────────────────────────────────────────
function handleMe(): void {
    $id   = requireAuth();
    $db   = getDB();
    $stmt = $db->prepare(
        'SELECT id, nome, cognome, email, telefono, data_nascita, indirizzo, data_registrazione, note
         FROM clienti WHERE id = ?'
    );
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
    if (!$cliente) {
        jsonResponse(['error' => 'Cliente non trovato.'], 404);
    }
    jsonResponse($cliente);
}
