<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

const VIDEO_MAX_BYTES = 100 * 1024 * 1024;
$img = BASE_URL . '/assets/images';
$isAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

/* ------------------------------------------------------------------
 * Share form (written story or uploaded video). Videos are uploaded
 * from the person's device and stored in uploads/testimonials/.
 * YouTube/Vimeo links are not accepted anywhere.
 * ----------------------------------------------------------------*/
function finish_share(bool $isAjax): never
{
  if ($isAjax) {
    header('Content-Type: application/json');
    // The query string forces a full page load so the flash message is shown.
    echo json_encode(['redirect' => BASE_URL . '/public/index.php?shared=1#share']);
    exit;
  }
  redirect('public/index.php#share');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // A request bigger than post_max_size arrives with an empty body.
  if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('That upload is larger than this server allows. Choose a video under 100 MB, or ask the administrator to raise post_max_size and upload_max_filesize.', 'error');
    finish_share($isAjax);
  }
  verify_csrf();

  $name = trim($_POST['display_name'] ?? '');
  $batch = trim($_POST['batch_label'] ?? '');
  $programName = trim($_POST['program'] ?? '');
  $position = trim($_POST['position_text'] ?? '');
  $message = trim($_POST['message'] ?? '');
  $kind = ($_POST['testimonial_type'] ?? 'text') === 'video' ? 'video' : 'text';
  $videoPath = null;
  $uploadError = '';

  if ($kind === 'video') {
    $file = $_FILES['video_file'] ?? null;
    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_NO_FILE) {
      $uploadError = 'Please select a video file to upload.';
    } elseif ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
      $uploadError = 'That video is larger than this server allows. Choose a file under 100 MB, or ask the administrator to raise upload_max_filesize and post_max_size.';
    } elseif ($code !== UPLOAD_ERR_OK) {
      $uploadError = 'The video upload did not finish. Please try again.';
    } elseif ($file['size'] > VIDEO_MAX_BYTES) {
      $uploadError = 'Video file must be 100 MB or smaller.';
    } else {
      $tmp = $file['tmp_name'];
      $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
      $allowed = ['video/mp4' => 'mp4', 'video/x-m4v' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
      if (!isset($allowed[$mime])) {
        $uploadError = 'Only MP4, WebM, or MOV videos are accepted.';
      } else {
        $dir = __DIR__ . '/../uploads/testimonials/';
        if (!is_dir($dir))
          @mkdir($dir, 0755, true);
        $filename = bin2hex(random_bytes(18)) . '.' . $allowed[$mime];
        if (move_uploaded_file($tmp, $dir . $filename))
          $videoPath = 'testimonials/' . $filename;
        else
          $uploadError = 'The video could not be saved. Check the uploads folder permissions.';
      }
    }
  }

  $valid = $name !== '' && ($kind === 'text' ? $message !== '' : $videoPath !== null);
  if (!$valid || $uploadError !== '') {
    if ($videoPath && is_file(__DIR__ . '/../uploads/' . $videoPath))
      @unlink(__DIR__ . '/../uploads/' . $videoPath);
    // Keep what the person typed so they do not have to start over.
    $_SESSION['share_old'] = ['display_name' => $name, 'program' => $programName, 'batch_label' => $batch, 'position_text' => $position, 'message' => $message, 'testimonial_type' => $kind];
    flash($uploadError ?: 'Please enter your name and your story.', 'error');
  } else {
    $stmt = $db->prepare("INSERT INTO testimonials(display_name,batch_label,program,position_text,message,testimonial_type,video_path,is_approved,is_relevant) VALUES(?,?,?,?,?,?,?,0,1)");
    $stmt->bind_param('sssssss', $name, $batch, $programName, $position, $message, $kind, $videoPath);
    $stmt->execute();
    flash('Thank you for sharing your story. An administrator will review it before it appears on the timeline.');
  }
  finish_share($isAjax);
}

$old = $_SESSION['share_old'] ?? [];
unset($_SESSION['share_old']);
$oldKind = ($old['testimonial_type'] ?? 'text') === 'video' ? 'video' : 'text';

/* ------------------------------------------------------------------
 * Community stories: only approved, relevant submissions are public.
 * ----------------------------------------------------------------*/
$type = $_GET['type'] ?? 'all';
$program = trim($_GET['program'] ?? '');
if (!in_array($type, ['all', 'text', 'video'], true))
  $type = 'all';
$where = ['is_approved=1', 'is_relevant=1'];
$params = [];
$bind = '';
if ($type !== 'all') {
  $where[] = 'testimonial_type=?';
  $bind .= 's';
  $params[] = $type;
}
if ($program !== '') {
  $where[] = 'program=?';
  $bind .= 's';
  $params[] = $program;
}
$stmt = $db->prepare('SELECT * FROM testimonials WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at ASC');
if ($params)
  $stmt->bind_param($bind, ...$params);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$programs = $db->query("SELECT DISTINCT program FROM alumni WHERE program IS NOT NULL AND program<>'' ORDER BY program")->fetch_all(MYSQLI_ASSOC);
$alumni = $db->query("SELECT alumni_id,first_name,last_name,program,department,batch_year,current_job,photo FROM alumni ORDER BY batch_year DESC,last_name LIMIT 12")->fetch_all(MYSQLI_ASSOC);
$filtering = $type !== 'all' || $program !== '';

/* ------------------------------------------------------------------
 * Featured testimonial cards -> timeline grouped by decade and year.
 * ----------------------------------------------------------------*/
$featured = require __DIR__ . '/../includes/featured-stories.php';
usort($featured, fn($a, $b) => [$a['batch'], $a['name']] <=> [$b['batch'], $b['name']]);
$decades = [];
foreach ($featured as $f)
  $decades[intdiv($f['batch'], 10) * 10][$f['batch']][] = $f;
ksort($decades);
$years = array_values(array_unique(array_column($featured, 'batch')));
$firstYear = $years ? min($years) : null;
$lastYear = $years ? max($years) : null;

$gallery = [
  ['home-coming', 'Grand Alumni Homecoming 2025', 792],
  ['alumni10', 'Batches to remember', 840],
  ['alumni4', 'Alumni Night 2025', 840],
  ['alumni1', 'Alumni motorcade', 840],
  ['alumni2', 'Recognizing alumni and faculty', 840],
  ['alumni9', 'Batches to remember', 840],
  ['alumni5', 'Alumni Night 2025', 840],
  ['alumni3', 'Alumni lunch', 840],
  ['alumni6', 'Alumni Night 2025', 840],
  ['alumni8', 'Guest of honor program', 840],
  ['alumni7', 'Alumni Night 2025', 840],
];
$docs = [
  ['history-1', 'Campus history, page 1'],
  ['history-2', 'Campus history, page 2'],
  ['history-3', 'Campus faculty and staff'],
];
$zoomIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21M10.5 7.5v6M7.5 10.5h6"/></svg>';
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>PSU Asingan Alumni Community</title>
  <meta name="description"
    content="Testimonials from Pangasinan State University Asingan Campus alumni, arranged by batch year. Add your story.">
  <link rel="icon" type="image/png" href="<?= $img ?>/favicon.png">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/public.css">
</head>

<body>

  <header class="site-header">
    <a class="seal" href="<?= BASE_URL ?>/public/index.php"
      aria-label="Pangasinan State University, Asingan Campus alumni home"><img src="<?= $img ?>/psu_logo.png"
        alt="Pangasinan State University seal" width="62" height="62"></a>
    <div class="site-title"><strong>Pangasinan State University</strong><span>Asingan Campus Alumni Community</span>
    </div>
    <nav class="site-nav" aria-label="Main">
      <a href="#timeline">Timeline</a>
      <?php if ($items || $filtering): ?><a class="nav-hide" href="#stories">New stories</a><?php endif; ?>
      <a href="#share">Share your story</a>
      <a class="nav-hide" href="#moments">Reunions</a>
      <a class="nav-login" href="<?= BASE_URL ?>/auth/alumni-login.php">Alumni login</a>
      <a class="nav-admin nav-hide" href="<?= BASE_URL ?>/auth/login.php">Admin</a>
    </nav>
  </header>

  <section class="hero" aria-labelledby="hero-title">
    <div class="hero-inner">
      <h1 id="hero-title">Every graduate has a story worth sharing.</h1>
      <p>Read what <?= count($featured) ?> PSU Asingan alumni say about their years on campus<?php if ($firstYear): ?>,
          from Batch <?= $firstYear ?> to Batch <?= $lastYear ?><?php endif; ?>. Then add yours to the timeline.</p>
      <div class="hero-actions">
        <a class="btn btn-gold" href="#share">Add your story</a>
        <a class="btn btn-ghost" href="<?= BASE_URL ?>/auth/register.php">Register as alumni</a>
      </div>
    </div>
    <?php if ($years): ?>
      <nav class="year-strip" aria-label="Jump to a batch year">
        <div class="year-strip-inner">
          <p>Jump to a batch year</p>
          <ol>
            <?php foreach ($years as $y): ?>
              <li><a href="#y<?= $y ?>"><?= $y ?></a></li><?php endforeach; ?>
            <li class="you"><a href="#share">Your year</a></li>
          </ol>
        </div>
      </nav>
    <?php endif; ?>
  </section>

  <main>

    <section class="section" id="timeline" aria-labelledby="timeline-title">
      <div class="wrap">
        <div class="section-head">
          <h2 id="timeline-title">Alumni timeline</h2>
          <p>Each card is a testimonial from a PSU Asingan graduate, placed by batch year. Select a card to read it in
            full.</p>
        </div>

        <ol class="tl">
          <?php foreach ($decades as $decade => $byYear):
            $count = 0;
            foreach ($byYear as $list)
              $count += count($list); ?>
            <li class="tl-decade">
              <div class="tl-when"><span class="decade-label"><?= $decade ?>s</span></div>
              <p class="decade-note"><?= $count ?>   <?= $count === 1 ? 'story' : 'stories' ?> from this decade. <a
                  href="#share">Graduated in the <?= $decade ?>s? Add yours.</a></p>
            </li>
            <?php foreach ($byYear as $year => $list): ?>
              <li class="tl-year" id="y<?= $year ?>">
                <div class="tl-when"><span class="yr"><?= $year ?></span><?php if (count($list) > 1): ?><span
                      class="yr-count"><?= count($list) ?> stories</span><?php endif; ?></div>
                <ul class="tl-cards">
                  <?php foreach ($list as $f):
                    $full = $img . '/timeline/' . $f['file'] . '.jpg';
                    $thumb = $img . '/timeline/' . $f['file'] . '-thumb.jpg';
                    $label = $f['name'] . ', ' . $f['program'] . ', Batch ' . $f['batch'];
                    $alt = 'Testimonial card from ' . $label; ?>
                    <li>
                      <button type="button" class="card-btn" data-lightbox data-group="timeline" data-full="<?= e($full) ?>"
                        data-caption="<?= e($label) ?>" data-alt="<?= e($alt) ?>">
                        <img src="<?= e($thumb) ?>" alt="<?= e($alt) ?>" width="560" height="560" loading="lazy">
                        <span class="zoom"><?= $zoomIcon ?><span class="sr-only">Read full testimonial</span></span>
                      </button>
                      <span class="cap"><b><?= e($f['name']) ?></b><span><?= e($f['program']) ?></span></span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </li>
            <?php endforeach; ?>
          <?php endforeach; ?>

          <li class="tl-end">
            <div class="tl-when"><span class="yr">Next</span></div>
            <div class="end-card">
              <h3>Your batch year is waiting on this line.</h3>
              <p>Tell current students and fellow graduates what PSU Asingan gave you. Write a few lines, or upload a
                short video from your phone.</p>
              <a class="btn btn-gold" href="#share">Add your story</a>
            </div>
          </li>
        </ol>
      </div>
    </section>

    <?php if ($items || $filtering): ?>
      <section class="section" id="stories" aria-labelledby="stories-title" style="padding-top:0">
        <div class="wrap">
          <div class="section-head">
            <h2 id="stories-title">New stories from the community</h2>
            <p>Written and video testimonials shared by alumni after the timeline opened, in the order they were approved.
            </p>
          </div>

          <form class="filters" method="get" action="<?= BASE_URL ?>/public/index.php#stories">
            <label>Story type
              <select name="type">
                <option value="all" <?= $type === 'all' ? ' selected' : '' ?>>All stories</option>
                <option value="text" <?= $type === 'text' ? ' selected' : '' ?>>Written stories</option>
                <option value="video" <?= $type === 'video' ? ' selected' : '' ?>>Video stories</option>
              </select>
            </label>
            <label>Program or course
              <select name="program">
                <option value="">All programs</option>
                <?php foreach ($programs as $p): ?>
                  <option value="<?= e($p['program']) ?>" <?= $program === $p['program'] ? ' selected' : '' ?>>
                    <?= e($p['program']) ?></option><?php endforeach; ?>
              </select>
            </label>
            <button class="btn" type="submit">Apply filters</button>
            <?php if ($filtering): ?><a class="clear" href="<?= BASE_URL ?>/public/index.php#stories">Clear
                filters</a><?php endif; ?>
          </form>

          <?php if ($items): ?>
            <ol class="tl">
              <?php foreach ($items as $t):
                $isVideo = ($t['testimonial_type'] ?? 'text') === 'video' && !empty($t['video_path']);
                $meta = array_filter([$t['program'] ?? '', $t['batch_label'] ?? '', $t['position_text'] ?? ''], fn($v) => $v !== '' && $v !== null); ?>
                <li class="tl-date">
                  <div class="tl-when"><span class="yr"><?= e(date('M j', strtotime($t['created_at']))) ?></span><span
                      class="yr-count"><?= e(date('Y', strtotime($t['created_at']))) ?></span></div>
                  <article class="story">
                    <span class="story-kind"><?= $isVideo ? 'Video testimonial' : 'Written testimonial' ?></span>
                    <h3><?= e($t['display_name']) ?></h3>
                    <?php if ($meta): ?>
                      <p class="story-meta"><?= e(implode(', ', $meta)) ?></p><?php endif; ?>
                    <?php if ($isVideo): ?>
                      <video class="story-video" controls playsinline preload="metadata">
                        <source src="<?= BASE_URL ?>/uploads/<?= e($t['video_path']) ?>">Your browser does not support video
                        playback.
                      </video>
                    <?php endif; ?>
                    <?php if (!empty($t['message'])): ?>
                      <blockquote><?= nl2br(e($t['message'])) ?></blockquote><?php endif; ?>
                  </article>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php else: ?>
            <div class="empty">
              <h3>No stories match those filters.</h3>
              <p>Try another story type or program, or clear the filters to see everything.</p>
              <a class="btn" href="<?= BASE_URL ?>/public/index.php#stories">Clear filters</a>
            </div>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>

    <section class="share" id="share" aria-labelledby="share-title">
      <div class="wrap" style="padding-top:clamp(56px,8vw,104px);padding-bottom:clamp(56px,8vw,104px)">
        <?php show_flash(); ?>
        <div class="share-copy">
          <h2 id="share-title">Add your story to the timeline.</h2>
          <p>Share a memory from campus, a lesson from your career, or a milestone you are proud of. Your story could be
            what a current student needs to read this week.</p>
          <ul class="share-points">
            <li>Write your story, or upload a video straight from your device.</li>
            <li>An administrator reviews every submission before it is published.</li>
            <li>Videos can be MP4, WebM, or MOV, up to 100 MB.</li>
          </ul>
        </div>

        <form class="share-form" id="shareForm" method="post" action="<?= BASE_URL ?>/public/index.php#share"
          enctype="multipart/form-data">
          <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
          <div class="grid2">
            <label>Full name
              <input type="text" name="display_name" required maxlength="180" autocomplete="name"
                value="<?= e($old['display_name'] ?? '') ?>">
            </label>
            <label>Program or course
              <input type="text" name="program" list="programList" placeholder="e.g. BSIT" maxlength="150"
                value="<?= e($old['program'] ?? '') ?>">
              <datalist id="programList"><?php foreach ($programs as $p): ?>
                  <option value="<?= e($p['program']) ?>"><?php endforeach; ?>
              </datalist>
            </label>
            <label>Batch or graduation year
              <input type="text" name="batch_label" placeholder="e.g. Batch 2024" maxlength="100"
                value="<?= e($old['batch_label'] ?? '') ?>">
            </label>
            <label>Current position (optional)
              <input type="text" name="position_text" maxlength="255" value="<?= e($old['position_text'] ?? '') ?>">
            </label>
          </div>

          <fieldset class="mode">
            <legend>How would you like to share?</legend>
            <label class="mode-opt"><input type="radio" name="testimonial_type" value="text" <?= $oldKind === 'text' ? ' checked' : '' ?>><span>Write my story</span></label>
            <label class="mode-opt"><input type="radio" name="testimonial_type" value="video" <?= $oldKind === 'video' ? ' checked' : '' ?>><span>Upload a video</span></label>
          </fieldset>

          <label id="messageField"><span id="messageLabel">Your story</span>
            <textarea name="message" rows="7"
              placeholder="Tell us about your journey, the lessons you learned, and what you are proud of."><?= e($old['message'] ?? '') ?></textarea>
          </label>

          <div id="videoField" hidden>
            <label class="drop" for="videoFile">
              <input type="file" id="videoFile" name="video_file"
                accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov">
              <span class="drop-title">Choose a video from your device</span>
              <span class="drop-hint">MP4, WebM, or MOV. Maximum 100 MB.</span>
            </label>
            <p class="file-info" id="videoInfo" role="status" hidden></p>
            <video id="videoPreview" controls playsinline hidden></video>
          </div>

          <div class="progress" id="uploadProgress" hidden role="status">
            <div class="bar"></div><span>Uploading 0%</span>
          </div>

          <button class="btn" type="submit">Send my story</button>
          <p class="fine">Please keep your upload open until it finishes. Large videos can take a few minutes on a slow
            connection.</p>
        </form>
        <noscript>
          <style>
            .share-form [hidden] {
              display: block !important
            }
          </style>
        </noscript>
      </div>
    </section>

    <?php if ($alumni): ?>
      <section class="section" id="graduates" aria-labelledby="grad-title">
        <div class="wrap">
          <div class="section-head">
            <h2 id="grad-title">Featured graduates</h2>
            <p>Recent profiles from the alumni directory.</p>
          </div>
          <div class="grad-grid">
            <?php foreach ($alumni as $a): ?>
              <article class="grad">
                <?php if ($a['photo']): ?><img src="<?= BASE_URL ?>/uploads/<?= e($a['photo']) ?>"
                    alt="<?= e($a['first_name'] . ' ' . $a['last_name']) ?>"><?php else: ?>
                  <div class="avatar" aria-hidden="true">
                    <?= e(strtoupper(substr($a['first_name'], 0, 1) . substr($a['last_name'], 0, 1))) ?></div><?php endif; ?>
                <div>
                  <small><?= e($a['program']) ?>, <?= e($a['batch_year']) ?></small>
                  <h3><?= e($a['first_name'] . ' ' . $a['last_name']) ?></h3>
                  <p><?= e($a['current_job'] ?: 'PSU Asingan graduate') ?></p>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <section class="section" id="moments" aria-labelledby="moments-title">
      <div class="wrap">
        <div class="section-head">
          <h2 id="moments-title">Homecoming and batch reunions</h2>
          <p>Moments from alumni gatherings at PSU Asingan. Select a photo to view it larger.</p>
        </div>
        <ul class="gallery">
          <?php foreach ($gallery as [$file, $caption, $h]): ?>
            <li><button type="button" data-lightbox data-group="moments" data-full="<?= e($img . '/gallery/' . $file . '.jpg') ?>"
                data-caption="<?= e($caption) ?>"><img src="<?= e($img . '/gallery/' . $file . '-thumb.jpg') ?>"
                  alt="<?= e($caption) ?> photo collage" width="560" height="<?= $h ?>" loading="lazy"></button></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="section campus" id="campus" aria-labelledby="campus-title">
      <div class="wrap">
        <div class="campus-photo"><img src="<?= $img ?>/campus/building.jpg"
            alt="The Pangasinan State University Asingan Campus building" loading="lazy"></div>
        <div>
          <h2 id="campus-title">Where every story started.</h2>
          <p>Read how the Asingan Campus grew, and see the faculty and staff who teach there today.</p>
          <ul class="docs">
            <?php foreach ($docs as [$file, $caption]): ?>
              <li><button type="button" data-lightbox data-group="campus" data-full="<?= e($img . '/campus/' . $file . '.jpg') ?>"
                  data-caption="<?= e($caption) ?>"><img src="<?= e($img . '/campus/' . $file . '-thumb.jpg') ?>"
                    alt="<?= e($caption) ?>" width="560" height="792" loading="lazy"></button><span><?= e($caption) ?></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </section>

  </main>

  <footer class="site-footer">
    <div class="wrap">
      <img src="<?= $img ?>/psu_logo.png" alt="Pangasinan State University seal" width="56" height="56">
      <p>Pangasinan State University, Asingan Campus<br>Alumni Community and Alumni Tracking System</p>
    </div>
  </footer>

  <dialog id="lightbox" aria-label="Enlarged image">
    <figure class="lb" style="margin:0">
      <img alt="">
      <figcaption></figcaption>
    </figure>
    <button type="button" class="lb-btn lb-close" aria-label="Close">&times;</button>
    <button type="button" class="lb-btn lb-prev" aria-label="Previous image">&#8249;</button>
    <button type="button" class="lb-btn lb-next" aria-label="Next image">&#8250;</button>
  </dialog>

  <script src="<?= BASE_URL ?>/assets/js/public.js"></script>
</body>

</html>