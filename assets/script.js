const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');
const queueEl = document.getElementById('queue');
const uploadBtn = document.getElementById('uploadBtn');
const errorMsg = document.getElementById('errorMsg');
const gallery = document.getElementById('gallery');
const skeletonGrid = document.getElementById('skeletonGrid');

const MAX_SIZE = 5 * 1024 * 1024; // 5MB, keep in sync with backend
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];

// Each queue item: { id, file, status: 'pending'|'uploading'|'done'|'error', el, progressBarEl, statusTextEl }
let queue = [];
let queueCounter = 0;

// ---------- Drag & drop wiring ----------
dropZone.addEventListener('click', () => fileInput.click());

['dragenter', 'dragover'].forEach(evt =>
    dropZone.addEventListener(evt, (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    })
);

['dragleave', 'drop'].forEach(evt =>
    dropZone.addEventListener(evt, (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
    })
);

dropZone.addEventListener('drop', (e) => {
    const files = Array.from(e.dataTransfer.files);
    if (files.length) files.forEach(addToQueue);
});

fileInput.addEventListener('change', () => {
    const files = Array.from(fileInput.files);
    if (files.length) files.forEach(addToQueue);
    fileInput.value = '';
});

uploadBtn.addEventListener('click', uploadQueue);

// ---------- Validation + queue management ----------
function addToQueue(file) {
    hideError();

    if (!ALLOWED_TYPES.includes(file.type)) {
        showError(`"${file.name}" was skipped: unsupported file type.`);
        return;
    }
    if (file.size > MAX_SIZE) {
        showError(`"${file.name}" was skipped: exceeds 5MB.`);
        return;
    }

    const id = ++queueCounter;
    const item = { id, file, status: 'pending' };
    queue.push(item);
    item.el = buildQueueCard(item);
    queueEl.appendChild(item.el);

    // trigger entrance animation on next frame
    requestAnimationFrame(() => item.el.classList.add('queue-card-in'));

    updateUploadBtn();
}

function removeFromQueue(id) {
    const item = queue.find(q => q.id === id);
    if (!item) return;
    item.el.classList.add('queue-card-out');
    setTimeout(() => item.el.remove(), 180);
    queue = queue.filter(q => q.id !== id);
    updateUploadBtn();
}

function updateUploadBtn() {
    const pendingCount = queue.filter(q => q.status === 'pending').length;
    uploadBtn.hidden = queue.length === 0;
    uploadBtn.disabled = pendingCount === 0;
    uploadBtn.textContent = pendingCount > 1 ? `Upload All (${pendingCount})` : 'Upload File';
}

function buildQueueCard(item) {
    const { file } = item;
    const card = document.createElement('div');
    card.className = 'preview-card';

    const isImage = file.type.startsWith('image/');
    const thumbHtml = isImage
        ? `<img class="preview-thumb" data-role="thumb">`
        : `<div class="preview-file-icon">📄</div>`;

    card.innerHTML = `
        <div class="preview-left">${thumbHtml}</div>
        <div class="preview-right">
            <p class="preview-name">${escapeHtml(file.name)}</p>
            <p class="preview-meta">${formatBytes(file.size)} · ${file.type}</p>
            <div class="progress-track">
                <div class="progress-bar" data-role="progress"></div>
            </div>
            <p class="status-text" data-role="status"></p>
        </div>
        <button class="icon-btn" data-role="cancel" title="Remove">&times;</button>
    `;

    if (isImage) {
        const reader = new FileReader();
        reader.onload = (e) => {
            card.querySelector('[data-role="thumb"]').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    card.querySelector('[data-role="cancel"]').addEventListener('click', () => removeFromQueue(item.id));

    item.progressBarEl = card.querySelector('[data-role="progress"]');
    item.statusTextEl = card.querySelector('[data-role="status"]');

    return card;
}

// ---------- Sequential upload with per-file progress ----------
async function uploadQueue() {
    hideError();
    uploadBtn.disabled = true;

    const pending = queue.filter(q => q.status === 'pending');

    for (const item of pending) {
        item.status = 'uploading';
        try {
            const uploadedFile = await uploadSingleFile(item);
            item.status = 'done';
            prependToGallery(uploadedFile);
            setTimeout(() => removeFromQueue(item.id), 900);
        } catch (err) {
            item.status = 'error';
            item.statusTextEl.textContent = err.message || 'Upload failed.';
            item.statusTextEl.className = 'status-text error';
        }
    }

    updateUploadBtn();
}

function uploadSingleFile(item) {
    return new Promise((resolve, reject) => {
        const formData = new FormData();
        formData.append('file', item.file);

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'upload.php', true);

        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                item.progressBarEl.style.width = percent + '%';
                item.statusTextEl.textContent = `Uploading… ${percent}%`;
                item.statusTextEl.className = 'status-text';
            }
        });

        xhr.onload = () => {
            let response;
            try {
                response = JSON.parse(xhr.responseText);
            } catch (err) {
                reject(new Error('Unexpected server response.'));
                return;
            }

            if (xhr.status >= 200 && xhr.status < 300 && response.success) {
                item.progressBarEl.style.width = '100%';
                item.statusTextEl.textContent = 'Upload complete';
                item.statusTextEl.className = 'status-text success';
                resolve(response.file);
            } else {
                reject(new Error(response.message || 'Upload failed.'));
            }
        };

        xhr.onerror = () => reject(new Error('Network error while uploading.'));
        xhr.send(formData);
    });
}

// ---------- Gallery ----------
async function loadGallery() {
    try {
        const res = await fetch('fetch_files.php');
        const data = await res.json();
        if (data.success) {
            renderGallery(data.files);
        }
    } catch (err) {
        gallery.innerHTML = '<p class="gallery-empty">Could not load uploaded files.</p>';
    }
}

function renderGallery(files) {
    if (skeletonGrid) skeletonGrid.remove();

    if (!files.length) {
        gallery.innerHTML = '<p class="gallery-empty">No files uploaded yet.</p>';
        return;
    }
    gallery.innerHTML = '';
    files.forEach((f, i) => gallery.appendChild(buildGalleryItem(f, i)));
}

function prependToGallery(file) {
    if (skeletonGrid) { skeletonGrid.remove(); }
    const empty = gallery.querySelector('.gallery-empty');
    if (empty) empty.remove();
    const el = buildGalleryItem({
        id: file.id,
        original_name: file.original_name,
        file_path: file.url,
        file_type: file.type,
        file_size: file.size,
        is_image: file.is_image,
    }, 0);
    gallery.prepend(el);
}

function buildGalleryItem(f, index) {
    const item = document.createElement('div');
    item.className = 'gallery-item gallery-item-in';
    item.style.animationDelay = Math.min(index * 40, 400) + 'ms';
    item.dataset.id = f.id;

    const isImage = f.is_image || f.file_type?.startsWith('image/');
    const thumbHtml = isImage
        ? `<img class="gallery-thumb" src="${f.file_path}" alt="${escapeHtml(f.original_name)}" loading="lazy">`
        : `<div class="gallery-file-icon">📄</div>`;

    item.innerHTML = `
        ${thumbHtml}
        <div class="gallery-info">
            <span class="gallery-name" title="${escapeHtml(f.original_name)}">${escapeHtml(f.original_name)}</span>
            <div class="gallery-actions">
                <a href="${f.file_path}" target="_blank" rel="noopener">View</a>
                <button data-action="delete">Delete</button>
            </div>
        </div>
    `;

    item.querySelector('[data-action="delete"]').addEventListener('click', () => deleteFile(f.id, item));

    return item;
}

async function deleteFile(id, itemEl) {
    if (!confirm('Delete this file?')) return;
    try {
        const res = await fetch('delete_file.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id }),
        });
        const data = await res.json();
        if (data.success) {
            itemEl.classList.add('gallery-item-out');
            setTimeout(() => {
                itemEl.remove();
                if (!gallery.children.length) {
                    gallery.innerHTML = '<p class="gallery-empty">No files uploaded yet.</p>';
                }
            }, 160);
        } else {
            alert(data.message || 'Could not delete file.');
        }
    } catch (err) {
        alert('Network error while deleting.');
    }
}

// ---------- Helpers ----------
function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
}

function showError(msg) {
    errorMsg.textContent = msg;
    errorMsg.hidden = false;
}

function hideError() {
    errorMsg.hidden = true;
    errorMsg.textContent = '';
}

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// Initial load
loadGallery();
