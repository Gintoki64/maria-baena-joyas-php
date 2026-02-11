// Admin Joyas management

checkAuth();

let editId = null;
let existingImages = [];
let newFiles = [];

const isFormPage = window.location.pathname.includes('joya-form');

if (isFormPage) {
    initForm();
} else {
    loadJoyas();
}

async function loadJoyas() {
    const tbody = document.getElementById('joyasTable');
    if (!tbody) return;

    try {
        const res = await fetch('/api/admin/productos');
        if (!res.ok) return;
        const joyas = await res.json();

        if (joyas.length === 0) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:24px;color:#a0a0a0">No hay joyas. Crea la primera.</td></tr>';
            return;
        }

        tbody.innerHTML = joyas.map(j => `
            <tr>
                <td>
                    ${j.imagenPrincipal
                        ? `<img src="${j.imagenPrincipal}" class="thumb" alt="${j.nombre}">`
                        : '<div class="thumb" style="display:flex;align-items:center;justify-content:center;color:#ccc;font-size:20px">&#9830;</div>'}
                </td>
                <td>${j.nombre}</td>
                <td>${j.precio.toFixed(2)} €</td>
                <td>${j.materiales.join(', ') || '-'}</td>
                <td><span class="badge ${j.activa ? 'badge-active' : 'badge-inactive'}">${j.activa ? 'Activa' : 'Inactiva'}</span></td>
                <td>${j.destacada ? 'Sí' : '-'}</td>
                <td>
                    <div class="actions">
                        <a href="/admin/joya-form.html?id=${j.id}">Editar</a>
                        <button class="btn-delete" onclick="deleteJoya(${j.id}, '${j.nombre.replace(/'/g, "\\'")}')">Eliminar</button>
                    </div>
                </td>
            </tr>
        `).join('');
    } catch (e) {
        console.error('Error loading joyas:', e);
    }
}

async function deleteJoya(id, nombre) {
    if (!confirm(`¿Eliminar "${nombre}"? Esta acción no se puede deshacer.`)) return;

    try {
        const res = await fetch(`/api/admin/productos/${id}`, { method: 'DELETE' });
        if (res.ok) {
            loadJoyas();
        }
    } catch (e) {
        console.error('Error deleting joya:', e);
    }
}

// === FORM ===

async function initForm() {
    const params = new URLSearchParams(window.location.search);
    editId = params.get('id');

    await loadFormOptions();

    if (editId) {
        document.getElementById('formTitle').textContent = 'Editar Joya';
        await loadJoyaData(editId);
    }

    setupImageUpload();

    document.getElementById('joyaForm').addEventListener('submit', handleSubmit);
}

async function loadFormOptions() {
    try {
        const [matRes, talRes] = await Promise.all([
            fetch('/api/materiales'),
            fetch('/api/tallas')
        ]);

        const materiales = await matRes.json();
        const tallas = await talRes.json();

        document.getElementById('materialesSelect').innerHTML = materiales.map(m =>
            `<label><input type="checkbox" name="materiales" value="${m.id}"> ${m.nombre}</label>`
        ).join('');

        document.getElementById('tallasSelect').innerHTML = tallas.map(t =>
            `<label><input type="checkbox" name="tallas" value="${t.id}"> ${t.nombre}</label>`
        ).join('');
    } catch (e) {
        console.error('Error loading form options:', e);
    }
}

async function loadJoyaData(id) {
    try {
        const res = await fetch(`/api/admin/productos/${id}`);
        if (!res.ok) return;
        const joya = await res.json();

        document.getElementById('nombre').value = joya.nombre;
        document.getElementById('descripcion').value = joya.descripcion || '';
        document.getElementById('precio').value = joya.precio;
        document.getElementById('activa').checked = joya.activa;
        document.getElementById('destacada').checked = joya.destacada;

        joya.materiales.forEach(m => {
            const cb = document.querySelector(`input[name="materiales"][value="${m.id}"]`);
            if (cb) cb.checked = true;
        });

        joya.tallas.forEach(t => {
            const cb = document.querySelector(`input[name="tallas"][value="${t.id}"]`);
            if (cb) cb.checked = true;
        });

        existingImages = joya.imagenes || [];
        renderImagePreviews();
    } catch (e) {
        console.error('Error loading joya:', e);
    }
}

function setupImageUpload() {
    const uploadArea = document.getElementById('uploadArea');
    const input = document.getElementById('imageInput');

    uploadArea.addEventListener('click', () => input.click());

    uploadArea.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadArea.style.borderColor = '#1a1a1a';
    });

    uploadArea.addEventListener('dragleave', () => {
        uploadArea.style.borderColor = '';
    });

    uploadArea.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadArea.style.borderColor = '';
        const files = Array.from(e.dataTransfer.files).filter(f => f.type.startsWith('image/'));
        newFiles.push(...files);
        renderImagePreviews();
    });

    input.addEventListener('change', () => {
        newFiles.push(...Array.from(input.files));
        renderImagePreviews();
        input.value = '';
    });
}

function renderImagePreviews() {
    const container = document.getElementById('imagePreviews');
    let html = '';

    existingImages.forEach(img => {
        html += `
            <div class="image-preview">
                <img src="${img.rutaArchivo}" alt="">
                <button type="button" class="remove-img" onclick="removeExistingImage(${img.id})">×</button>
            </div>`;
    });

    newFiles.forEach((file, i) => {
        const url = URL.createObjectURL(file);
        html += `
            <div class="image-preview">
                <img src="${url}" alt="">
                <button type="button" class="remove-img" onclick="removeNewFile(${i})">×</button>
            </div>`;
    });

    container.innerHTML = html;
}

async function removeExistingImage(imgId) {
    if (!editId) return;
    try {
        await fetch(`/api/admin/productos/${editId}/imagenes/${imgId}`, { method: 'DELETE' });
        existingImages = existingImages.filter(i => i.id !== imgId);
        renderImagePreviews();
    } catch (e) {
        console.error('Error removing image:', e);
    }
}

function removeNewFile(index) {
    newFiles.splice(index, 1);
    renderImagePreviews();
}

async function handleSubmit(e) {
    e.preventDefault();

    const formData = new FormData();
    formData.append('Nombre', document.getElementById('nombre').value);
    formData.append('Descripcion', document.getElementById('descripcion').value);
    formData.append('Precio', document.getElementById('precio').value);
    formData.append('Activa', document.getElementById('activa').checked);
    formData.append('Destacada', document.getElementById('destacada').checked);

    document.querySelectorAll('input[name="materiales"]:checked').forEach(cb => {
        formData.append('MaterialIds[]', cb.value);
    });

    document.querySelectorAll('input[name="tallas"]:checked').forEach(cb => {
        formData.append('TallaIds[]', cb.value);
    });

    newFiles.forEach(file => {
        formData.append('imagenes[]', file);
    });

    try {
        const url = editId ? `/api/admin/productos/${editId}` : '/api/admin/productos';
        // PHP uses POST for both create and edit (PHP doesn't parse $_FILES on PUT)
        const method = 'POST';

        const res = await fetch(url, { method, body: formData });

        if (res.ok) {
            window.location.href = '/admin/joyas.html';
        } else {
            const err = await res.json().catch(() => ({}));
            alert(err.error || 'Error al guardar la joya');
        }
    } catch (e) {
        console.error('Error saving joya:', e);
        alert('Error de conexión');
    }
}
