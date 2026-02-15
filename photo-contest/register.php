<?php include 'includes/header.php'; ?>

<section class="bg-gray-100 py-12">
  <div class="container mx-auto px-4 max-w-md">
    <h2 class="text-2xl font-bold mb-6 text-center">Регистрация на конкурс</h2>
    <form action="register_handler.php" method="POST" class="bg-white p-6 rounded shadow">
      <div class="mb-4">
        <label for="name" class="block text-gray-700">Имя</label>
        <input type="text" id="name" name="name" required class="w-full px-3 py-2 border rounded">
      </div>
      <div class="mb-4">
        <label for="telegram" class="block text-gray-700">Telegram-ник</label>
        <input type="text" id="telegram" name="telegram" required class="w-full px-3 py-2 border rounded">
      </div>
      <div class="mb-4">
        <label class="inline-flex items-center">
          <input type="checkbox" name="agree" required class="form-checkbox">
          <span class="ml-2">Я согласен с <a href="rules.php" class="text-blue-500 underline">условиями конкурса</a></span>
        </label>
      </div>
      <button type="submit" class="w-full bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition">Зарегистрироваться</button>
    </form>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
