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

// Форма: перевірка полів, відправка на сервер (запис у SQL-базу) і вікно успіху
const form = document.getElementById('form');
const status = document.getElementById('status');
const submitBtn = form.querySelector('button[type="submit"]');

// Адреса скрипта, який записує заявку в базу
const API_URL = 'submit.php';

// Вікно успіху
const modal = document.getElementById('modal');
const modalName = document.getElementById('modal-name');
const modalId = document.getElementById('modal-id');
const modalClose = document.getElementById('modal-close');

function openModal(name, id) {
  modalName.textContent = name;
  modalId.textContent = id ? `№${id}` : '';
  modal.hidden = false;
  document.body.style.overflow = 'hidden';
  modalClose.focus();
}

function closeModal() {
  modal.hidden = true;
  document.body.style.overflow = '';
}

modalClose.addEventListener('click', closeModal);
modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.hidden) closeModal(); });

form.addEventListener('submit', async (e) => {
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

  submitBtn.disabled = true;
  status.textContent = 'Надсилаємо...';

  try {
    const res = await fetch(API_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ name, phone, message })
    });
    const data = await res.json();

    if (res.ok && data.ok) {
      status.textContent = '';
      form.reset();
      openModal(name, data.id);
    } else {
      status.textContent = data.error || 'Не вдалося надіслати. Зателефонуйте нам.';
    }
  } catch (err) {
    status.textContent = 'Не вдалося зв’язатися із сервером. Відкрийте сайт через OpenServer (запущений Apache і MySQL) або зателефонуйте: +380 99 155 57 72.';
  } finally {
    submitBtn.disabled = false;
  }
});