<?php
require_once 'config.php';

$videos = [];
$guides = [];
try {
    $db = (new Database())->getConnection();
    if ($db) {
        $videos = getResourcesByType($db, 'video');
        $guides = getResourcesByType($db, 'guide');
    }
} catch (Exception $e) {
    // If the database fails, the page will fall back to the static content below.
}

function getVideoEmbedUrl($source) {
    if (empty($source)) {
        return '';
    }
    if (strpos($source, 'youtube.com/watch') !== false) {
        $url = parse_url($source);
        parse_str($url['query'] ?? '', $query);
        if (!empty($query['v'])) {
            return 'https://www.youtube.com/embed/' . $query['v'];
        }
    }
    if (strpos($source, 'youtu.be/') !== false) {
        $parts = explode('youtu.be/', $source);
        if (!empty($parts[1])) {
            $id = strtok($parts[1], '?');
            return 'https://www.youtube.com/embed/' . $id;
        }
    }
    if (strpos($source, 'youtube.com/embed/') !== false) {
        return $source;
    }
    if (strpos($source, 'vimeo.com/') !== false) {
        $parts = explode('vimeo.com/', $source);
        if (!empty($parts[1])) {
            $id = strtok($parts[1], '?');
            return 'https://player.vimeo.com/video/' . $id;
        }
    }
    return $source;
}

function isLocalVideoFile($source) {
    $ext = strtolower(pathinfo($source, PATHINFO_EXTENSION));
    return in_array($ext, ['mp4','webm','ogg','mov']);
}

function getVideoThumbnailUrl($source) {
    if (empty($source)) {
        return null;
    }

    if (strpos($source, 'youtube.com/watch') !== false || strpos($source, 'm.youtube.com/watch') !== false) {
        $url = parse_url($source);
        parse_str($url['query'] ?? '', $query);
        if (!empty($query['v'])) {
            return 'https://img.youtube.com/vi/' . $query['v'] . '/hqdefault.jpg';
        }
    }

    if (strpos($source, 'youtu.be/') !== false) {
        $parts = explode('youtu.be/', $source);
        if (!empty($parts[1])) {
            $id = strtok($parts[1], '?');
            return 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
        }
    }

    if (strpos($source, 'youtube.com/embed/') !== false) {
        $parts = explode('youtube.com/embed/', $source);
        if (!empty($parts[1])) {
            $id = strtok($parts[1], '?');
            return 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
        }
    }

    if (strpos($source, 'youtube.com/shorts/') !== false) {
        $parts = explode('youtube.com/shorts/', $source);
        if (!empty($parts[1])) {
            $id = strtok($parts[1], '?');
            return 'https://img.youtube.com/vi/' . $id . '/hqdefault.jpg';
        }
    }

    return null;
}

function getVideoPreviewLabel($source, $localVideo) {
    if (!empty($source) && $localVideo) {
      
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements and Alerts</title>

<style>
    .content {
        max-width: 1000px;
        margin: 0 auto;
        padding: 40px 20px;
        min-height: 70vh; 
    }
        body.ann-body{
            background: linear-gradient(rgba(0, 0, 0, 0.727), rgba(0, 0, 0, 0.705)), url('chujjrch.jpeg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }

        .info-banner {
        background-color: #e8f5e9;
        border-left: 4px solid var(--green, #2d7a3a);
        padding: 15px;
        border-radius: var(--radius, 8px);
        margin-bottom: 30px;
        display: flex;
        gap: 12px;
        font-size: 1rem;
        color: var(--text-primary, #333);
        line-height: 1.5;
    }

    .info-icon {
        color: var(--green, #2d7a3a);
        font-size: 1.5rem;
        flex-shrink: 0;
    }
    
    .guides-grid, .videos-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
        gap: 20px;
        margin-top: 20px;
        margin-bottom: 40px;
    }

    .guide-card, .video-card {
        background-color: var(--card, white);
        border-radius: var(--radius, 8px);
        overflow: hidden;
        box-shadow: var(--shadow, 0 4px 12px rgba(0, 0, 0, 0.04));
        display: flex;
        flex-direction: column;
        transition: transform 0.2s;
    }
    .guide-card:hover, .video-card:hover {
        transform: translateY(-3px);
    }
    
    .card-image img {
        width: 100%;
        height: 140px;
        object-fit: cover;
    }

    .pdf-thumbnail-placeholder {
        width: 100%;
        height: 140px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 8px;
        background: #f8f9fb;
        color: #334155;
        font-size: 0.95rem;
        padding: 16px;
        text-align: center;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
    }

    .pdf-thumbnail-icon {
        font-size: 2rem;
    }

    .video-thumbnail {
        width: 100%;
        padding-bottom: 56.25%;
        position: relative;
        background: #f3f4f6;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .video-thumbnail img,
    .video-thumbnail video {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .video-thumbnail .local-video-preview {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        background: #000;
    }

    .video-placeholder {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        color: #444;
        font-size: 1rem;
        text-align: center;
        padding: 12px;
        pointer-events: none;
    }

    .video-placeholder .play-icon {
        font-size: 40px;
        margin-bottom: 10px;
    }

    .card-content, .video-content {
        padding: 15px;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        min-height: 180px;
    }
    
    .video-actions {
        margin-top: auto;
    }
    
    .card-badge {
        display: inline-block;
        background-color: var(--green, #2d7a3a);
        color: white;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 12px;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .card-title, .video-title {
        font-size: 1rem;
        font-weight: 700;
        color: var(--text-primary);
        margin-bottom: 8px;
    }

    .card-description, .video-description {
        font-size: 0.9rem;
        color: var(--text-secondary);
        line-height: 1.4;
        margin-bottom: 15px;
        flex-grow: 1;
    }

    .read-guide-btn, .watch-now-btn {
        width: 100%;
        padding: 10px;
        background-color: var(--blue, #3b82f6);
        color: white;
        border: none;
        border-radius: 4px;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color 0.2s;
    }
    .container {max-width: 1200px;margin: auto;padding: 1%; background-color: white;margin-top: 5%;border-radius: 14px;margin-bottom: 7%}

    .read-guide-btn:hover, .watch-now-btn:hover {
        background-color: #2563eb;
    }

    /* ── Modal styles ── */
    .modal-backdrop {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.55);
        z-index: 9999;
        align-items: center;
        justify-content: center;
    }
    .modal-backdrop.open { display: flex; }

    .modal-box {
        background: white;
        border-radius: 12px;
        width: min(860px, 95vw);
        height: min(90vh, 700px);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        box-shadow: 0 20px 60px rgba(0,0,0,0.3);
    }

    .modal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 18px;
        border-bottom: 1px solid #eee;
        flex-shrink: 0;
    }

    .modal-title {
        font-size: 1rem;
        font-weight: 700;
        color: #333;
    }

    .modal-close {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #666;
        line-height: 1;
        padding: 4px 8px;
        border-radius: 6px;
    }
    .modal-close:hover { background: #f0f0f0; color: #000; }

    .modal-body {
        flex: 1;
        overflow: hidden;
    }
    .modal-body iframe {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }

    .modal-footer {
        padding: 10px 18px;
        border-top: 1px solid #eee;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        flex-shrink: 0;
    }

    .open-tab-btn {
        padding: 8px 16px;
        background: none;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 0.9rem;
        cursor: pointer;
        color: #333;
    }
    .open-tab-btn:hover { background: #f5f5f5; }

    .close-btn2 {
        padding: 8px 16px;
        background: var(--blue, #3b82f6);
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 0.9rem;
        font-weight: 600;
        cursor: pointer;
    }
    .close-btn2:hover { background: #2563eb; }
</style>

<body class="ann-body">
    <?php include 'header.php'; ?>
    <div class="container">
<div class="content">
    <h1 class="page-title">First Aid & Disaster Preparedness</h1>

    <div class="info-banner">
        <i class="fas fa-heart-pulse info-icon"></i>
        <div>All information on this page is carefully curated and verified by municipal health and disaster preparedness officials to ensure accuracy and reliability.</div>
    </div>

    <h2 class="section-title">Offline-Ready Guides</h2>
    <p class="section-description">Access essential first aid guides, even without an internet connection, to be prepared for any situation.</p>

    <div class="guides-grid">
        <?php if (!empty($guides)): ?>
            <?php foreach ($guides as $guide): ?>
                <?php
                    $guideSource = $guide['source'] ?? null;
                    $guideExt = strtolower(pathinfo($guideSource, PATHINFO_EXTENSION));
                    $isLocalImage = $guideSource && !filter_var($guideSource, FILTER_VALIDATE_URL) && in_array($guideExt, ['jpg','jpeg','png','gif','webp']);
                    $isPdfGuide = $guideSource && $guideExt === 'pdf';
                ?>
                <div class="guide-card">
                    <div class="card-image">
                        <?php if ($isLocalImage): ?>
                            <img src="<?= htmlspecialchars($guideSource) ?>" alt="<?= htmlspecialchars($guide['title']) ?>">
                        <?php elseif ($isPdfGuide): ?>
                            <div class="pdf-thumbnail-placeholder">
                                <span class="pdf-thumbnail-icon">📄</span>
                                <span>PDF Guide</span>
                            </div>
                        <?php else: ?>
                            <img src="cpr.png" alt="<?= htmlspecialchars($guide['title']) ?>">
                        <?php endif; ?>
                    </div>
                    <div class="card-content">
                        <div class="card-badge"><?= htmlspecialchars($guide['category'] ?: 'Guide') ?></div>
                        <div class="card-title"><?= htmlspecialchars($guide['title']) ?></div>
                        <div class="card-description"><?= htmlspecialchars(substr($guide['description'], 0, 120)) ?><?= strlen($guide['description']) > 120 ? '...' : '' ?></div>
                        <button type="button" class="read-guide-btn" data-resource='<?= htmlspecialchars(json_encode($guide), ENT_QUOTES, 'UTF-8') ?>'>Read Guide</button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="guide-card">
                <div class="card-content">
                    <div class="card-title">No guides available yet.</div>
                    <div class="card-description">Admin has not added first aid guides yet. Please check back later.</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <h2 class="section-title">Video Tutorials</h2>
    <p class="section-description">Watch these informative videos for practical demonstrations on disaster preparedness and first aid techniques.</p>

    <div class="videos-grid">
        <?php if (!empty($videos)): ?>
            <?php foreach ($videos as $video): ?>
                <?php
                    $source = $video['source'] ?? '';
                    $embedUrl = getVideoEmbedUrl($source);
                    $isRemote = filter_var($source, FILTER_VALIDATE_URL);
                    $localVideo = !$isRemote && isLocalVideoFile($source);
                    $thumbnail = getVideoThumbnailUrl($source);
                ?>
                <div class="video-card">
                    <div class="video-thumbnail">
                        <?php if (!empty($thumbnail)): ?>
                            <img src="<?= htmlspecialchars($thumbnail) ?>" alt="<?= htmlspecialchars($video['title']) ?> thumbnail">
                        <?php elseif ($localVideo): ?>
                            <video muted preload="metadata" playsinline class="local-video-preview">
                                <source src="<?= htmlspecialchars($source) ?>" type="video/<?= htmlspecialchars(strtolower(pathinfo($source, PATHINFO_EXTENSION))) ?>">
                            </video>
                        <?php endif; ?>
                        <div class="video-placeholder">
                            <div class="play-icon">▶</div>
                            <div><?= htmlspecialchars(getVideoPreviewLabel($source, $localVideo)) ?></div>
                        </div>
                    </div>
                    <div class="video-content">
                        <div class="video-title"><?= htmlspecialchars($video['title']) ?></div>
                        <div class="video-description"><?= htmlspecialchars(substr($video['description'], 0, 120)) ?><?= strlen($video['description']) > 120 ? '...' : '' ?></div>
                        <div class="video-actions">
                            <button type="button" class="watch-now-btn" data-resource='<?= htmlspecialchars(json_encode($video), ENT_QUOTES, 'UTF-8') ?>'>Watch Now</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="video-card">
                <div class="video-content">
                    <div class="video-title">No videos available yet.</div>
                    <div class="video-description">Admin has not added any video resources yet. Please check back later.</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</div>

<!-- Video Modal -->
<div class="modal-backdrop" id="videoModal">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title" id="videoModalTitle">Video</span>
            <button class="modal-close" onclick="closeVideo()" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body" id="videoView"></div>
        <div class="modal-footer">
            <button class="open-tab-btn" onclick="openVideoInTab()">&#8599; Open in new tab</button>
            <button class="close-btn2" onclick="closeVideo()">Close</button>
        </div>
    </div>
</div>

<!-- PDF Guide Modal -->
<div class="modal-backdrop" id="guideModal">
    <div class="modal-box">
        <div class="modal-header">
            <span class="modal-title" id="modalTitle">Guide</span>
            <button class="modal-close" onclick="closeGuide()" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body" id="guideView"></div>
        <div class="modal-footer">
            <button class="open-tab-btn" onclick="openInTab()">&#8599; Open in new tab</button>
            <button class="close-btn2" onclick="closeGuide()">Close</button>
        </div>
    </div>
</div>

<script>
    let currentPdf = '';

    function escapeHtml(text) {
        return text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    let currentGuideSource = '';
    let currentVideoUrl = '';

    function getExtension(path) {
        if (!path) return '';
        return path.split('.').pop().split(/[#?]/)[0].toLowerCase();
    }

    function isImageFile(ext) {
        return ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext);
    }

    function isDocFile(ext) {
        return ['doc', 'docx'].includes(ext);
    }

    function openGuide(guide) {
        document.getElementById('modalTitle').textContent = guide.title || 'Guide';
        const container = document.getElementById('guideView');
        container.innerHTML = '';
        currentGuideSource = guide.source || '';

        const source = guide.source || '';
        const ext = getExtension(source);

        if (source && isImageFile(ext)) {
            const img = document.createElement('img');
            img.src = source;
            img.alt = guide.title || 'Guide';
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = 'contain';
            container.appendChild(img);
        } else if (source && ext === 'pdf') {
            const iframe = document.createElement('iframe');
            iframe.src = source;
            iframe.title = guide.title || 'Guide';
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.frameBorder = '0';
            container.appendChild(iframe);
        } else if (source && isDocFile(ext)) {
            container.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #333;">
                    <div style="font-size: 48px; margin-bottom: 20px;">📘</div>
                    <h3 style="margin: 0 0 12px 0;">Document Preview Not Available</h3>
                    <p style="margin: 0 0 24px 0; max-width: 460px;">This document can be downloaded and opened in a compatible application.</p>
                </div>
            `;
        } else if (source) {
            const iframe = document.createElement('iframe');
            iframe.src = source;
            iframe.title = guide.title || 'Guide';
            iframe.style.width = '100%';
            iframe.style.height = '100%';
            iframe.frameBorder = '0';
            container.appendChild(iframe);
        } else if (guide.content) {
            const textBlock = document.createElement('div');
            textBlock.style.padding = '24px';
            textBlock.style.height = '100%';
            textBlock.style.overflowY = 'auto';
            textBlock.style.whiteSpace = 'pre-wrap';
            textBlock.style.fontFamily = 'inherit';
            textBlock.style.fontSize = '15px';
            textBlock.textContent = guide.content;
            container.appendChild(textBlock);
        } else {
            container.innerHTML = '<div style="padding:24px;">This guide is not available yet.</div>';
        }

        document.getElementById('guideModal').classList.add('open');
    }

    function closeGuide() {
        document.getElementById('guideModal').classList.remove('open');
        document.getElementById('guideView').innerHTML = '';
        currentGuideSource = '';
    }

    function openInTab() {
        if (currentGuideSource) {
            window.open(currentGuideSource, '_blank');
        }
    }

    function openVideo(video) {
        document.getElementById('videoModalTitle').textContent = video.title || 'Video';
        currentVideoUrl = video.source || '';
        const container = document.getElementById('videoView');
        container.innerHTML = '';

        if (!video.source) {
            container.innerHTML = '<div style="padding:24px;">Video source is not available.</div>';
        } else if (video.source.includes('youtube.com') || video.source.includes('youtu.be') || video.source.includes('vimeo.com')) {
            let embedUrl = video.source;
            if (video.source.includes('youtube.com/watch')) {
                const url = new URL(video.source);
                const videoId = url.searchParams.get('v');
                if (videoId) embedUrl = 'https://www.youtube.com/embed/' + videoId;
            } else if (video.source.includes('youtu.be/')) {
                const videoId = video.source.split('youtu.be/')[1].split('?')[0];
                if (videoId) embedUrl = 'https://www.youtube.com/embed/' + videoId;
            } else if (video.source.includes('vimeo.com/') && !video.source.includes('player.vimeo.com')) {
                const segment = video.source.split('vimeo.com/')[1].split('?')[0];
                if (segment) embedUrl = 'https://player.vimeo.com/video/' + segment;
            }
            const separator = embedUrl.includes('?') ? '&' : '?';
            embedUrl += separator + 'autoplay=1';
            const iframe = document.createElement('iframe');
            iframe.src = embedUrl;
            iframe.title = video.title || 'Video';
            iframe.width = '100%';
            iframe.height = '100%';
            iframe.frameBorder = '0';
            iframe.allow = 'autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
            iframe.allowFullscreen = true;
            container.appendChild(iframe);
        } else {
            const videoEl = document.createElement('video');
            videoEl.controls = true;
            videoEl.autoplay = true;
            videoEl.style.width = '100%';
            videoEl.style.height = '100%';
            const sourceEl = document.createElement('source');
            sourceEl.src = video.source;
            sourceEl.type = `video/${getExtension(video.source)}`;
            videoEl.appendChild(sourceEl);
            container.appendChild(videoEl);
            videoEl.play().catch(() => {
                // Some browsers prevent autoplay without a user gesture.
            });
        }

        document.getElementById('videoModal').classList.add('open');
    }

    function closeVideo() {
        document.getElementById('videoModal').classList.remove('open');
        document.getElementById('videoView').innerHTML = '';
        currentVideoUrl = '';
    }

    function openVideoInTab() {
        if (currentVideoUrl) window.open(currentVideoUrl, '_blank');
    }

    const parseResource = (resourceString) => {
        if (!resourceString) return null;
        try {
            return JSON.parse(resourceString);
        } catch (error) {
            console.warn('Failed to parse resource JSON:', error, resourceString);
            return null;
        }
    };

    document.body.addEventListener('click', function(e) {
        const guideButton = e.target.closest('.read-guide-btn');
        if (guideButton) {
            const resource = parseResource(guideButton.dataset.resource);
            if (resource) openGuide(resource);
            return;
        }

        const videoButton = e.target.closest('.watch-now-btn');
        if (videoButton) {
            const resource = parseResource(videoButton.dataset.resource);
            if (resource) openVideo(resource);
        }
    });

    document.getElementById('videoModal').addEventListener('click', function(e) {
        if (e.target === this) closeVideo();
    });

    document.getElementById('guideModal').addEventListener('click', function(e) {
        if (e.target === this) closeGuide();
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') { closeGuide(); closeVideo(); }
    });
</script>

<?php include 'footer.html'; ?>
</body>
</html>