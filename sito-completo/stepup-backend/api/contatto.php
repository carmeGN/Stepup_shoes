<?php
// api/contatto.php — Modulo contatto (invia email)
// POST /api/contatto.php

require_once __DIR__ . '/../includes/helpers.php';

setCorsHeaders();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Metodo non consentito.'], 405);
}

$data = getJsonBody();
requireFields($data, ['nome', 'email', 'messaggio']);

$nome     = htmlspecialchars(trim($data['nome']));
$email    = filter_var(trim($data['email']), FILTER_VALIDATE_EMAIL);
$oggetto  = htmlspecialchars(trim($data['oggetto'] ?? 'Richiesta dal sito'));
$messaggio = htmlspecialchars(trim($data['messaggio']));

if (!$email) {
    jsonResponse(['error' => 'Email non valida.'], 400);
}
if (strlen($messaggio) < 10) {
    jsonResponse(['error' => 'Il messaggio è troppo breve.'], 400);
}

// ── Invio email (configura i parametri sotto) ──────────────────────────────
$destinatario = 'assistenzaSUS@gmail.com';  // <-- email negozio
$headers  = "From: $email\r\n";
$headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$corpo = "Nuovo messaggio dal sito StepUp Shoes\n\n"
       . "Nome: $nome\n"
       . "Email: $email\n"
       . "Oggetto: $oggetto\n\n"
       . "Messaggio:\n$messaggio\n";

// mail() funziona con un server SMTP configurato nel php.ini
// Per ambienti di sviluppo, commenta la riga mail() e usa il log
$inviata = mail($destinatario, "[$oggetto] - StepUp Shoes", $corpo, $headers);

if ($inviata) {
    jsonResponse(['message' => 'Messaggio inviato. Ti risponderemo presto!']);
} else {
    // Fallback: salva su file di log (solo sviluppo)
    $log = date('Y-m-d H:i:s') . " | $nome | $email | $oggetto\n$messaggio\n---\n";
    file_put_contents(__DIR__ . '/../logs/contatti.log', $log, FILE_APPEND);
    // In produzione considera di usare PHPMailer o un servizio SMTP
    jsonResponse(['message' => 'Messaggio ricevuto. Ti risponderemo presto!']);
}
