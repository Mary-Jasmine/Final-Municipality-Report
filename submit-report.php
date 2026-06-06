<?php
require_once 'config.php';
redirectIfNotLogged();

$database = new Database();
$db = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $incident_type = sanitizeInput($_POST['incidentType']);
    if ($incident_type === 'other' && !empty($_POST['otherIncidentType'])) {
        $incident_type = sanitizeInput($_POST['otherIncidentType']);
    }

    $description = sanitizeInput($_POST['incidentDescription']);
    $location    = sanitizeInput($_POST['incidentLocation']);
    $user_id     = $_SESSION['user_id'];

    $latitude  = !empty($_POST['incidentLatitude'])  ? floatval($_POST['incidentLatitude'])  : null;
    $longitude = !empty($_POST['incidentLongitude']) ? floatval($_POST['incidentLongitude']) : null;

    // Derive barangay_id from the submitted barangay name that the JS resolved via reverse-geocode.
    // Falls back to null if not matched — no hard block on submission.
    $barangay_id = null;
    if (!empty($_POST['barangay_name'])) {
        $bgy_name = sanitizeInput($_POST['barangay_name']);
        $bgy_stmt = $db->prepare("SELECT barangay_id FROM barangay_stats WHERE barangay_name = :n LIMIT 1");
        $bgy_stmt->execute([':n' => $bgy_name]);
        $bgy_row = $bgy_stmt->fetch(PDO::FETCH_ASSOC);
        $barangay_id = $bgy_row['barangay_id'] ?? null;
    }

    try {
        $query = "INSERT INTO incidents (user_id, incident_type, description, location, barangay_id, latitude, longitude, status)
                  VALUES (:user_id, :incident_type, :description, :location, :barangay_id, :latitude, :longitude, 'Pending')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id',       $user_id);
        $stmt->bindParam(':incident_type', $incident_type);
        $stmt->bindParam(':description',   $description);
        $stmt->bindParam(':location',      $location);
        $stmt->bindParam(':barangay_id',   $barangay_id);
        $stmt->bindParam(':latitude',      $latitude);
        $stmt->bindParam(':longitude',     $longitude);

        if ($stmt->execute()) {
            $incident_id = $db->lastInsertId();

            if (!empty($_FILES['fileUpload']['name'][0])) {
                $upload_dir = "uploads/incidents/";
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

                foreach ($_FILES['fileUpload']['tmp_name'] as $key => $tmp_name) {
                    $file_name = basename($_FILES['fileUpload']['name'][$key]);
                    $file_path = $upload_dir . uniqid() . '_' . $file_name;
                    if (move_uploaded_file($tmp_name, $file_path)) {
                        $file_stmt = $db->prepare("INSERT INTO incident_files (incident_id, file_name, file_path)
                                                   VALUES (:incident_id, :file_name, :file_path)");
                        $file_stmt->execute([
                            ':incident_id' => $incident_id,
                            ':file_name'   => $file_name,
                            ':file_path'   => $file_path,
                        ]);
                    }
                }
            }

            $success = "Incident report submitted successfully! Your incident ID is: #" . str_pad($incident_id, 5, '0', STR_PAD_LEFT);
        }
    } catch (PDOException $e) {
        $error = "Failed to submit report: " . $e->getMessage();
    }
}

$user_incidents_query = "SELECT i.*, b.barangay_name FROM incidents i
                         LEFT JOIN barangay_stats b ON i.barangay_id = b.barangay_id
                         WHERE user_id = :user_id ORDER BY submitted_at DESC";
$user_incidents_stmt = $db->prepare($user_incidents_query);
$user_incidents_stmt->bindParam(':user_id', $_SESSION['user_id']);
$user_incidents_stmt->execute();
$user_incidents = $user_incidents_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Submit Report - City Incident Reporting</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<style>
/* ── Map picker ─────────────────────────────────────────── */
.map-picker-wrapper {
    margin-left: 10%;
    margin-top: 6px;
    width: 90%;
}
.map-picker-label {
    font-size: 13px;
    color: #9ca3af;
    margin-bottom: 6px;
    display: block;
}
#pinMap {
    width: 100%;
    height: 320px;
    border-radius: 10px;
    border: 2px solid #374151;
    cursor: crosshair;
}
.map-actions {
    display: flex;
    gap: 10px;
    margin-top: 8px;
    flex-wrap: wrap;
}
.map-actions button {
    padding: 7px 16px;
    border: none;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: opacity .15s;
}
.map-actions button:hover { opacity: .85; }
#useMyLocationBtn  { background: #007bff; color: #fff; }
#clearPinBtn       { background: #6b7280; color: #fff; }
.pin-coords {
    font-size: 12px;
    color: #6b7280;
    margin-top: 4px;
}
.pin-coords span { font-weight: 600; color: #d1d5db; }

/* ── History table ──────────────────────────────────────── */
.history-table-scroll {
    max-height: 400px;
    overflow-y: auto;
    background-color: whitesmoke;
    border-radius: 8px;
    padding: 5px;
}
.history-table-scroll table { width: 100%; border-collapse: collapse; }
.history-table-scroll table thead th {
    position: sticky; top: 0;
    background: #171515ff; color: #fff;
    z-index: 2; padding: 8px; text-align: left;
}
.history-table-scroll table tbody td { padding: 8px; color: #000; }
.status-badge { padding: 3px 6px; border-radius: 4px; color: #fff; }
.status-badge.Pending     { background-color: orange; }
.status-badge.Resolved    { background-color: green; }
.status-badge.In-progress { background-color: blue; }
</style>
</head>
<body class="dashboard-page">

<?php include 'header.php'; ?>

<div class="report-container">
    <div class="report-content" style="color:#f0f0f0;">
        <header class="page-header">
            <h1>Submit Report</h1>
        </header>

        <div class="report-section">
            <div class="section-card" style="width:75%; margin-left:12%;">
                <h2 style="margin-left:10%;">Submit New Incident Report</h2>
                <p class="section-subtitle" style="margin-left:10%;">Please provide details about the incident you wish to report.</p>

                <?php if (isset($success)): ?>
                    <div class="success-message" style="color:green; margin-bottom:15px;"><?= $success ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="error-message" style="color:red; margin-bottom:15px;"><?= $error ?></div>
                <?php endif; ?>

                <form class="incident-form" method="POST" enctype="multipart/form-data">

                    <!-- Incident type -->
                    <div class="form-group" style="margin-left:10%;">
                        <label for="incidentType">Incident Type</label>
                        <select id="incidentType" name="incidentType" required>
                            <option value="">Select incident type</option>
                            <option value="road-hazard">Road Hazard</option>
                            <option value="waste-management">Waste Management</option>
                            <option value="public-safety">Public Safety</option>
                            <option value="infrastructure">Infrastructure Damage</option>
                            <option value="traffic">Traffic Congestion</option>
                            <option value="environmental">Environmental Issue</option>
                            <option value="emergency">Emergency</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div class="form-group" id="otherTypeGroup" style="margin-left:10%; display:none;">
                        <label for="otherIncidentType">Please Specify Incident Type</label>
                        <input type="text" id="otherIncidentType" name="otherIncidentType" placeholder="e.g., Illegal Dumping" />
                    </div>

                    <!-- Description -->
                    <div class="form-group" style="margin-left:10%;">
                        <label for="incidentDescription">Detailed Description</label>
                        <textarea id="incidentDescription" name="incidentDescription" rows="5"
                                  placeholder="Describe the incident..." required></textarea>
                    </div>

                    <!-- Location text (auto-filled by map) -->
                    <div class="form-group" style="margin-left:10%;">
                        <label for="incidentLocation">Location Address</label>
                        <input type="text" id="incidentLocation" name="incidentLocation"
                               placeholder="Pin a location on the map below — or type manually" required>
                    </div>

                    <!-- ── Interactive pinpoint map ───────────────────────── -->
                    <div class="map-picker-wrapper">
                        <span class="map-picker-label">
                            📍 Click anywhere on the map to drop a pin, or use the button to jump to your current position.
                        </span>
                        <div id="pinMap"></div>
                        <div class="map-actions">
                            <button type="button" id="useMyLocationBtn">📡 Use My Current Location</button>
                            <button type="button" id="clearPinBtn">✕ Clear Pin</button>
                        </div>
                        <p class="pin-coords" id="pinCoordsDisplay" style="display:none;">
                            Pinned at <span id="pinLatDisplay">—</span>, <span id="pinLngDisplay">—</span>
                        </p>
                    </div>

                    <!-- Hidden fields submitted with the form -->
                    <input type="hidden" id="incidentLatitude"  name="incidentLatitude"  value="">
                    <input type="hidden" id="incidentLongitude" name="incidentLongitude" value="">
                    <!-- Barangay resolved by reverse-geocode, no longer a user-facing dropdown -->
                    <input type="hidden" id="barangay_name"     name="barangay_name"     value="">

                    <!-- File upload -->
                    <div class="form-group" style="margin-left:10%; margin-top:18px;">
                        <label for="fileUpload">Upload Photos/Videos (Optional)</label>
                        <div class="file-upload-area" style="max-width:650px; height:2%;">
                            <input type="file" id="fileUpload" name="fileUpload[]" multiple accept="image/*,video/*">
                            <div class="upload-placeholder">
                                <span class="upload-icon">📁</span>
                                <span class="upload-text">Select Files</span>
                                <span class="upload-subtext">No files chosen</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions" style="margin-left:10%;">
                        <button type="button" class="clear-btn" style="color:white;" onclick="clearForm()">Clear Form</button>
                        <button type="submit" class="submit-btn">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- History table -->
        <div class="history-section" style="width:75%; margin-left:12.5%; margin-top:30px; background-color:#f0f0f0; padding:25px; border-radius:8px;">
            <h2 style="color:black;">My Incident Report History</h2>
            <div class="history-table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th>Incident ID</th><th>Type</th><th>Status</th>
                            <th>Date Submitted</th><th>Location</th><th>Barangay</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($user_incidents as $incident): ?>
                        <tr>
                            <td>#<?= str_pad($incident['incident_id'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td><?= ucfirst(str_replace('-', ' ', $incident['incident_type'])) ?></td>
                            <td><span class="status-badge <?= $incident['status'] ?>"><?= ucfirst($incident['status']) ?></span></td>
                            <td><?= date('Y-m-d', strtotime($incident['submitted_at'])) ?></td>
                            <td><?= htmlspecialchars($incident['location']) ?></td>
                            <td><?= htmlspecialchars($incident['barangay_name'] ?? '—') ?></td>
                            <td><button class="action-btn" style="background-color:#a20606ff;"
                                        onclick="viewIncident(<?= $incident['incident_id'] ?>)">View</button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p style="margin-top:10px; margin-bottom:40px; color:black; background-color:white;">
                Total Reports: <?= count($user_incidents) ?>
            </p>
        </div>

        <!-- Incident detail modal -->
        <div id="incidentModal" class="modal" style="display:none;">
            <div class="modal-content" style="max-width:685px; margin:5% auto; position:relative;">
                <span class="close" onclick="closeIncidentModal()">&times;</span>
                <h2 style="margin-bottom:15px; color:#000;">Incident Report Details</h2>
                <div id="modalBody" style="line-height:1.6; height:70%; color:black;">Loading...</div>
            </div>
        </div>
    </div>
</div>

<?php include "footer.html"; ?>

<script>
// ── Map setup ────────────────────────────────────────────────────────────────
// Default center: San Pablo City, Laguna (adjust to your municipality)
const DEFAULT_CENTER = [14.0686, 121.3250];
const DEFAULT_ZOOM   = 14;

const pinMap = L.map('pinMap', { center: DEFAULT_CENTER, zoom: DEFAULT_ZOOM });
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap contributors'
}).addTo(pinMap);

let pinMarker = null; // currently placed marker

// Place or move the pin to [lat, lng], reverse-geocode, fill form fields
async function setPin(lat, lng) {
    const latF = parseFloat(lat.toFixed(6));
    const lngF = parseFloat(lng.toFixed(6));

    // Move or create marker
    if (pinMarker) {
        pinMarker.setLatLng([latF, lngF]);
    } else {
        pinMarker = L.marker([latF, lngF], { draggable: true }).addTo(pinMap);
        // Allow dragging the pin to fine-tune position
        pinMarker.on('dragend', function () {
            const pos = pinMarker.getLatLng();
            setPin(pos.lat, pos.lng);
        });
    }

    pinMap.panTo([latF, lngF]);

    // Update hidden fields
    document.getElementById('incidentLatitude').value  = latF;
    document.getElementById('incidentLongitude').value = lngF;

    // Show coords label
    document.getElementById('pinLatDisplay').textContent = latF;
    document.getElementById('pinLngDisplay').textContent = lngF;
    document.getElementById('pinCoordsDisplay').style.display = 'block';

    // Reverse-geocode to fill address + detect barangay
    try {
        const res  = await fetch(
            `https://nominatim.openstreetmap.org/reverse?format=json&lat=${latF}&lon=${lngF}&zoom=18&addressdetails=1`
        );
        const data = await res.json();

        if (data && data.display_name) {
            document.getElementById('incidentLocation').value = data.display_name;
        }

        // Try to extract a barangay/suburb name from the address object
        const addr = data.address || {};
        const bgy  = addr.suburb || addr.village || addr.neighbourhood || addr.quarter || '';
        document.getElementById('barangay_name').value = bgy;

        // Update marker popup
        pinMarker.bindPopup(
            `<strong>📍 Pinned Location</strong><br>${data.display_name || `${latF}, ${lngF}`}`
        ).openPopup();

    } catch (err) {
        console.error('Reverse geocode failed:', err);
        document.getElementById('incidentLocation').value = `${latF}, ${lngF}`;
        pinMarker.bindPopup(`📍 ${latF}, ${lngF}`).openPopup();
    }
}

// Click on map → drop pin
pinMap.on('click', function (e) {
    setPin(e.latlng.lat, e.latlng.lng);
});

// "Use My Current Location" button
document.getElementById('useMyLocationBtn').addEventListener('click', function () {
    const btn = this;
    if (!navigator.geolocation) { alert('GPS not supported by your browser.'); return; }
    btn.textContent = 'Locating…';
    btn.disabled    = true;

    navigator.geolocation.getCurrentPosition(
        function (pos) {
            setPin(pos.coords.latitude, pos.coords.longitude).then(() => {
                pinMap.setView([pos.coords.latitude, pos.coords.longitude], 17);
                btn.textContent = '📡 Use My Current Location';
                btn.disabled    = false;
            });
        },
        function () {
            alert('Location permission denied or unavailable.');
            btn.textContent = '📡 Use My Current Location';
            btn.disabled    = false;
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
    );
});

// "Clear Pin" button
document.getElementById('clearPinBtn').addEventListener('click', function () {
    if (pinMarker) { pinMap.removeLayer(pinMarker); pinMarker = null; }
    document.getElementById('incidentLatitude').value  = '';
    document.getElementById('incidentLongitude').value = '';
    document.getElementById('incidentLocation').value  = '';
    document.getElementById('barangay_name').value     = '';
    document.getElementById('pinCoordsDisplay').style.display = 'none';
});

// Ensure map tiles render correctly once the page is fully laid out
setTimeout(() => pinMap.invalidateSize(), 400);

// ── Incident type "Other" toggle ─────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect    = document.getElementById('incidentType');
    const otherGroup    = document.getElementById('otherTypeGroup');
    const otherInput    = document.getElementById('otherIncidentType');

    function toggleOther() {
        if (typeSelect.value === 'other') {
            otherGroup.style.display = 'block';
            otherInput.setAttribute('required', 'required');
        } else {
            otherGroup.style.display = 'none';
            otherInput.removeAttribute('required');
            otherInput.value = '';
        }
    }
    typeSelect.addEventListener('change', toggleOther);
    toggleOther();

    document.getElementById('fileUpload').addEventListener('change', function () {
        const count = this.files.length;
        document.querySelector('.upload-subtext').textContent =
            count > 0 ? count + ' file(s) selected' : 'No files chosen';
    });
});

// ── Clear form ───────────────────────────────────────────────────────────────
function clearForm() {
    document.querySelector('.incident-form').reset();
    document.querySelector('.upload-subtext').textContent = 'No files chosen';

    // Reset "Other" input
    const otherGroup = document.getElementById('otherTypeGroup');
    const otherInput = document.getElementById('otherIncidentType');
    if (otherGroup) otherGroup.style.display = 'none';
    if (otherInput) { otherInput.value = ''; otherInput.removeAttribute('required'); }

    // Remove pin
    if (pinMarker) { pinMap.removeLayer(pinMarker); pinMarker = null; }
    document.getElementById('pinCoordsDisplay').style.display = 'none';
    document.getElementById('incidentLatitude').value  = '';
    document.getElementById('incidentLongitude').value = '';
    document.getElementById('barangay_name').value     = '';

    pinMap.setView(DEFAULT_CENTER, DEFAULT_ZOOM);
}

// ── View incident modal ───────────────────────────────────────────────────────
function ucfirst(str) {
    if (typeof str !== 'string' || !str.length) return str;
    return str.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
}

function viewIncident(incidentId) {
    const modal     = document.getElementById('incidentModal');
    const modalBody = document.getElementById('modalBody');
    modal.style.display = 'block';
    modalBody.innerHTML = 'Loading…';

    fetch('fetch_incident.php?id=' + incidentId)
        .then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.text(); })
        .then(text => {
            let data;
            try { data = JSON.parse(text); }
            catch (e) {
                modalBody.innerHTML = `<p style='color:red;'>Fatal JSON error — raw response:</p>
                    <pre style="white-space:pre-wrap;background:#eee;padding:10px;max-height:200px;overflow-y:auto;">${text}</pre>`;
                return;
            }
            if (data.error) { modalBody.innerHTML = `<p style='color:red;'>${data.error}</p>`; return; }

            const inc   = data.incident;
            const files = data.files;

            let fileHTML = '<p>No attachments.</p>';
            if (files.length > 0) {
                fileHTML = '<div style="overflow-y:auto;padding-right:15px;">' +
                    files.map(f => {
                        const ext      = f.file_path.split('.').pop().toLowerCase();
                        const fullPath = f.file_path.startsWith('uploads/') ? f.file_path : 'uploads/incidents/' + f.file_path;
                        if (['jpg','jpeg','png','gif','webp'].includes(ext))
                            return `<img src="${fullPath}" alt="Attachment" style="max-width:100%;height:auto;margin-bottom:10px;border-radius:5px;">`;
                        return `<video controls style="max-width:100%;height:auto;margin-bottom:10px;border-radius:5px;"><source src="${fullPath}"></video>`;
                    }).join('<hr style="border-color:#ccc;margin:10px 0;">') +
                '</div>';
            }

            // Show a small static map if coords exist
            let mapSnippet = '';
            if (inc.latitude && inc.longitude) {
                const mapId = 'modalMap_' + inc.incident_id;
                mapSnippet = `<div id="${mapId}" style="width:100%;height:180px;border-radius:8px;margin:12px 0;"></div>`;
            }

            modalBody.innerHTML = `
                <p><strong>Incident ID:</strong> #${String(inc.incident_id).padStart(5,'0')}</p>
                <p><strong>Type:</strong> ${ucfirst(inc.incident_type.replace(/-/g,' '))}</p>
                <p><strong>Status:</strong> <span class="status-badge ${inc.status}">${ucfirst(inc.status)}</span></p>
                <p><strong>Date Submitted:</strong> ${inc.submitted_at}</p>
                <p><strong>Location:</strong> ${inc.location}</p>
                <p><strong>Barangay:</strong> ${data.barangay_name || '—'}</p>
                <p><strong>Description:</strong><br>${inc.description}</p>
                ${mapSnippet}
                <h3 style="margin-top:20px;border-top:1px solid #ccc;padding-top:10px;">Attachments</h3>
                ${fileHTML}`;

            // Render the small map after the HTML is injected
            if (inc.latitude && inc.longitude) {
                const mapId   = 'modalMap_' + inc.incident_id;
                const miniMap = L.map(mapId, {
                    center: [inc.latitude, inc.longitude],
                    zoom: 16,
                    zoomControl: false,
                    dragging: false,
                    scrollWheelZoom: false
                });
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19 }).addTo(miniMap);
                L.marker([inc.latitude, inc.longitude]).addTo(miniMap);
                setTimeout(() => miniMap.invalidateSize(), 300);
            }
        })
        .catch(err => {
            modalBody.innerHTML = `<p style='color:red;'>Fetch error — see console.</p>`;
            console.error(err);
        });
}

function closeIncidentModal() { document.getElementById('incidentModal').style.display = 'none'; }
window.onclick = e => { if (e.target === document.getElementById('incidentModal')) closeIncidentModal(); };
</script>

</body>
</html>