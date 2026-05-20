<?php
// includes/helpers.php — Funzioni di supporto condivise

session_start();

/**
 * Imposta gli header CORS e JSON, e gestisce le richieste OPTIONS (preflight).
 */
function setCorsHeaders(): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');          // In produzione metti il tuo dominio
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

/**
 * Restituisce una risposta JSON e termina l'esecuzione.
 */
function jsonResponse(mixed $data, int $statusCode = 200): never {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/**
 * Legge e decodifica il body JSON della richiesta.
 */
function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        jsonResponse(['error' => 'Body JSON non valido.'], 400);
    }
    return $data;
}

/**
 * Verifica che il cliente sia loggato; altrimenti blocca con 401.
 */
function requireAuth(): int {
    if (empty($_SESSION['cliente_id'])) {
        jsonResponse(['error' => 'Non autenticato. Effettua il login.'], 401);
    }
    return (int) $_SESSION['cliente_id'];
}

/**
 * Verifica che tutti i campi obbligatori siano presenti nell'array.
 */
function requireFields(array $data, array $fields): void {
    foreach ($fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '') {
            jsonResponse(['error' => "Campo obbligatorio mancante: $field"], 400);
        }
    }
}
