document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('product-detail');
    const params = new URLSearchParams(window.location.search);
    const id = params.get('id');

    if (!id) {
        container.innerHTML = '<div class="loading" style="grid-column:1/-1">Producto no especificado</div>';
        return;
    }

    loadProducto(id);

    async function loadProducto(id) {
        try {
            const res = await fetch('/api/productos/' + id);
            if (!res.ok) {
                container.innerHTML = '<div class="loading" style="grid-column:1/-1">Producto no encontrado</div>';
                return;
            }
            const joya = await res.json();
            document.title = joya.nombre + ' - Maria Baena Joyas';
            renderProducto(joya);
        } catch (e) {
            container.innerHTML = '<div class="loading" style="grid-column:1/-1">Error al cargar el producto</div>';
            console.error('Error:', e);
        }
    }

    function renderProducto(joya) {
        const mainImg = joya.imagenes.length > 0 ? joya.imagenes[0].rutaArchivo : null;

        container.innerHTML = `
            <div class="product-gallery">
                <div class="gallery-main">
                    ${mainImg
                        ? `<img id="main-img" src="${mainImg}" alt="${joya.nombre}">`
                        : `<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--gray-400)">Sin imagen</div>`
                    }
                </div>
                ${joya.imagenes.length > 1 ? `
                    <div class="gallery-thumbs">
                        ${joya.imagenes.map((img, i) => `
                            <img src="${img.rutaArchivo}" alt="Miniatura ${i + 1}"
                                 class="${i === 0 ? 'active' : ''}"
                                 data-src="${img.rutaArchivo}">
                        `).join('')}
                    </div>
                ` : ''}
            </div>
            <div class="product-info">
                <h2>${joya.nombre}</h2>
                <div class="product-price">${joya.precio.toFixed(2)} &euro;</div>
                ${joya.descripcion ? `<div class="product-description">${joya.descripcion}</div>` : ''}
                <div class="product-meta">
                    ${joya.materiales.length > 0 ? `
                        <h4>Materiales</h4>
                        <div class="tags">
                            ${joya.materiales.map(m => `<span class="tag">${m.nombre}</span>`).join('')}
                        </div>
                    ` : ''}
                    ${joya.tallas.length > 0 ? `
                        <h4>Tallas disponibles</h4>
                        <div class="tags">
                            ${joya.tallas.map(t => `<span class="tag">${t.nombre}</span>`).join('')}
                        </div>
                    ` : ''}
                </div>
            </div>
        `;

        // Thumbnail click handler
        const thumbs = container.querySelectorAll('.gallery-thumbs img');
        const mainImgEl = document.getElementById('main-img');
        thumbs.forEach(thumb => {
            thumb.addEventListener('click', () => {
                if (mainImgEl) mainImgEl.src = thumb.dataset.src;
                thumbs.forEach(t => t.classList.remove('active'));
                thumb.classList.add('active');
            });
        });
    }
});
