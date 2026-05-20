// carrello.js — Gestione carrello (localStorage) + checkout via API

const API_CART = 'stepup-backend/api';

// ─── Funzioni base carrello ───────────────────────────────────────────────────

function getCart() {
    return JSON.parse(localStorage.getItem('cart') || '[]');
}

function saveCart(cart) {
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartBadge();
}

function addToCart(nome, prezzo, immagine, varianteId = null) {
    const cart = getCart();
    const existing = cart.find(i => i.nome === nome);
    if (existing) {
        existing.quantita += 1;
    } else {
        cart.push({ nome, prezzo, immagine, quantita: 1, variante_id: varianteId });
    }
    saveCart(cart);
    showNotification(`${nome} aggiunto al carrello!`);
}

function removeFromCart(nome) {
    saveCart(getCart().filter(i => i.nome !== nome));
    renderCart();
}

function clearCart() {
    localStorage.removeItem('cart');
    updateCartBadge();
    renderCart();
}

function updateCartBadge() {
    const cart = getCart();
    const total = cart.reduce((sum, i) => sum + i.quantita, 0);
    const badge = document.querySelector('.cart-icon');
    if (badge) {
        badge.textContent = total > 0 ? `🛒 ${total}` : '🛒';
    }
}

// ─── Mostra notifica ──────────────────────────────────────────────────────────

function showNotification(msg) {
    let el = document.getElementById('cart-notification');
    if (!el) {
        el = document.createElement('div');
        el.id = 'cart-notification';
        el.style.cssText = `
            position:fixed; bottom:24px; right:24px; z-index:9999;
            background:#222; color:#fff; padding:12px 20px;
            border-radius:8px; font-size:14px; opacity:0;
            transition:opacity .3s; pointer-events:none;
        `;
        document.body.appendChild(el);
    }
    el.textContent = msg;
    el.style.opacity = '1';
    setTimeout(() => el.style.opacity = '0', 2500);
}

// ─── Renderizza la pagina Carrello ────────────────────────────────────────────

function renderCart() {
    const container = document.getElementById('cart-container');
    if (!container) return;

    const cart = getCart();

    if (cart.length === 0) {
        container.innerHTML = '<p style="text-align:center;padding:40px;font-size:18px;">Il carrello è vuoto.</p>';
        return;
    }

    let totale = 0;
    let html = '<div class="cart-items">';

    cart.forEach(item => {
        const subtotale = item.prezzo * item.quantita;
        totale += subtotale;
        html += `
        <div class="cart-item" style="display:flex;align-items:center;gap:16px;padding:16px;border-bottom:1px solid #ddd;">
            <img src="${item.immagine}" alt="${item.nome}" style="width:80px;height:80px;object-fit:contain;">
            <div style="flex:1;">
                <p style="font-weight:bold;margin:0;">${item.nome}</p>
                <p style="margin:4px 0;color:#555;">€ ${item.prezzo.toFixed(2)} × ${item.quantita}</p>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <button onclick="changeQty('${item.nome}', -1)" style="width:28px;height:28px;cursor:pointer;font-size:16px;">−</button>
                <span>${item.quantita}</span>
                <button onclick="changeQty('${item.nome}', +1)" style="width:28px;height:28px;cursor:pointer;font-size:16px;">+</button>
            </div>
            <p style="font-weight:bold;min-width:70px;text-align:right;">€ ${subtotale.toFixed(2)}</p>
            <button onclick="removeFromCart('${item.nome}')" style="background:#c00;color:#fff;border:none;padding:6px 10px;border-radius:4px;cursor:pointer;">✕</button>
        </div>`;
    });

    html += `</div>
    <div class="cart-totale" style="text-align:right;padding:20px;font-size:20px;font-weight:bold;">
        Totale: € ${totale.toFixed(2)}
    </div>`;

    container.innerHTML = html;
}

function changeQty(nome, delta) {
    const cart = getCart();
    const item = cart.find(i => i.nome === nome);
    if (!item) return;
    item.quantita += delta;
    if (item.quantita <= 0) return removeFromCart(nome);
    saveCart(cart);
    renderCart();
}

// ─── Checkout ─────────────────────────────────────────────────────────────────

async function checkout(metodoPagamento = 'carta di credito') {
    const cart = getCart();
    if (cart.length === 0) {
        alert('Il carrello è vuoto!');
        return;
    }

    // Controlla se loggato
    const me = await fetch(`${API_CART}/auth.php?action=me`, { credentials: 'include' });
    if (!me.ok) {
        alert('Devi essere loggato per completare l\'acquisto!');
        window.location.href = 'Login.html';
        return;
    }

    // Prepara gli items (usa variante_id se disponibile, altrimenti manda solo il nome/prezzo)
    const items = cart.map(i => ({
        variante_id: i.variante_id || 1, // fallback — migliorabile con selezione variante
        quantita: i.quantita
    }));

    const res = await fetch(`${API_CART}/ordini.php`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ items, metodo_pagamento: metodoPagamento })
    });

    const data = await res.json();

    if (res.ok) {
        clearCart();
        window.location.href = 'ordinecompletato.html';
    } else {
        alert('Errore: ' + (data.error || 'Qualcosa è andato storto.'));
    }
}

// ─── Init ─────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    updateCartBadge();
    renderCart(); // attivo solo sulla pagina carrello (cerca #cart-container)
});
