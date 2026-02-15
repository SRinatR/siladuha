<?php
// public_html/register.php
// Полностью автономная «заглушка» со ссылкой на Tailwind CDN

// Если нужно вернуть статус «регистрация недоступна», можно раскомментировать:
// http_response_code(503);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Регистрация закрыта — Сила Духа</title>
  <!-- Tailwind CSS из CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    // Конфигурация Tailwind: добавляем анимацию плавного появления
    tailwind.config = {
      theme: {
        extend: {
          keyframes: {
            fadeIn: {
              '0%':   { opacity: '0', transform: 'translateY(10px)' },
              '100%': { opacity: '1', transform: 'translateY(0)' },
            },
          },
          animation: {
            fadeIn: 'fadeIn 0.5s ease-out forwards',
          },
        },
      }
    }
  </script>
  <!-- Иконка страницы -->
  <link rel="icon" href="/favicon.ico" type="image/x-icon">
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-50 text-gray-800 antialiased">

  <main class="flex items-center justify-center min-h-screen px-4">
    <div class="bg-white rounded-3xl shadow-2xl p-8 sm:p-12 max-w-md w-full text-center animate-fadeIn">
      <!-- Заголовок -->
      <h1 class="text-3xl sm:text-4xl font-extrabold text-gray-800 mb-4">
        Регистрация закрыта
      </h1>
      <!-- Подзаголовки -->
      <p class="text-lg text-gray-600 mb-4">
        Спасибо за ваш интерес к нашему мероприятию!
      </p>
      <p class="text-md text-gray-600 mb-6">
        Мы ждём вас на следующем событии от команды  
        <span class="font-semibold text-indigo-600">«Сила Духа»</span>.
      </p>
      <p class="text-sm text-gray-500 mb-8">
        А пока — вспомните, как это было:
      </p>
      <!-- Кнопка -->
      <a href="/photo-contest/" target="_blank"
         class="inline-flex items-center justify-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl transition-transform transform hover:scale-105">
        <svg xmlns="http://www.w3.org/2000/svg"
             class="h-5 w-5 mr-2" fill="none"
             viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M4 6h8m0 0v12m0-12L4 8" />
        </svg>
        Перейти в фотобанк
      </a>
    </div>
  </main>

</body>
</html>
