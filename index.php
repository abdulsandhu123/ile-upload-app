<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>File / Image Upload</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="container">
    <h1>File / Image Upload</h1>
    <p class="subtitle">Drag &amp; drop a file, or click to browse. Images, PDFs — up to 5MB.</p>

    <!-- Drop zone -->
    <div id="dropZone" class="drop-zone">
        <input type="file" id="fileInput" accept="image/jpeg,image/png,image/gif,image/webp,application/pdf" multiple hidden>
        <div class="drop-zone-content">
            <svg class="upload-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M12 16V4M12 4l-5 5M12 4l5 5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M4 16v3a2 2 0 002 2h12a2 2 0 002-2v-3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <p class="drop-text"><strong>Click to upload</strong> or drag and drop</p>
            <p class="drop-hint">JPG, PNG, GIF, WEBP or PDF (max 5MB each) · multiple files supported</p>
        </div>
    </div>

    <!-- Queue of selected files, each with its own preview + progress -->
    <div id="queue" class="queue"></div>

    <button id="uploadBtn" class="upload-btn" disabled hidden>Upload All</button>

    <div id="errorMsg" class="error-msg" hidden></div>

    <!-- Gallery of previously uploaded files -->
    <h2 class="gallery-title">Uploaded Files</h2>
    <div id="gallery" class="gallery">
        <div class="skeleton-grid" id="skeletonGrid">
            <div class="skeleton-item"></div>
            <div class="skeleton-item"></div>
            <div class="skeleton-item"></div>
            <div class="skeleton-item"></div>
        </div>
    </div>
</div>

<script src="assets/script.js"></script>
</body>
</html>
