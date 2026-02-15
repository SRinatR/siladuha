<?php
$db = require __DIR__ . '/config/db.php';
$pdo = new PDO(
    "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}",
    $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

// Выборка: если есть fio — берём его, иначе ник из приглашения
$sql = "
  SELECT
    t.id                   AS team_id,
    t.name                 AS team_name,
    pi.fio                 AS invite_name,
    pi.telegram_nick       AS invite_tg,
    u.fio                  AS user_name,
    u.telegram_username    AS user_tg,
    t.captain_fio          AS captain_fio,
    t.captain_telegram     AS captain_tg
  FROM teams t
  LEFT JOIN participants_invites pi
    ON pi.team_id = t.id
  LEFT JOIN users u
    ON u.invite_id = pi.id
  ORDER BY t.name, COALESCE(u.fio, pi.fio)
";




$stmt = $pdo->query($sql);
$teams = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $id = $row['team_id'];
    if (!isset($teams[$id])) {
        $teams[$id] = [
            'team_name'    => $row['team_name'],
            'participants' => []
        ];
    }
            // строим displayName = первые два слова (имя + фамилия) из user_name или invite_name
            // … внутри while, после if (!isset($teams[$id])) …

    // 1) Сначала строим rawName и displayName (Имя + Фамилия)
    $rawName     = $row['user_name']   ?: $row['invite_name'];
    $parts       = preg_split('/\s+/u', $rawName);
    $displayName = $parts[0] . (isset($parts[1]) ? ' ' . $parts[1] : '');

    // 2) Потом raw-ник
    $rawTg = $row['user_tg'] ?: $row['invite_tg'];

    // 3) Проверка: это капитан?
    $isCaptain = mb_strtolower($rawName) === mb_strtolower($row['captain_fio'])
              || mb_strtolower($rawTg)   === mb_strtolower($row['captain_tg']);

    // для команд 141 и 142 не рисовать капитана
if (in_array($id, [141, 142], true)) {
  $isCaptain = false;
}
      
    // 4) Наконец пушим участника вместе с флагом капитана
    $teams[$id]['participants'][] = [
        'name'           => $displayName,
        'is_registered'  => (bool)$row['user_name'],
        'is_captain'     => $isCaptain,
    ];

    
    

}
$teams = array_values($teams);
// Поднимаем капитана в начало списка участников
foreach ($teams as &$team) {
  usort($team['participants'], function($a, $b) {
      // сначала true, потом false
      return $b['is_captain'] <=> $a['is_captain'];
  });
}
unset($team);

?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <!-- Подключаем Tailwind CSS (быстрое прототипирование) -->
<script src="https://cdn.tailwindcss.com"></script>

    <link
      href="https://cdn.jsdelivr.net/npm/remixicon@4.3.0/fonts/remixicon.css"
      rel="stylesheet"
    />
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"
    />
    <link rel="stylesheet" href="styles.css" />
    <link rel="apple-touch-icon" sizes="180x180" href="/assets//apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets//favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets//favicon-16x16.png">
    <link rel="manifest" href="/assets//site.webmanifest">
    
    <title>Сила Духа</title>
  </head>
  <body>
    <nav>
      <div class="nav__header">
        <div class="nav__logo">
          <a class="logo" href="#">
            <img src="/assets/1.png" alt="logo">
          </a>
        </div>
        <div class="nav__menu__btn" id="menu-btn">
          <i class="ri-menu-line"></i>
        </div>
      </div>
      <ul class="nav__links" id="nav-links">
        <li><a href="#">О Нас</a></li>
        <li><a href="./photo-contest/">Фотобанк</a></li>
        <li><a href="#">Правила</a></li>
        <li><a href="konkurs/index.htm">КОНКУРС </a></li>
        <li><a href="#">Контакты</a></li>
        <li class="mob"><a href="registration/team.php">Зарегистрироваться</a></li>
        <li class="mob"><a href="login.php">Войти</a></li>
      </ul>
      <div class="nav__btns">
        <a href="registration/team.php" class="btn">Зарегистрироваться</a>
        <a href="login.php" class="btn">Войти</a>
      </div>
    </nav>

    <header id="home">
      <div class="header__container">
        <div class="header__content">
          <p>Квест «Сила Духа»
            Испытай себя и докажи силу своего духа в командном приключении по истории Второй мировой войны!</p>
          <h1>Сила Духа</h1>
          <div class="header__btns">
            <a href="registration/team.php">Хочу Участвовать!
              <span><i class="ri-user-add-line"></i></span>
            </a>
          </div>
        </div>
        <div class="header__image">
          <img src="/assets/viccc.png" alt="header" />
        </div>
      </div>
    </header>
 <section class="section__container showcase__container" id="package">
      <div class="showcase__image">
        <img src="/assets/3.jpg" alt="showcase" />
      </div>
      <div class="showcase__content">
        <h4>Миссия </h4>
        <p>
          Наша главная цель — сохранить и передать молодому поколению живую память о событиях Второй мировой войны. Мы убеждены, что история становится по-настоящему понятной и близкой тогда, когда её можно прочувствовать и прожить. Через серию интерактивных заданий и погружение в реальные исторические локации участники квеста не просто узнают факты, но и переживают ту атмосферу подвига, которая соединяет поколения.

Каждое испытание построено на документальных свидетельствах и воспоминаниях участников войны: письмах фронтовиков, воспоминаниях партизан и работниках тыла. Выполняя задания, вы буквально кладёте фрагменты истории в свою “копилку памяти”, становясь носителем и хранителем подлинного опыта. Важно не только успешно пройти этап, но и задуматься над тем, как поступали люди в экстремальных условиях, какие моральные и человеческие ценности они отстаивали.



        </p>
        <p>
          В финале проекта каждый участник унесёт с собой не только памятный сувенир, но и глубокое личное понимание: почему важно помнить прошлое, чтобы строить будущее. «Сила Духа» — это возможность сделать историю частью своей жизни и стать её активным рассказчиком для тех, кто идёт за нами.
        </p>
        <div class="showcase__btn">
          <button class="btn">
           
           <a class="btn"  href="registration/team.php"> Участвую в квесте<i class="ri-arrow-right-line"></i></a>
          </button>
        </div>
      </div>
    </section>

    <section class="section__container banner__container">
      <div class="banner__card">
        <h4>9</h4>
        <p>локаций</p>
      </div>
      <div class="banner__card">
        <h4>120</h4>
        <p>участников</p>
      </div>
      <div class="banner__card">
        <h4>5</h4>
        <p>блоков</p>
      </div>
    </section>

<section id="sponsors" class="sponsors-section">
      <div class="sponsors-container">
        <h2 class="sponsors-title">Наши партнёры и спонсоры</h2>
    
        <!-- Первый ряд -->
        <div class="sponsors-logos-row top-row">
          <a href="https://evrazia.su/en" target="_blank" rel="noopener">
            <img src="assets/par1.png" alt="evrazia" />
          </a>
          <a href="https://волонтёрыпобеды.рф/" target="_blank" rel="noopener">
            <img src="assets/par2_1.jpg" alt="волонтёры победы" />
          </a>
          <a href="https://may9.ru/" target="_blank" rel="noopener">
            <img src="assets/par3.svg" alt="may9.ru" />
          </a>
        </div>
    
        <!-- Второй ряд, центрирован отдельно -->
        <div class="sponsors-logos-row bottom-row">
          <a href="https://t.me/rossotrudnichestvo" target="_blank" rel="noopener">
            <img src="assets/par4.png" alt="россотрудничество" />
          </a>
          <a href="https://t.me/uzbekistan_rs_gov" target="_blank" rel="noopener">
            <img src="assets/par5.jpg" alt="узбекистан представительство" />
          </a>
        </div>
      </div>
    </section>


    
    <section class="official-channel section__container discover__container">
      <h2>Официальный канал проекта</h2>
      <div class="channel-card">
        <a
          href="https://t.me/siladuhaUz"
          class="channel-link"
          target="_blank"
          rel="noopener noreferrer"
        >
          <i class="ri-telegram-fill channel-icon"></i>
          <span class="channel-name">SiladuhaUz</span>
        </a>
      </div>
    </section>
    
   
    
    <!-- Раздел команд и участников -->
    <main class="max-w-7xl mx-auto p-4">
      <h2 class="text-2xl font-bold mb-6">Команды и участники</h2>
      <section id="teams-list" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4">
      <?php foreach ($teams as $team):
      // не выводим админскую команду
      if (mb_strtolower($team['team_name']) === 'админская команда') continue;
    ?>

          <div class="bg-white border border-gray-200 rounded-lg p-4 flex flex-col">
            <h3 class="text-sm font-semibold mb-3 truncate"><?= htmlspecialchars($team['team_name']) ?></h3>
            <div class="space-y-2 flex-1">
            <?php foreach ($team['participants'] as $p):
    // фон по статусу
    $bgClass = $p['is_registered']
        ? 'bg-green-50 border-green-200'
        : 'bg-yellow-50 border-yellow-200';
    // имя + фамилия или ник
    $name = htmlspecialchars($p['name']);
    // текст статуса
    $status = $p['is_registered']
        ? 'Зарегистрирован'
        : 'Ожидает регистрации';
    // цвет текста статуса
    $statusColor = $p['is_registered']
        ? 'text-green-700'
        : 'text-yellow-700';
?>
    <?php 
     $ring = $p['is_captain'] ? ' ring-2 ring-blue-300' : '';
  ?>
  <div class="p-2 border rounded-lg<?= $ring ?> <?= $bgClass ?>">
    <div class="text-sm font-medium text-gray-900">
      <?= htmlspecialchars($p['name']) ?>
      <?php if ($p['is_captain']): ?>
        <i class="ri-star-fill text-blue-500 ml-1 align-text-top"></i>
      <?php endif; ?>
    </div>
    <div class="text-xs mt-1 <?= $statusColor ?>"><?= $status ?></div>
  </div>

<?php endforeach; ?>

            </div>
          </div>
        <?php endforeach; ?>
      </section>
    </main>
<section id="location" class="section__container py-16">
  <h2 class="text-3xl font-bold mb-8 text-center">Место проведения</h2>

  <div class="w-full h-96 rounded-2xl overflow-hidden shadow-lg mb-8">
    <iframe
      src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1349.0184976673836!2d69.22346696932034!3d41.352996837831654!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x38ae8d001e2ecc29%3A0xc8fc91019de58ad6!2sVictory%20Park%20Amphitheater!5e1!3m2!1sen!2s!4v1745648685731!5m2!1sen!2s"
      class="w-full h-full"
      style="border:0;"
      allowfullscreen=""
      loading="lazy"
      referrerpolicy="no-referrer-when-downgrade">
    </iframe>
  </div>

  <div class="text-center">
    <a href="https://maps.google.com/?q=Victory+Park"
       target="_blank"
       class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-8 rounded-full transition-all duration-300">
      Открыть в Google Картах
    </a>
  </div>
</section>

    
    <footer id="contact">
      <div class="section__container footer__container">
        <div class="footer__col">
          <div class="footer__logo">
            <a href="#" class="logo">Сила Духа</a>
          </div>
          <p>
            Кроме образовательной миссии квест выполняет и социальную: мы объединяем людей разного возраста и разных городов в одну команду, где важно доверие, взаимовыручка и ответственность. Командная работа и разделение ролей помогают развить лидерские навыки и чувство гражданской солидарности, которые так необходимы современному обществу.
          </p>
          <!-- <ul class="footer__socials">
            <li>
              <a href="#"><i class="ri-facebook-fill"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-instagram-line"></i></a>
            </li>
            <li>
              <a href="#"><i class="ri-youtube-line"></i></a>
            </li>
          </ul> -->
        </div>
        <div class="footer__col">
          <h4>Навигация</h4>
          <ul class="footer__links">
            <li><a href="#">о нас</a></li>
            <li><a href="#">правила</a></li>
            <li><a href="#">партнеры</a></li>
            <li><a href="#">фотобанк</a></li>
            <li><a href="admin/volunteer/register.php"
     class="text-gray-600 hover:text-blue-600">Регистрация волонтёра</a></li>
     <li><a href="admin/volunteer/login_volunteer.php"
     class="text-gray-600 hover:text-blue-600">Вход волонтёра</a></li>
          </ul>
          
        </div>
        <div class="footer__col">
          <h4>Связаться с нами</h4>
          <ul class="footer__links">
            <li>
              <a href="#">
                <span><i class="ri-phone-fill"></i></span> +998 94 658 45 61
              </a>
            </li>
            <li>
              <a href="#">
                <span><i class="ri-record-mail-line"></i></span> uzb@vsezapobedu.com
              </a>
            </li>
            <li>
              <a href="#">
                <span><i class="ri-map-pin-2-fill"></i></span> Ташкент, Узбекистан
              </a>
            </li>
          </ul>
        </div>
        <div class="footer__col">
          <h4>подписаться</h4>
          <form action="/">
            <input type="text" placeholder="Enter your email" />
            <button class="btn">подписаться</button>
          </form>
        </div>
      </div>
      <div class="footer__bar">
        Copyright © 2025 Сила Духа. Все права защищены.
      </div>
    </footer>

    <script src="https://unpkg.com/scrollreveal"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="main.js"></script>
  </body>
</html>
