document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('product-grid');
    const filterMaterial = document.getElementById('filter-material');
    const filterSearch = document.getElementById('filter-search');
    let debounceTimer = null;

    // Load materials for filter
    async function loadMateriales() {
        try {
            const res = await fetch('/api/materiales');
            const materiales = await res.json();
            materiales.forEach(m => {
                const opt = document.createElement('option');
                opt.value = m.id;
                opt.textContent = m.nombre;
                filterMaterial.appendChild(opt);
            });
        } catch (e) {
            console.error('Error cargando materiales:', e);
        }
    }

    // Load and render products
    async function loadProductos() {
        const params = new URLSearchParams();
        const materialId = filterMaterial.value;
        const busqueda = filterSearch.value.trim();

        if (materialId) params.set('materialId', materialId);
        if (busqueda) params.set('busqueda', busqueda);

        grid.innerHTML = '<div class="loading">Cargando joyas...</div>';

        try {
            const res = await fetch('/api/productos?' + params.toString());
            const joyas = await res.json();
            renderGrid(joyas);
        } catch (e) {
            grid.innerHTML = '<div class="loading">Error al cargar las joyas</div>';
            console.error('Error cargando productos:', e);
        }
    }

    function renderGrid(joyas) {
        if (joyas.length === 0) {
            grid.innerHTML = '<div class="no-results">No se encontraron joyas</div>';
            return;
        }

        grid.innerHTML = joyas.map(j => `
            <a href="/producto.html?id=${j.id}" class="product-card">
                <div class="product-card-img">
                    ${j.imagenPrincipal
                        ? `<img src="${j.imagenPrincipal}" alt="${j.nombre}">`
                        : `<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--gray-400)">Sin imagen</div>`
                    }
                </div>
                <h3>${j.nombre}</h3>
                <div class="product-material">${j.materiales.join(' / ')}</div>
                <div class="product-price">${j.precio.toFixed(2)} &euro;</div>
            </a>
        `).join('');
    }

    // Event listeners
    filterMaterial.addEventListener('change', loadProductos);

    filterSearch.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(loadProductos, 300);
    });

    // Init
    loadMateriales();
    loadProductos();
});
