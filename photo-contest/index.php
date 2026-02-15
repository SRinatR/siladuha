<?php
// public_html/photo-contest/index.php
// Фотобанк «Сила Духа» с разделением на категории и отображением подписей участников

// Категории и директории
$categories = [
    'Фото от участников'    => [
        'dir'  => __DIR__ . '/assets/media/participants',
        'meta' => __DIR__ . '/assets/media/participants/metadata.json'
    ],
    'Фото от проф. студии'  => [
        'dir'  => __DIR__ . '/assets/media/studio',
        'meta' => false
    ],
];
$baseUrl = '/photo-contest/assets/media';
$allMedia = [];


// собираем метаданные (caption) из JSON
$metaFile = $categories['Фото от участников']['meta'];
$metaList = [];
if (file_exists($metaFile)) {
    foreach (json_decode(file_get_contents($metaFile), true) as $entry) {
        // ключ — имя файла, значение — подпись
        $metaList[ basename(parse_url($entry['url'], PHP_URL_PATH)) ] = $entry['caption'];
    }
}

// 1️⃣ Сначала сканируем папку studio
$studioDir = $categories['Фото от проф. студии']['dir'];
$studioFiles = glob($studioDir . '/*.{jpg,jpeg,png,gif,mp4,webm,ogg}', GLOB_BRACE);

$items = [];
foreach ($studioFiles as $path) {
    $file = basename($path);
    $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $type = in_array($ext, ['mp4','webm','ogg']) ? 'video' : 'image';

    $thumbnailPath = __DIR__ . '/assets/media/studio/thumbnails/' . $file;
    $hasThumbnail = file_exists($thumbnailPath);

    $items[] = [
        'url' => ($type === 'image' && $hasThumbnail)
            ? "$baseUrl/studio/thumbnails/" . rawurlencode($file)
            : "$baseUrl/studio/" . rawurlencode($file),
        'full' => "$baseUrl/studio/" . rawurlencode($file),
        'type' => $type,
        'name' => pathinfo($file, PATHINFO_FILENAME),
        'caption' => ''
    ];
}

$allMedia['Фото от проф. студии'] = $items;

// 2️⃣ Потом сканируем папку participants
$metaList = [];
$metaFile = $categories['Фото от участников']['meta'];
if (file_exists($metaFile)) {
    foreach (json_decode(file_get_contents($metaFile), true) as $entry) {
        $metaList[ basename(parse_url($entry['url'], PHP_URL_PATH)) ] = $entry['caption'];
    }
}

$participantsDir = $categories['Фото от участников']['dir'];
$participantsFiles = glob($participantsDir . '/*.{jpg,jpeg,png,gif,mp4,webm,ogg}', GLOB_BRACE);

$items = [];
foreach ($participantsFiles as $path) {
    $file = basename($path);
    $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $items[] = [
        'url'     => "$baseUrl/participants/" . rawurlencode($file),
        'type'    => in_array($ext, ['mp4','webm','ogg']) ? 'video' : 'image',
        'name'    => pathinfo($file, PATHINFO_FILENAME),
        'caption' => $metaList[$file] ?? ''
    ];
}
$allMedia['Фото от участников'] = $items;



?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Фотобанк — Сила Духа</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    /* Masonry grid */
    .masonry { column-gap: 1rem; }
    @media (min-width: 640px) { .masonry { column-count: 2; } }
    @media (min-width: 1024px) { .masonry { column-count: 4; } }
    .masonry-item { break-inside: avoid; margin-bottom: 1rem; cursor: pointer; }
    .masonry-item img, .masonry-item video {
      width: 100%; height: auto;
      display: block; border-radius: 0.5rem;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    /* Lightbox backdrop */
    #lightbox {
      position: fixed; inset: 0;
      background: rgba(0,0,0,0.8);
      display: none; align-items: center; justify-content: center;
      z-index: 50;
    }
    #lightbox.show { display: flex; }
    #lightbox img, #lightbox video {
      max-width: 90vw; max-height: 90vh;
      object-fit: contain; border-radius: 0.5rem;
    }
    /* SVG arrows styling */
    .lightbox-arrow {
      position: absolute; top: 50%; transform: translateY(-50%);
      width: 3rem; height: 3rem; background: rgba(0,0,0,0.6);
      border-radius: 9999px; display: flex; align-items: center;
      justify-content: center; cursor: pointer; transition: background 0.3s;
      z-index: 60;
    }
    .lightbox-arrow:hover { background: rgba(0,0,0,0.8); }
    #prevBtn { left: 1rem; }
    #nextBtn { right: 1rem; }
    /* Close button */
    #closeBtn {
      position: absolute; top: 1rem; right: 1rem;
      background: none; border: none; color: #fff;
      font-size: 2rem; cursor: pointer; z-index: 60;
    }
    /* Caption text */
    .caption { margin-top: 0.5rem; font-size: 0.875rem; color: #4a5568; }
  </style>
  <style>
  .card-appear {
    opacity: 0;
    transform: translateY(20px) scale(0.95);
    transition: opacity 0.6s ease, transform 0.6s ease;
  }

  .card-appear.show {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
</style>

  <style>
  .skeleton {
    position: absolute;
    inset: 0;
    border-radius: 0.5rem;
    background: linear-gradient(90deg, #e0e0e0 25%, #f5f5f5 50%, #e0e0e0 75%);
    background-size: 200% 100%;
    animation: skeleton-shimmer 1.5s infinite;
    transition: opacity 0.4s ease;
    z-index: 10;
  }

  @keyframes skeleton-shimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
  }

  .skeleton-hidden {
    opacity: 0;
    pointer-events: none;
  }
  .fade-in {
    opacity: 0;
    transform: scale(0.98);
    transition: opacity 0.5s ease, transform 0.5s ease;
  }

  .fade-in.show {
    opacity: 1;
    transform: scale(1);
  }
</style>

</head>
<body class="bg-gray-100 text-gray-800 antialiased">

  <header class="bg-white shadow">
    <div class="max-w-6xl mx-auto p-6 flex justify-between items-center">
      <h1 class="text-2xl font-bold">Фотобанк «Сила Духа»</h1>
      <a href="/" class="text-indigo-600 hover:underline">← Назад на главную</a>
    </div>
  </header>

  <main class="max-w-6xl mx-auto p-4 space-y-12">
    <?php foreach ($allMedia as $section => $items): ?>
      <section>
        <h2 class="text-xl font-semibold mb-4"><?= htmlspecialchars($section) ?></h2>
        <?php if (empty($items)): ?>
          <p class="text-gray-500">Пока нет файлов.</p>
        <?php else: ?>
          <div class="masonry">
            <?php foreach ($items as $i => $item): ?>
              <div class="masonry-item card-appear" data-section="<?= htmlspecialchars($section) ?>" data-index="<?= $i ?>">

                <?php if ($item['type'] === 'image'): ?>
  <div class="relative">
  <div class="skeleton"></div>
  <img
    src="<?= htmlspecialchars($item['url']) ?>"
    loading="lazy"
    alt=""
    class="rounded-lg fade-in"
    onload="this.previousElementSibling.classList.add('skeleton-hidden'); this.classList.add('show')"
  >
</div>



<?php else: ?>
  <div class="relative">
    <div class="relative">
  <div class="skeleton"></div>
  <video
    src="<?= htmlspecialchars($item['url']) ?>"
    loading="lazy"
    muted
    playsinline
    preload="metadata"
    class="rounded-lg fade-in"
    onloadeddata="this.previousElementSibling.classList.add('skeleton-hidden'); this.classList.add('show')"
  ></video>
  <div class="absolute inset-0 flex items-center justify-center">
    <div class="bg-black bg-opacity-50 rounded-full p-3">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-white" viewBox="0 0 24 24" fill="currentColor">
        <path d="M8 5v14l11-7z" />
      </svg>
    </div>
  </div>
</div>


    <div class="absolute inset-0 flex items-center justify-center">
      <div class="bg-black bg-opacity-50 rounded-full p-3">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-white" viewBox="0 0 24 24" fill="currentColor">
          <path d="M8 5v14l11-7z" />
        </svg>
      </div>
    </div>
  </div>
<?php endif; ?>

                <?php if (!empty($item['caption'])): ?>
                  <div class="caption"><?= htmlspecialchars($item['caption']) ?></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </main>

  <!-- Lightbox -->
  <div id="lightbox">
    <button id="prevBtn" class="lightbox-arrow">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
      </svg>
    </button>
    <button id="nextBtn" class="lightbox-arrow">
      <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
      </svg>
    </button>
    <button id="closeBtn">&times;</button>
    <img id="lightbox-img" class="hidden" src="" alt="">
    <video id="lightbox-video" class="hidden" controls autoplay></video>
  </div>

  <script>
    const sections = <?= json_encode($allMedia, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?>;
    let currentSection = Object.keys(sections)[0];
    let currentIndex = 0;
    const lightbox = document.getElementById('lightbox');
    const imgEl = document.getElementById('lightbox-img');
    const videoEl = document.getElementById('lightbox-video');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const closeBtn = document.getElementById('closeBtn');

    function showLightbox(section, index) {
      currentSection = section;
      currentIndex = index;
      const item = sections[section][index];
      imgEl.classList.add('hidden');
      videoEl.classList.add('hidden');
      imgEl.src = '';
      videoEl.src = '';
      if (item.type === 'image') {
        imgEl.src = item.full || item.url;
        imgEl.classList.remove('hidden');
      } else {
        videoEl.src = item.url;
        videoEl.classList.remove('hidden');
      }
      lightbox.classList.add('show');
    }
    function closeLightbox() { lightbox.classList.remove('show'); videoEl.pause(); }
    function showPrev() { const len = sections[currentSection].length; showLightbox(currentSection, (currentIndex - 1 + len) % len); }
    function showNext() { const len = sections[currentSection].length; showLightbox(currentSection, (currentIndex + 1) % len); }

    document.querySelectorAll('.masonry-item').forEach(el => el.addEventListener('click', () => {
      showLightbox(el.dataset.section, parseInt(el.dataset.index));
    }));
    prevBtn.addEventListener('click', showPrev);
    nextBtn.addEventListener('click', showNext);
    closeBtn.addEventListener('click', closeLightbox);
    document.addEventListener('keydown', e => {
      if (!lightbox.classList.contains('show')) return;
      if (e.key === 'ArrowLeft') showPrev();
      if (e.key === 'ArrowRight') showNext();
      if (e.key === 'Escape') closeLightbox();
    });
  </script>
  <script>
window.addEventListener('load', () => {
  setTimeout(() => { // ждем чуть-чуть после полной загрузки страницы
    const cards = Array.from(document.querySelectorAll('.card-appear'));

    // Сортируем карточки по строкам слева направо
    cards.sort((a, b) => {
      const aRect = a.getBoundingClientRect();
      const bRect = b.getBoundingClientRect();
      return (aRect.top - bRect.top) || (aRect.left - bRect.left);
    });

    cards.forEach((card, index) => {
      setTimeout(() => {
        card.classList.add('show');
      }, index * 200); // задержка между карточками
    });
  }, 50); // пауза для полной перестройки masonry
});
</script>




</body>
</html>
