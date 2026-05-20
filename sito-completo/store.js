const API_STORE = 'stepup-backend/api';
const varianteMap = {};

async function loadProducts() {
    const container = document.querySelector('.products');
    if (!container) return;

    container.innerHTML = '<p style="text-align:center;padding:40px;">Caricamento prodotti...</p>';

    try {
        const res = await fetch(`${API_STORE}/prodotti.php`);
        const data = await res.json();

        if (!res.ok || !data.prodotti) {
            container.innerHTML = '<p style="text-align:center;color:red;">Errore nel caricamento prodotti.</p>';
            return;
        }

        container.innerHTML = '';

        for (const p of data.prodotti) {
            const varRes = await fetch(`${API_STORE}/prodotti.php?id=${p.id}`);
            const varData = await varRes.json();
            const primaVariante = varData.varianti?.[0];
            const varianteId = primaVariante?.id || null;

            varianteMap[p.nome] = varianteId;

            // --- METODO ID: Il nome del file è basato sull'ID del prodotto ---
            // Esempio: se p.id è 5, cerca 'images/5.jpg'
            // Nota: cambia '.jpg' se le tue immagini sono .png o .webp
            const immagine = `images/${p.id}.jpg`;
            
            const disponibile = p.tot_disponibile > 0;

            const div = document.createElement('div');
            div.className = 'product';

            // Creazione immagine con controllo di esistenza
            const imgEl = document.createElement('img');
            imgEl.src = immagine;
            imgEl.alt = p.nome;
            
            // Se l'immagine non esiste (404), carica il segnaposto
            imgEl.onerror = function() {
                this.src = 'https://via.placeholder.com/360x360?text=No+Image';
            };

            // Creazione contenitore info
            const infoDiv = document.createElement('div');
            infoDiv.className = 'product-info';
            infoDiv.innerHTML = `
                <p class="product-name">${p.nome}</p>
                <p class="product-price">${parseFloat(p.prezzo).toFixed(2)} €</p>
                ${disponibile
                    ? `<button class="order-button" 
                        onclick="addToCart('${p.nome.replace(/'/g,"\\'")}', ${p.prezzo}, '${immagine}', ${varianteId})">
                        AGGIUNGI
                       </button>`
                    : `<button class="order-button" disabled style="opacity:.5;cursor:not-allowed;">ESAURITO</button>`
                }`;

            div.appendChild(imgEl);
            div.appendChild(infoDiv);
            container.appendChild(div);
        }

    } catch (err) {
        container.innerHTML = '<p style="text-align:center;color:red;">Errore di rete. Controlla che XAMPP sia avviato.</p>';
        console.error(err);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadProducts();
});