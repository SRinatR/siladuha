document.addEventListener("DOMContentLoaded", function () {
  const burger = document.getElementById("burger");
  const menu = document.getElementById("menu");

  // Открытие/закрытие бургер-меню
  burger.addEventListener("click", () => {
    menu.classList.toggle("open");
  });

  // Плавная прокрутка к разделам
  document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener("click", function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute("href"));
      if (target) {
        target.scrollIntoView({ behavior: "smooth" });
        // Закрыть меню на мобильных
        if (window.innerWidth <= 768) {
          menu.classList.remove("open");
        }
      }
    });
  });
});
