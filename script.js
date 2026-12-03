// Мобільне меню
const burger = document.getElementById('burger');
const nav = document.getElementById('nav');

const header = document.querySelector('.header');
let menuOpen = false;

function updateHeader() {
  header.classList.toggle('solid', window.scrollY > 40 || menuOpen);
}
window.addEventListener('scroll', updateHeader, { passive: true });
updateHeader();

burger.addEventListener('click', () => {
  menuOpen = nav.classList.toggle('open');
  burger.setAttribute('aria-expanded', menuOpen);
  updateHeader();
});

nav.querySelectorAll('a').forEach(link =>
  link.addEventListener('click', () => {
    nav.classList.remove('open');
    menuOpen = false;
    burger.setAttribute('aria-expanded', 'false');
    updateHeader();
  })
);

// Форма: перевірка полів і відкриття листа в поштовій програмі
const form = document.getElementById('form');
const status = document.getElementById('status');
const EMAIL = 'ecotus2019@gmail.com';

form.addEventListener('submit', (e) => {
  e.preventDefault();

  const name = form.name.value.trim();
  const phone = form.phone.value.trim();
  const message = form.message.value.trim();

  const nameOk = name.length >= 2;
  const phoneOk = /^[+\d][\d\s()-]{8,}$/.test(phone);

  form.name.classList.toggle('invalid', !nameOk);
  form.phone.classList.toggle('invalid', !phoneOk);

  if (!nameOk || !phoneOk) {
    status.textContent = 'Вкажіть ім’я та телефон у форматі +380...';
    return;
  }

  const subject = encodeURIComponent('Запит із сайту ЕКО ТИС');
  const body = encodeURIComponent(`Ім’я: ${name}\nТелефон: ${phone}\n\n${message}`);
  window.location.href = `mailto:${EMAIL}?subject=${subject}&body=${body}`;

  status.textContent = 'Відкриваємо поштову програму. Якщо вона не відкрилась, зателефонуйте нам.';
  form.reset();
});