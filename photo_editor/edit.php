<?php

session_start();

require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$type = $_GET['type'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$returnUrl = '';

if (!in_array($type, ['equipment', 'industry', 'temp', 'industry_draft'], true)) {
    die('Invalid request.');
}

if ($type === 'industry_draft') {
    $title = 'New Industry Photo';
    $returnUrl = '../industries/add.php';
    $imageUrl = '';
}
elseif ($type === 'temp') {
    $tempPhoto = $_SESSION['ai_photo'] ?? '';
    $safeTempPhoto = basename($tempPhoto);

    if ($tempPhoto === '' || $safeTempPhoto !== $tempPhoto) {
        die('No temporary photo found.');
    }

    $tempPath = dirname(__DIR__) . '/uploads/temp/' . $safeTempPhoto;

    if (!is_file($tempPath)) {
        die('No temporary photo found.');
    }

    $title = 'Temporary Equipment Photo';
    $returnUrl = '../equipment/add.php';
    $imageUrl =
        '../uploads/temp/' .
        str_replace('%2F', '/', rawurlencode($safeTempPhoto)) .
        '?v=' .
        time();
}
elseif ($id <= 0) {
    die('Invalid request.');
}
elseif ($type === 'equipment') {

    $stmt = $pdo->prepare("
        SELECT e.*
        FROM equipment e
        JOIN railroads r
            ON e.railroad_id = r.id
        WHERE e.id = :id
        AND r.user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute([
        'id' => $id,
        'user_id' => $_SESSION['user_id']
    ]);

    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        die('Equipment not found.');
    }

    $title =
        trim(
            $record['reporting_marks'] .
            ' ' .
            $record['road_number']
        );

}
else {

    $stmt = $pdo->prepare("
        SELECT i.*
        FROM industries i
        JOIN railroads r
            ON i.railroad_id = r.id
        WHERE i.id = :id
        AND r.user_id = :user_id
        LIMIT 1
    ");

    $stmt->execute([
        'id' => $id,
        'user_id' => $_SESSION['user_id']
    ]);

    $record = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$record) {
        die('Industry not found.');
    }

    $title =
        $record['industry_name'];

}

if ($type !== 'temp' && $type !== 'industry_draft') {
    if (empty($record['photo_filename'])) {
        die('No photo found.');
    }

    if ($type === 'equipment') {
        $returnUrl = '../equipment/view.php?id=' . $id;
    }
    elseif ($type === 'industry') {
        $returnUrl = '../industries/view.php?id=' . $id;
    }
    $imageUrl =
        '../uploads/' .
        str_replace('%2F', '/', rawurlencode($record['photo_filename'])) .
        '?v=' .
        time();
}

?>

<?php include '../includes/header.php'; ?>

<title>Edit Photo</title>

<style>

.photo-editor-page{
    display:grid;
    gap:16px;
}

.photo-editor-header{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    gap:16px;
    flex-wrap:wrap;
}

.photo-editor-header h1{
    margin:0;
}

.photo-editor-shell{
    display:grid;
    min-width:0;
    gap:16px;
}

.photo-editor-stage{
    display:grid;
    min-width:0;
    place-items:center;
    width:100%;
    min-height:58vh;
    padding:24px;
    background:#f3f6fa;
    border:1px solid #d8dee6;
    border-radius:8px;
    overflow:auto;
}

#photoCanvas{
    touch-action:none;
    user-select:none;
    -webkit-user-select:none;
    -webkit-touch-callout:none;
    max-width:100%;
    height:auto;
    background:#fff;
    border:1px solid #cbd5e1;
    border-radius:6px;
    box-shadow:0 8px 20px rgba(15,23,42,.12);
    cursor:crosshair;
}

#photoCanvas.is-crop-locked{
    cursor:not-allowed;
}

.photo-editor-controls{
    display:grid;
    grid-template-columns:repeat(4, minmax(240px, 320px));
    justify-content:center;
    align-items:start;
    gap:16px;
}

.photo-control-card{
    background:#fff;
    border:1px solid #d8dee6;
    border-radius:8px;
    padding:14px;
    box-shadow:0 1px 3px rgba(15,23,42,.06);
    min-height:100%;
}

.photo-control-card h2{
    margin:0 0 10px;
    color:#1f2937;
    font-size:1rem;
}

.photo-button-row{
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}

.photo-button-row .btn{
    flex:1 1 auto;
    min-width:86px;
}

.photo-range-row{
    display:grid;
    grid-template-columns:1fr auto;
    gap:10px;
    align-items:center;
}

.photo-range-row output{
    min-width:54px;
    color:#8B1E24;
    font-weight:700;
    text-align:right;
}

.photo-editor-note{
    margin:8px 0 0;
    color:#64748b;
    font-size:.9rem;
}

.photo-editor-status{
    min-height:22px;
    color:#64748b;
    font-size:.9rem;
}

#processingOverlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(255,255,255,.92);
    z-index:99999;
}

@media(max-width:1200px){
    .photo-editor-controls{
        grid-template-columns:repeat(2, minmax(240px, 320px));
    }
}

@media(max-width:700px){
    .photo-editor-stage{
        min-height:42vh;
        padding:12px;
    }

    .photo-editor-controls{
        grid-template-columns:1fr;
    }
}

</style>

</head>

<body>

<?php include '../includes/navbar.php'; ?>

<div class="container-fluid mt-4 photo-editor-page">

<div class="photo-editor-header">
    <div>
        <h1>Edit Photo</h1>
        <h4 class="text-muted mb-0"><?php echo htmlspecialchars($title); ?></h4>
    </div>

    <a
    href="<?php echo htmlspecialchars($returnUrl); ?>"
    class="btn btn-outline-secondary">
        <?php echo $type === 'temp' ? 'Back to Add Equipment' : 'Back to Record'; ?>
    </a>
</div>

<div class="alert alert-info mb-0">
    Rotate first. If you need to crop a rotated image, click <strong>Lock Rotation for Crop</strong>, then draw the crop box.
</div>

<div class="photo-editor-shell">
    <div class="photo-editor-stage" id="photoStage">
        <canvas id="photoCanvas"></canvas>
    </div>

    <aside class="photo-editor-controls" aria-label="Photo editor controls">
        <section class="photo-control-card">
            <h2>Rotate</h2>

            <div class="photo-range-row">
                <input
                type="range"
                class="form-range"
                id="rotationSlider"
                min="-180"
                max="180"
                step="1"
                value="0">

                <output id="rotationValue">0&deg;</output>
            </div>

            <div class="photo-button-row mt-2">
                <button type="button" class="btn btn-outline-secondary" data-rotate="-90">-90&deg;</button>
                <button type="button" class="btn btn-outline-secondary" data-rotate="-1">-1&deg;</button>
                <button type="button" class="btn btn-outline-secondary" data-rotate="1">+1&deg;</button>
                <button type="button" class="btn btn-outline-secondary" data-rotate="90">+90&deg;</button>
            </div>

            <button
            type="button"
            class="btn btn-primary w-100 mt-2"
            id="lockRotationBtn">
                Lock Rotation for Crop
            </button>

            <p class="photo-editor-note">Rotation is redrawn from the full source image until it is locked.</p>
        </section>

        <section class="photo-control-card">
            <h2>Crop</h2>

            <div class="photo-button-row">
                <button type="button" class="btn btn-outline-secondary" id="resetCropBtn">Full Image</button>
                <button type="button" class="btn btn-outline-secondary" id="gridToggleBtn">Grid On</button>
            </div>
            <label for="cropMode">Crop shape</label>
            <select id="cropMode" class="form-select"><option value="rectangle">Rectangle</option><option value="freehand">Point-by-point outline</option></select>
            <button type="button" class="btn btn-outline-primary mt-2" id="previewCropBtn">Preview Crop</button>
            <button type="button" class="btn btn-outline-secondary mt-2" id="resetOutlineBtn">Reset</button>
            <p class="photo-editor-note">Click or tap each corner. Click the first point again to close the outline; use Full Image to start over.</p>
            <div id="cropPreview" hidden><img id="cropPreviewImage" alt="Crop preview" style="max-width:100%;max-height:300px"><button type="button" class="btn btn-outline-secondary" id="closeCropPreview">Close Preview</button></div>

            <p class="photo-editor-note" id="cropHelpText">Drag on the image to set the crop area.</p>
        </section>

        <section class="photo-control-card">
            <h2>Text and Background</h2>
            <label for="captionText">Text</label>
            <input id="captionText" class="form-control" maxlength="200" placeholder="Enter text">
            <label for="captionSize">Text size</label>
            <input id="captionSize" class="form-control" type="number" min="8" max="200" value="32">
            <label for="captionColor">Text color</label>
            <input id="captionColor" type="color" value="#ffffff">
            <button type="button" class="btn btn-outline-primary" id="placeTextBtn">Place text on image</button>
            <button type="button" class="btn btn-outline-secondary" id="clearTextBtn">Clear text</button>
            <label for="textSelection">Placed text</label>
            <select id="textSelection" class="form-select"><option value="">Select text</option></select>
            <button type="button" class="btn btn-outline-primary" id="moveTextBtn">Move selected text</button>
            <button type="button" class="btn btn-outline-primary" id="updateTextBtn">Update selected text</button>
            <button type="button" class="btn btn-outline-danger" id="deleteTextBtn">Remove selected text</button>
            <hr>
            <label><input id="backgroundEnabled" type="checkbox"> Fill transparent background</label>
            <input id="backgroundColor" type="color" value="#ffffff" aria-label="Background color">
            <p class="photo-editor-note">Remove the background or use freehand crop to reveal the chosen color.</p>
        </section>

        <section class="photo-control-card">
            <h2>Photo</h2>

            <div class="photo-button-row">
                <button type="button" class="btn btn-info" id="removeBgBtn">Remove Background</button>
                <button type="button" class="btn btn-outline-danger" id="restoreOriginalBtn">Restore Original Photo</button>
            </div>

            <p class="photo-editor-note">Restore reloads the original uploaded photo for this record.</p>
        </section>

        <section class="photo-control-card">
            <h2>Save</h2>

            <form
            id="saveForm"
            method="post"
            action="save.php">

            <input
            type="hidden"
            name="type"
            value="<?php echo htmlspecialchars($type); ?>">

            <input
            type="hidden"
            name="id"
            value="<?php echo $id; ?>">

            <button
            type="submit"
            class="btn btn-success w-100">
                Save Changes
            </button>

            <a
            href="<?php echo htmlspecialchars($returnUrl); ?>"
            class="btn btn-secondary w-100 mt-2">
                Cancel
            </a>

            </form>
        </section>

        <div class="photo-editor-status" id="editorStatus"></div>
    </aside>
</div>

</div>

<div id="processingOverlay">

<div class="d-flex justify-content-center align-items-center h-100">

<div class="text-center">

<div
class="spinner-border text-primary"
style="width:5rem;height:5rem;">
</div>

<div class="mt-3 fw-bold">

Processing Image...

</div>

<div class="mt-2 text-muted">

Please wait...

</div>

</div>

</div>

</div>

<script>

let originalImage = <?php echo json_encode($imageUrl); ?>;
const recordType = <?php echo json_encode($type); ?>;
const recordId = <?php echo (int)$id; ?>;
const canvas = document.getElementById('photoCanvas');
const context = canvas.getContext('2d');
const stage = document.getElementById('photoStage');
const rotationSlider = document.getElementById('rotationSlider');
const rotationValue = document.getElementById('rotationValue');
const cropHelpText = document.getElementById('cropHelpText');
const gridToggleBtn = document.getElementById('gridToggleBtn');
const statusBox = document.getElementById('editorStatus');
const overlay = document.getElementById('processingOverlay');

let currentImage = originalImage;
let sourceImage = null;
let rotationAngle = 0;
let cropRect = null;
let isDraggingCrop = false;
let dragStart = null;
let activeCropPointer = null;
let cropBeforeDrag = null;
let cropDragMoved = false;
let gridEnabled = true;
let currentDisplayScale = 1;
let freehandPoints = [];
let polygonClosed = false;
let placingText = false;
let captions = [];
let movingText = false;
const cropMode = document.getElementById('cropMode');
const textSelection = document.getElementById('textSelection');

function refreshTextSelection(selected) {
    textSelection.replaceChildren();
    const empty = document.createElement('option'); empty.value = ''; empty.textContent = 'Select text'; textSelection.appendChild(empty);
    captions.forEach(function(item, i) { const option = document.createElement('option'); option.value = String(i); option.textContent = item.text; textSelection.appendChild(option); });
    textSelection.value = selected == null ? '' : String(selected);
}
function selectedTextIndex() {
    if (textSelection.value === '') return -1;
    const index = Number(textSelection.value);
    return Number.isInteger(index) && index >= 0 && index < captions.length ? index : -1;
}

function paintExtras(ctx, width, height) {
    captions.forEach(function(item) {
        ctx.fillStyle = item.color;
        ctx.font = Math.max(1, item.size * width) + 'px sans-serif';
        ctx.textBaseline = 'top';
        ctx.fillText(item.text, item.x * width, item.y * height);
    });
}

function setStatus(message) {
    statusBox.textContent = message || '';
}

function showOverlay() {
    overlay.style.display = 'block';
}

function hideOverlay() {
    overlay.style.display = 'none';
}

function normalizeAngle(angle) {
    let normalized = Math.round(angle);

    while (normalized > 180) {
        normalized -= 360;
    }

    while (normalized < -180) {
        normalized += 360;
    }

    return normalized;
}

function loadImage(src) {
    return new Promise(function(resolve, reject) {
        const image = new Image();

        image.onload = function() {
            resolve(image);
        };

        image.onerror = function() {
            reject(new Error('Unable to load image.'));
        };

        image.src = src;
    });
}

function buildRotatedCanvas() {
    const radians = rotationAngle * Math.PI / 180;
    const sin = Math.abs(Math.sin(radians));
    const cos = Math.abs(Math.cos(radians));
    const width = sourceImage.naturalWidth || sourceImage.width;
    const height = sourceImage.naturalHeight || sourceImage.height;
    const rotatedWidth = Math.max(1, Math.ceil(width * cos + height * sin));
    const rotatedHeight = Math.max(1, Math.ceil(width * sin + height * cos));
    const rotatedCanvas = document.createElement('canvas');
    const rotatedContext = rotatedCanvas.getContext('2d');

    rotatedCanvas.width = rotatedWidth;
    rotatedCanvas.height = rotatedHeight;

    rotatedContext.save();
    rotatedContext.translate(rotatedWidth / 2, rotatedHeight / 2);
    rotatedContext.rotate(radians);
    rotatedContext.drawImage(sourceImage, -width / 2, -height / 2);
    rotatedContext.restore();

    return rotatedCanvas;
}

function fitCanvasToStage(rotatedCanvas) {
    const stageStyle = window.getComputedStyle(stage);
    const stageWidth = Math.max(1, stage.clientWidth - parseFloat(stageStyle.paddingLeft) - parseFloat(stageStyle.paddingRight) - 2);
    const maxDisplayHeight = Math.max(360, Math.floor(window.innerHeight * 0.68));

    return Math.min(
        stageWidth / rotatedCanvas.width,
        maxDisplayHeight / rotatedCanvas.height,
        1
    );
}

function resetCropToFullImage() {
    cropRect = {
        x: 0,
        y: 0,
        width: canvas.width,
        height: canvas.height
    };
}

function drawGrid() {
    if (!gridEnabled) {
        return;
    }

    context.save();
    context.strokeStyle = 'rgba(255,255,255,.72)';
    context.lineWidth = 1;

    for (let i = 1; i < 3; i++) {
        const x = canvas.width * i / 3;
        const y = canvas.height * i / 3;

        context.beginPath();
        context.moveTo(x, 0);
        context.lineTo(x, canvas.height);
        context.stroke();

        context.beginPath();
        context.moveTo(0, y);
        context.lineTo(canvas.width, y);
        context.stroke();
    }

    context.restore();
}

function drawCropOverlay() {
    if (!cropRect) {
        return;
    }

    context.save();
    context.fillStyle = 'rgba(15, 23, 42, .32)';
    context.beginPath();
    context.rect(0, 0, canvas.width, canvas.height);
    context.rect(cropRect.x, cropRect.y, cropRect.width, cropRect.height);
    context.fill('evenodd');
    context.strokeStyle = '#2E8B57';
    context.lineWidth = 2;
    context.strokeRect(cropRect.x + 1, cropRect.y + 1, cropRect.width - 2, cropRect.height - 2);
    context.restore();

    drawGrid();
}

function updateCropHelp() {
    if (rotationAngle !== 0) {
        canvas.classList.add('is-crop-locked');
        cropHelpText.textContent = 'Lock rotation before cropping a rotated image.';
    }
    else {
        canvas.classList.remove('is-crop-locked');
        cropHelpText.textContent = cropMode.value === 'freehand' ? 'Click each corner, then click the first point to close the outline.' : 'Drag on the image to set the crop area.';
    }
}

function renderEditor(resetCrop) {
    if (!sourceImage) {
        return;
    }

    const rotatedCanvas = buildRotatedCanvas();
    const oldWidth = canvas.width;
    const oldHeight = canvas.height;
    currentDisplayScale = fitCanvasToStage(rotatedCanvas);
    canvas.width = Math.max(1, Math.round(rotatedCanvas.width * currentDisplayScale));
    canvas.height = Math.max(1, Math.round(rotatedCanvas.height * currentDisplayScale));

    context.clearRect(0, 0, canvas.width, canvas.height);
    if (document.getElementById('backgroundEnabled').checked) {
        context.fillStyle = document.getElementById('backgroundColor').value;
        context.fillRect(0, 0, canvas.width, canvas.height);
    }
    context.drawImage(rotatedCanvas, 0, 0, canvas.width, canvas.height);
    paintExtras(context, canvas.width, canvas.height);

    if (resetCrop || !cropRect) {
        resetCropToFullImage();
    }
    else if (oldWidth > 0 && oldHeight > 0) {
        cropRect = {
            x: cropRect.x * canvas.width / oldWidth,
            y: cropRect.y * canvas.height / oldHeight,
            width: cropRect.width * canvas.width / oldWidth,
            height: cropRect.height * canvas.height / oldHeight
        };
    }

    if (cropMode.value === 'freehand' && freehandPoints.length) {
        context.save(); context.strokeStyle = '#2E8B57'; context.lineWidth = 2; context.beginPath();
        freehandPoints.forEach(function(p, i) { if (i) context.lineTo(p.x * canvas.width, p.y * canvas.height); else context.moveTo(p.x * canvas.width, p.y * canvas.height); });
        if (polygonClosed) context.closePath();
        context.stroke(); context.restore();
        const start = freehandPoints[0]; context.save(); context.fillStyle = '#2E8B57'; context.beginPath(); context.arc(start.x * canvas.width, start.y * canvas.height, 6, 0, Math.PI * 2); context.fill(); context.restore();
    } else if (cropMode.value === 'rectangle') drawCropOverlay();
    updateCropHelp();
}

function setRotation(angle) {
    if (normalizeAngle(angle) !== rotationAngle) { freehandPoints = []; polygonClosed = false; }
    rotationAngle = normalizeAngle(angle);
    rotationSlider.value = rotationAngle;
    rotationValue.innerHTML = rotationAngle + '&deg;';
    renderEditor(true);
}

function getCanvasPoint(event) {
    const bounds = canvas.getBoundingClientRect();
    const scaleX = canvas.width / bounds.width;
    const scaleY = canvas.height / bounds.height;

    return {
        x: Math.max(0, Math.min(canvas.width, (event.clientX - bounds.left) * scaleX)),
        y: Math.max(0, Math.min(canvas.height, (event.clientY - bounds.top) * scaleY))
    };
}

function updateCropFromDrag(point) {
    const x = Math.min(dragStart.x, point.x);
    const y = Math.min(dragStart.y, point.y);
    const width = Math.abs(point.x - dragStart.x);
    const height = Math.abs(point.y - dragStart.y);

    cropRect = {
        x: x,
        y: y,
        width: width,
        height: height
    };

    renderEditor(false);
}

async function canvasToDataUrl(outputCanvas) {
    return new Promise(function(resolve, reject) {
        outputCanvas.toBlob(
            function(blob) {
                if (!blob) {
                    reject(new Error('Unable to export image.'));
                    return;
                }

                const reader = new FileReader();
                reader.onloadend = function() {
                    resolve(reader.result);
                };
                reader.onerror = function() {
                    reject(new Error('Unable to read exported image.'));
                };
                reader.readAsDataURL(blob);
            },
            'image/png'
        );
    });
}

function canvasToBlob(outputCanvas, mimeType, quality) {
    return new Promise(function(resolve, reject) {
        outputCanvas.toBlob(
            function(blob) {
                if (!blob) {
                    reject(new Error('Unable to export image.'));
                    return;
                }

                resolve(blob);
            },
            mimeType,
            quality
        );
    });
}

function canvasHasTransparency(outputCanvas) {
    const sampleCanvas = document.createElement('canvas');
    const sampleContext = sampleCanvas.getContext('2d', { willReadFrequently: true });
    const maxSampleSize = 320;
    const scale = Math.min(
        maxSampleSize / outputCanvas.width,
        maxSampleSize / outputCanvas.height,
        1
    );

    sampleCanvas.width = Math.max(1, Math.round(outputCanvas.width * scale));
    sampleCanvas.height = Math.max(1, Math.round(outputCanvas.height * scale));
    sampleContext.drawImage(outputCanvas, 0, 0, sampleCanvas.width, sampleCanvas.height);

    const imageData = sampleContext.getImageData(0, 0, sampleCanvas.width, sampleCanvas.height).data;

    for (let i = 3; i < imageData.length; i += 4) {
        if (imageData[i] < 255) {
            return true;
        }
    }

    return false;
}

function limitOutputSize(outputCanvas) {
    const maxDimension = 2200;
    const largestSide = Math.max(outputCanvas.width, outputCanvas.height);

    if (largestSide <= maxDimension) {
        return outputCanvas;
    }

    const scale = maxDimension / largestSide;
    const resizedCanvas = document.createElement('canvas');
    const resizedContext = resizedCanvas.getContext('2d');

    resizedCanvas.width = Math.max(1, Math.round(outputCanvas.width * scale));
    resizedCanvas.height = Math.max(1, Math.round(outputCanvas.height * scale));
    resizedContext.drawImage(outputCanvas, 0, 0, resizedCanvas.width, resizedCanvas.height);

    return resizedCanvas;
}

function buildEditedOutputCanvas(useCrop) {
    const rotatedCanvas = buildRotatedCanvas();
    const outputCanvas = document.createElement('canvas');
    const outputContext = outputCanvas.getContext('2d');

    if (useCrop && cropMode.value === 'freehand' && polygonClosed && freehandPoints.length > 2) {
        const xs = freehandPoints.map(p => p.x * rotatedCanvas.width);
        const ys = freehandPoints.map(p => p.y * rotatedCanvas.height);
        const left = Math.floor(Math.min(...xs)), top = Math.floor(Math.min(...ys));
        outputCanvas.width = Math.max(1, Math.ceil(Math.max(...xs)) - left);
        outputCanvas.height = Math.max(1, Math.ceil(Math.max(...ys)) - top);
        if (document.getElementById('backgroundEnabled').checked) { outputContext.fillStyle = document.getElementById('backgroundColor').value; outputContext.fillRect(0, 0, outputCanvas.width, outputCanvas.height); }
        outputContext.beginPath();
        freehandPoints.forEach(function(p, i) { const x = p.x * rotatedCanvas.width - left, y = p.y * rotatedCanvas.height - top; if (i) outputContext.lineTo(x, y); else outputContext.moveTo(x, y); });
        outputContext.closePath(); outputContext.clip();
        outputContext.drawImage(rotatedCanvas, -left, -top);
        outputContext.save(); outputContext.translate(-left, -top); paintExtras(outputContext, rotatedCanvas.width, rotatedCanvas.height); outputContext.restore();
    } else if (useCrop && cropRect && cropMode.value === 'rectangle') {
        const sourceScaleX = rotatedCanvas.width / canvas.width;
        const sourceScaleY = rotatedCanvas.height / canvas.height;
        const sx = Math.max(0, Math.round(cropRect.x * sourceScaleX));
        const sy = Math.max(0, Math.round(cropRect.y * sourceScaleY));
        const sw = Math.min(rotatedCanvas.width - sx, Math.round(cropRect.width * sourceScaleX));
        const sh = Math.min(rotatedCanvas.height - sy, Math.round(cropRect.height * sourceScaleY));

        outputCanvas.width = Math.max(1, sw);
        outputCanvas.height = Math.max(1, sh);
        if (document.getElementById('backgroundEnabled').checked) { outputContext.fillStyle = document.getElementById('backgroundColor').value; outputContext.fillRect(0, 0, outputCanvas.width, outputCanvas.height); }
        outputContext.drawImage(rotatedCanvas, sx, sy, sw, sh, 0, 0, outputCanvas.width, outputCanvas.height);
        outputContext.save(); outputContext.translate(-sx, -sy); paintExtras(outputContext, rotatedCanvas.width, rotatedCanvas.height); outputContext.restore();
    }
    else {
        outputCanvas.width = rotatedCanvas.width;
        outputCanvas.height = rotatedCanvas.height;
        if (document.getElementById('backgroundEnabled').checked) { outputContext.fillStyle = document.getElementById('backgroundColor').value; outputContext.fillRect(0, 0, outputCanvas.width, outputCanvas.height); }
        outputContext.drawImage(rotatedCanvas, 0, 0); paintExtras(outputContext, rotatedCanvas.width, rotatedCanvas.height);
    }

    return limitOutputSize(outputCanvas);
}

async function exportEditedImage(useCrop) {
    return canvasToDataUrl(buildEditedOutputCanvas(useCrop));
}

async function exportEditedBlob(useCrop) {
    const outputCanvas = buildEditedOutputCanvas(useCrop);
    const hasTransparency = canvasHasTransparency(outputCanvas);
    const mimeType = hasTransparency ? 'image/png' : 'image/jpeg';
    const extension = hasTransparency ? 'png' : 'jpg';
    const blob = await canvasToBlob(outputCanvas, mimeType, hasTransparency ? undefined : 0.9);

    return {
        blob: blob,
        filename: 'edited-photo.' + extension
    };
}

async function loadSource(src, message) {
    showOverlay();

    try {
        sourceImage = await loadImage(src);
        currentImage = src;
        setRotation(0);
        resetCropToFullImage();
        renderEditor(true);
        setStatus(message || 'Photo loaded.');
    }
    catch (err) {
        console.error(err);
        alert('Unable to load photo.');
    }
    finally {
        hideOverlay();
    }
}

async function lockRotationForCrop() {
    if (!sourceImage) {
        return;
    }

    showOverlay();

    try {
        const rotatedCanvas = buildRotatedCanvas();
        const bakedImage = await canvasToDataUrl(rotatedCanvas);
        sourceImage = await loadImage(bakedImage);
        currentImage = bakedImage;
        rotationAngle = 0;
        rotationSlider.value = 0;
        rotationValue.innerHTML = '0&deg;';
        renderEditor(true);
        setStatus('Rotation locked. Draw the crop box now.');
    }
    catch (err) {
        console.error(err);
        alert('Unable to lock rotation for crop.');
    }
    finally {
        hideOverlay();
    }
}

rotationSlider.addEventListener('input', function() {
    setRotation(parseInt(this.value, 10) || 0);
});

document.querySelectorAll('[data-rotate]').forEach(function(button) {
    button.addEventListener('click', function() {
        setRotation(rotationAngle + (parseInt(this.dataset.rotate, 10) || 0));
    });
});

document.getElementById('lockRotationBtn').addEventListener('click', lockRotationForCrop);

document.getElementById('resetCropBtn').addEventListener('click', function() {
    freehandPoints = [];
    polygonClosed = false;
    document.getElementById('cropPreview').hidden = true;
    resetCropToFullImage();
    renderEditor(false);
    setStatus('Crop reset to full image.');
});

document.getElementById('resetOutlineBtn').addEventListener('click', function() {
    document.getElementById('resetCropBtn').click();
});

gridToggleBtn.addEventListener('click', function() {
    gridEnabled = !gridEnabled;
    this.textContent = gridEnabled ? 'Grid On' : 'Grid Off';
    renderEditor(false);
});

document.getElementById('restoreOriginalBtn').addEventListener('click', function() {
    captions = []; freehandPoints = []; polygonClosed = false; movingText = false; refreshTextSelection(); document.getElementById('backgroundEnabled').checked = false;
    loadSource(originalImage, 'Original photo restored in the editor. Save to make it permanent.');
});

function startCropDrag(event, pointerId) {
    if (!sourceImage || isDraggingCrop) return;
    if (movingText) {
        const index = selectedTextIndex(), p = getCanvasPoint(event);
        if (index >= 0) { captions[index].x = p.x / canvas.width; captions[index].y = p.y / canvas.height; }
        movingText = false; renderEditor(false); setStatus('Text moved. Save Changes to keep it.'); return;
    }
    if (placingText) {
        const p = getCanvasPoint(event), input = document.getElementById('captionText');
        if (input.value.trim()) { captions.push({text: input.value.trim(), x: p.x / canvas.width, y: p.y / canvas.height, size: Math.max(8, Math.min(200, Number(document.getElementById('captionSize').value) || 32)) / canvas.width, color: document.getElementById('captionColor').value}); refreshTextSelection(captions.length - 1); }
        placingText = false; renderEditor(false); setStatus('Text placed. Save Changes to keep it.'); return;
    }
    if (rotationAngle !== 0) {
        setStatus('Lock rotation before cropping a rotated image.');
        return;
    }

    if (cropMode.value === 'freehand') {
        if (polygonClosed) { setStatus('Outline complete. Select Full Image to start over.'); return; }
        const p = getCanvasPoint(event), bounds = canvas.getBoundingClientRect();
        const first = freehandPoints[0];
        const close = first && freehandPoints.length >= 3 && Math.hypot((p.x / canvas.width - first.x) * bounds.width, (p.y / canvas.height - first.y) * bounds.height) <= 15;
        if (close) { polygonClosed = true; setStatus('Outline complete. Preview Crop or Save Changes.'); }
        else { freehandPoints.push({x: p.x / canvas.width, y: p.y / canvas.height}); setStatus('Point added. Click the starting point to finish.'); }
        renderEditor(false);
        return;
    }

    isDraggingCrop = true;
    activeCropPointer = pointerId;
    cropBeforeDrag = cropRect ? { ...cropRect } : null;
    cropDragMoved = false;
    dragStart = getCanvasPoint(event);
}

function moveCropDrag(event, pointerId) {
    if (!isDraggingCrop || pointerId !== activeCropPointer) return;
    const point = getCanvasPoint(event);
    const bounds = canvas.getBoundingClientRect();
    // Require a meaningful rectangle in screen pixels before changing the crop.
    if (Math.abs(point.x - dragStart.x) * bounds.width / canvas.width >= 6 &&
        Math.abs(point.y - dragStart.y) * bounds.height / canvas.height >= 6) {
        cropDragMoved = true;
        updateCropFromDrag(point);
    }
}

function finishCropDrag(pointerId, cancelled) {
    if (!isDraggingCrop || pointerId !== activeCropPointer) return;
    const changed = cropDragMoved && !cancelled;
    if (!changed) cropRect = cropBeforeDrag;
    isDraggingCrop = false;
    activeCropPointer = null;
    dragStart = null;
    cropBeforeDrag = null;
    renderEditor(false);
    if (changed) setStatus('Crop area updated. Save Changes to keep it.');
}

cropMode.addEventListener('change', function() { freehandPoints = []; polygonClosed = false; renderEditor(false); });
document.getElementById('placeTextBtn').addEventListener('click', function() { if (!document.getElementById('captionText').value.trim()) { setStatus('Enter text first.'); return; } placingText = true; setStatus('Click or tap the image to place the text.'); });
document.getElementById('clearTextBtn').addEventListener('click', function() { captions = []; placingText = false; movingText = false; refreshTextSelection(); renderEditor(false); });
textSelection.addEventListener('change', function() { const i = selectedTextIndex(); if (i < 0) return; document.getElementById('captionText').value = captions[i].text; document.getElementById('captionSize').value = Math.round(captions[i].size * canvas.width); document.getElementById('captionColor').value = captions[i].color; });
document.getElementById('moveTextBtn').addEventListener('click', function() { if (selectedTextIndex() < 0) { setStatus('Select text first.'); return; } placingText = false; movingText = true; setStatus('Click or tap the new position for the selected text.'); });
document.getElementById('updateTextBtn').addEventListener('click', function() { const i = selectedTextIndex(), value = document.getElementById('captionText').value.trim(); if (i < 0 || !value) { setStatus('Select text and enter its new content.'); return; } captions[i].text = value; captions[i].color = document.getElementById('captionColor').value; captions[i].size = Math.max(8, Math.min(200, Number(document.getElementById('captionSize').value) || 32)) / canvas.width; refreshTextSelection(i); renderEditor(false); setStatus('Text updated.'); });
document.getElementById('deleteTextBtn').addEventListener('click', function() { const i = selectedTextIndex(); if (i < 0) { setStatus('Select text first.'); return; } captions.splice(i, 1); movingText = false; refreshTextSelection(); renderEditor(false); setStatus('Text removed.'); });
document.getElementById('previewCropBtn').addEventListener('click', async function() { try { if (cropMode.value === 'freehand' && !polygonClosed) { setStatus('Click the first point to finish the outline before previewing.'); return; } document.getElementById('cropPreviewImage').src = await exportEditedImage(true); document.getElementById('cropPreview').hidden = false; } catch (error) { setStatus('Unable to preview crop.'); } });
document.getElementById('closeCropPreview').addEventListener('click', function() { document.getElementById('cropPreview').hidden = true; });
['backgroundEnabled', 'backgroundColor'].forEach(function(id) { document.getElementById(id).addEventListener('input', function() { renderEditor(false); }); });

if (window.PointerEvent) {
    canvas.addEventListener('pointerdown', function(event) {
        if (!event.isPrimary || event.button !== 0) return;
        startCropDrag(event, event.pointerId);
        if (activeCropPointer === event.pointerId) {
            event.preventDefault();
            canvas.setPointerCapture(event.pointerId);
        }
    });
    canvas.addEventListener('pointermove', function(event) {
        moveCropDrag(event, event.pointerId);
    });
    canvas.addEventListener('pointerup', function(event) {
        moveCropDrag(event, event.pointerId);
        finishCropDrag(event.pointerId, false);
    });
    canvas.addEventListener('pointercancel', function(event) {
        finishCropDrag(event.pointerId, true);
    });
    canvas.addEventListener('lostpointercapture', function(event) {
        finishCropDrag(event.pointerId, true);
    });
}
else {
    // Older iOS versions do not expose Pointer Events.
    canvas.addEventListener('touchstart', function(event) {
        if (event.touches.length !== 1) return;
        const touch = event.changedTouches[0];
        startCropDrag(touch, touch.identifier);
        if (isDraggingCrop) event.preventDefault();
    }, { passive: false });
    canvas.addEventListener('touchmove', function(event) {
        if (!isDraggingCrop) return;
        event.preventDefault();
        for (const touch of event.changedTouches) moveCropDrag(touch, touch.identifier);
    }, { passive: false });
    canvas.addEventListener('touchend', function(event) {
        for (const touch of event.changedTouches) {
            moveCropDrag(touch, touch.identifier);
            finishCropDrag(touch.identifier, false);
        }
    });
    canvas.addEventListener('touchcancel', function(event) {
        for (const touch of event.changedTouches) finishCropDrag(touch.identifier, true);
    });
    canvas.addEventListener('mousedown', function(event) {
        if (event.button === 0) startCropDrag(event, 'mouse');
    });
    window.addEventListener('mousemove', function(event) { moveCropDrag(event, 'mouse'); });
    window.addEventListener('mouseup', function(event) {
        moveCropDrag(event, 'mouse');
        finishCropDrag('mouse', false);
    });
}

window.addEventListener('resize', function() {
    finishCropDrag(activeCropPointer, true);
    renderEditor(false);
});

document
.getElementById('saveForm')
.addEventListener('submit', async function(e) {
    e.preventDefault();
    if (cropMode.value === 'freehand' && !polygonClosed) { setStatus('Click the first point to finish the outline before saving.'); return; }
    showOverlay();

    try {
        const exportResult = await exportEditedBlob(true);
        if (recordType === 'industry_draft') {
            if (!window.opener || window.opener.closed) throw new Error('The Add Industry page is no longer open.');
            window.opener.postMessage({type: 'industry-photo-edited', blob: exportResult.blob, filename: exportResult.filename}, window.location.origin);
            window.close();
            hideOverlay();
            return;
        }
        const formData = new FormData();

        formData.append('action', 'save_image');
        formData.append('type', recordType);
        formData.append('id', recordId);
        formData.append('edited_image', exportResult.blob, exportResult.filename);

        const response = await fetch('save.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.error || 'Unable to save image.');
        }

        window.location.href = result.redirect_url;
    }
    catch (err) {
        console.error(err);
        hideOverlay();
        alert(err.message || 'Unable to save image.');
    }
});

function resizeDataUrlForBackgroundRemoval(dataUrl, maxWidth, maxHeight, quality) {
    return new Promise(function(resolve, reject) {
        const img = new Image();

        img.onload = function() {
            let width = img.naturalWidth || img.width;
            let height = img.naturalHeight || img.height;

            if (!width || !height) {
                reject(new Error('The editor could not read the image size before background removal.'));
                return;
            }

            const scale = Math.min(1, maxWidth / width, maxHeight / height);
            const targetWidth = Math.max(1, Math.round(width * scale));
            const targetHeight = Math.max(1, Math.round(height * scale));
            const tempCanvas = document.createElement('canvas');
            const tempContext = tempCanvas.getContext('2d');

            tempCanvas.width = targetWidth;
            tempCanvas.height = targetHeight;
            tempContext.fillStyle = '#ffffff';
            tempContext.fillRect(0, 0, targetWidth, targetHeight);
            tempContext.drawImage(img, 0, 0, targetWidth, targetHeight);
            resolve(tempCanvas.toDataURL('image/jpeg', quality));
        };

        img.onerror = function() {
            reject(new Error('The editor could not prepare the image before background removal.'));
        };

        img.src = dataUrl;
    });
}

document
.getElementById('removeBgBtn')
.addEventListener('click', async function() {
    if (cropMode.value === 'freehand' && !polygonClosed) { setStatus('Click the first point to finish the outline before removing the background.'); return; }
    if (captions.length) {
        setStatus('Remove the background before adding text. Clear text to continue.');
        return;
    }
    showOverlay();
    this.disabled = true;

    try {
        setStatus('Preparing image for background removal...');
        const fullImageData = await exportEditedImage(true);

        if (!fullImageData || fullImageData.length < 100) {
            throw new Error('The editor could not export the current image before background removal.');
        }

        const imageData = await resizeDataUrlForBackgroundRemoval(
            fullImageData,
            1800,
            1800,
            0.85
        );

        setStatus('Sending smaller image for background removal...');
        const formData = new FormData();
        formData.append('image', imageData);

        const response = await fetch(
            'remove_background.php',
            {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            }
        );

        const rawText = await response.text();
        let result = null;

        try {
            result = JSON.parse(rawText);
        }
        catch (jsonErr) {
            throw new Error(
                'Background removal returned a non-JSON response. HTTP ' +
                response.status + ': ' + rawText.substring(0, 500)
            );
        }

        if (!response.ok || !result.success) {
            throw new Error(result.error || 'Background removal failed. HTTP ' + response.status);
        }

        await loadSource(
            result.image,
            'Background removed. Review and save when ready.'
        );
    }
    catch (err) {
        console.error(err);
        alert(err.message || 'Background removal failed.');
        setStatus(err.message || 'Background removal failed.');
    }
    finally {
        hideOverlay();
        this.disabled = false;
    }
});

if (recordType === 'industry_draft') {
    window.addEventListener('message', function(event) {
        if (event.origin !== window.location.origin || event.source !== window.opener || !event.data || event.data.type !== 'industry-photo-source' || typeof event.data.image !== 'string' || !event.data.image.startsWith('data:image/')) return;
        originalImage = event.data.image;
        loadSource(event.data.image, 'Photo loaded.');
    });
    if (window.opener) window.opener.postMessage({type: 'industry-photo-ready'}, window.location.origin);
    else setStatus('Open this editor from the Add Industry page.');
} else {
    loadSource(currentImage, 'Photo loaded.');
}

</script>

<?php include '../includes/footer.php'; ?>




