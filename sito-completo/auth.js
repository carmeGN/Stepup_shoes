// auth.js — Login e Registrazione

const API_AUTH = 'stepup-backend/api';

// ─── LOGIN ────────────────────────────────────────────────────────────────────

async function handleLogin(e) {
    e.preventDefault();

    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const errDiv   = document.getElementById('login-error');

    try {
        const res  = await fetch(`${API_AUTH}/auth.php?action=login`, {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });
        const data = await res.json();

        if (res.ok) {
            // Salva nome utente per mostrarlo nel sito
            localStorage.setItem('cliente_nome', data.cliente.nome);
            localStorage.setItem('cliente_id',   data.cliente.id);
            window.location.href = 'Homepage.html';
        } else {
            showError(errDiv, data.error || 'Credenziali non valide.');
        }
    } catch (err) {
        showError(errDiv, 'Errore di rete. Controlla che XAMPP sia avviato.');
    }
}

// ─── REGISTRAZIONE ────────────────────────────────────────────────────────────

async function handleRegister(e) {
    e.preventDefault();

    const nome     = document.getElementById('nome').value.trim();
    const cognome  = document.getElementById('cognome').value.trim();
    const email    = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirm  = document.getElementById('confirm-password').value;
    const errDiv   = document.getElementById('login-error');

    if (password !== confirm) {
        showError(errDiv, 'Le password non coincidono.');
        return;
    }
    if (password.length < 6) {
        showError(errDiv, 'La password deve avere almeno 6 caratteri.');
        return;
    }

    try {
        const res  = await fetch(`${API_AUTH}/auth.php?action=register`, {
            method: 'POST',
            credentials: 'include',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nome, cognome, email, password })
        });
        const data = await res.json();

        if (res.ok) {
            localStorage.setItem('cliente_nome', data.cliente.nome);
            localStorage.setItem('cliente_id',   data.cliente.id);
            window.location.href = 'Homepage.html';
        } else {
            showError(errDiv, data.error || 'Errore durante la registrazione.');
        }
    } catch (err) {
        showError(errDiv, 'Errore di rete. Controlla che XAMPP sia avviato.');
    }
}

// ─── LOGOUT ───────────────────────────────────────────────────────────────────

async function handleLogout() {
    await fetch(`${API_AUTH}/auth.php?action=logout`, {
        method: 'POST',
        credentials: 'include'
    });
    localStorage.removeItem('cliente_nome');
    localStorage.removeItem('cliente_id');
    window.location.href = 'Login.html';
}

// ─── Mostra/nascondi errore ───────────────────────────────────────────────────

function showError(el, msg) {
    if (!el) {
        alert(msg);
        return;
    }
    el.textContent = msg;
    el.style.display = 'block';
}

// ─── Aggiorna navbar in base al login ────────────────────────────────────────

function updateNavbar() {
    const nome     = localStorage.getItem('cliente_nome');
    const accediLi = document.querySelector('a[href="Login.html"]')?.parentElement;
    if (!accediLi) return;

    if (nome) {
        accediLi.innerHTML = `
            <span style="cursor:pointer;color:inherit;" onclick="handleLogout()">
                👤 ${nome} (Esci)
            </span>`;
    }
}

// ─── Init ─────────────────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    updateNavbar();

    // Aggiungi div errore se non esiste
    const loginBox = document.querySelector('.login-box');
    if (loginBox && !document.getElementById('login-error')) {
        const div = document.createElement('div');
        div.id = 'login-error';
        div.style.cssText = 'display:none;color:#c00;background:#fee;padding:10px;border-radius:6px;margin-bottom:12px;';
        loginBox.insertBefore(div, loginBox.querySelector('form') || loginBox.firstChild);
    }

    // Collega form login
    const formLogin = document.querySelector('.login-box form');
    if (!formLogin) return;

    const isRegistrazione = !!document.getElementById('confirm-password');
    formLogin.addEventListener('submit', isRegistrazione ? handleRegister : handleLogin);
});
