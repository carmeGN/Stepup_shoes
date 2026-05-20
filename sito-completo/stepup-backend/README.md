# StepUp Shoes — Backend PHP

Backend REST per il sito e-commerce StepUp Shoes.  
Tutte le risposte sono in **JSON**. Richieste/risposte con body usano `Content-Type: application/json`.

---

## Struttura cartelle

```
stepup-backend/
├── api/
│   ├── auth.php        # Registrazione, login, logout
│   ├── prodotti.php    # Catalogo prodotti
│   ├── ordini.php      # Checkout e storico ordini
│   ├── cliente.php     # Profilo cliente
│   ├── magazzino.php   # Disponibilità stock
│   └── contatto.php    # Form contatti
├── config/
│   └── db.php          # Connessione PDO al DB
├── includes/
│   └── helpers.php     # Funzioni condivise (CORS, auth, JSON)
├── database/
│   └── schema.sql      # Schema + dati di esempio
├── logs/               # Log contatti (sviluppo)
└── .htaccess           # Sicurezza Apache
```

---

## Setup rapido

1. **Crea il database:**
   ```bash
   mysql -u root -p < database/schema.sql
   ```

2. **Configura la connessione** in `config/db.php`:
   ```php
   define('DB_USER', 'il_tuo_utente');
   define('DB_PASS', 'la_tua_password');
   ```

3. **Copia la cartella** nella root del tuo server Apache/XAMPP/Nginx.

4. **Collega il frontend** usando le API descritte sotto.

---

## Endpoint API

### 🔐 Auth — `/api/auth.php`

| Metodo | `?action=`  | Body JSON richiesto                              | Descrizione                  |
|--------|-------------|--------------------------------------------------|------------------------------|
| POST   | `register`  | `nome, cognome, email, password`                 | Crea account cliente         |
| POST   | `login`     | `email, password`                                | Login (salva sessione)       |
| POST   | `logout`    | —                                                | Distrugge la sessione        |
| GET    | `me`        | —                                                | Dati cliente loggato         |

**Esempio registrazione:**
```json
POST /api/auth.php?action=register
{
  "nome": "Mario",
  "cognome": "Rossi",
  "email": "mario@example.com",
  "password": "secret123",
  "telefono": "+39 333 1234567"
}
```

---

### 👟 Prodotti — `/api/prodotti.php`

| Metodo | Parametri GET                  | Descrizione                           |
|--------|-------------------------------|---------------------------------------|
| GET    | —                              | Lista tutti i prodotti attivi         |
| GET    | `?id=5`                        | Dettaglio prodotto + varianti + stock |
| GET    | `?categoria=Collab`            | Filtra per categoria                  |
| GET    | `?cerca=jordan`                | Ricerca per nome/marca                |

---

### 🛒 Ordini — `/api/ordini.php` *(richiede login)*

| Metodo | Parametri GET | Body JSON richiesto                          | Descrizione              |
|--------|---------------|----------------------------------------------|--------------------------|
| POST   | —             | `items[{variante_id, quantita}], metodo_pagamento` | Crea ordine (checkout) |
| GET    | —             | —                                            | Storico ordini cliente   |
| GET    | `?id=3`       | —                                            | Dettaglio ordine         |

**Esempio checkout:**
```json
POST /api/ordini.php
{
  "items": [
    { "variante_id": 1, "quantita": 1 },
    { "variante_id": 5, "quantita": 2 }
  ],
  "metodo_pagamento": "carta di credito",
  "note": "Consegna al piano -1"
}
```

---

### 👤 Profilo — `/api/cliente.php` *(richiede login)*

| Metodo | `?action=`  | Body JSON richiesto                          | Descrizione           |
|--------|-------------|----------------------------------------------|-----------------------|
| GET    | —           | —                                            | Visualizza profilo    |
| PUT    | —           | `nome, cognome, telefono, indirizzo, …`      | Aggiorna profilo      |
| PUT    | `password`  | `password_attuale, nuova_password`           | Cambia password       |

---

### 📦 Magazzino — `/api/magazzino.php`

| Metodo | Parametri GET         | Descrizione                                |
|--------|-----------------------|--------------------------------------------|
| GET    | `?variante_id=3`      | Stock di una variante                      |
| GET    | `?prodotto_id=1`      | Stock di tutte le varianti di un prodotto  |
| GET    | `?sotto_soglia=1`     | Varianti con quantità ≤ soglia minima      |

---

### ✉️ Contatto — `/api/contatto.php`

| Metodo | Body JSON richiesto                  | Descrizione           |
|--------|--------------------------------------|-----------------------|
| POST   | `nome, email, messaggio, [oggetto]`  | Invia messaggio       |

---

## Come collegare il frontend

Nel tuo JavaScript (es. `Login.html`) usa `fetch`:

```javascript
// LOGIN
const res = await fetch('backend/api/auth.php?action=login', {
  method: 'POST',
  credentials: 'include',  // necessario per le sessioni PHP
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({ email: 'mario@example.com', password: 'secret123' })
});
const data = await res.json();

// CARICA PRODOTTI
const res = await fetch('backend/api/prodotti.php');
const { prodotti } = await res.json();

// CHECKOUT
const res = await fetch('backend/api/ordini.php', {
  method: 'POST',
  credentials: 'include',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    items: [{ variante_id: 1, quantita: 1 }],
    metodo_pagamento: 'carta'
  })
});
```

> **Importante:** aggiungi sempre `credentials: 'include'` alle chiamate fetch
> che richiedono il login, altrimenti il cookie di sessione non viene inviato.

---

## Tecnologie
- PHP 8.1+ con PDO
- MySQL 8+ / MariaDB 10.6+
- Apache con `mod_rewrite`
