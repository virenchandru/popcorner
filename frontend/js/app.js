document.querySelector('.search-toggle')?.addEventListener('click', () => {
  document.querySelector('.header-search')?.classList.toggle('open');
});

document.querySelector('.header-search')?.addEventListener('submit', (event) => {
  event.preventDefault();
  const query = event.currentTarget.querySelector('input').value.trim().toLowerCase();
  if (query) document.querySelector('.poster-grid')?.scrollIntoView({ behavior: 'smooth' });
});

const categoryButtons = [...document.querySelectorAll('.category-tabs button')];
categoryButtons.forEach((button) => {
  button.addEventListener('click', () => {
    categoryButtons.forEach((item) => item.classList.remove('active'));
    button.classList.add('active');
    const category = button.textContent.trim();
    document.querySelectorAll('.movie-card').forEach((card) => {
      card.classList.toggle('hidden', category !== 'Semua film' && !card.dataset.category.includes(category));
    });
  });
});

const posterSearch = document.querySelector('.poster-search input');
posterSearch?.addEventListener('input', (event) => {
  const query = event.target.value.trim().toLowerCase();
  document.querySelectorAll('.movie-card').forEach((card) => {
    card.classList.toggle('hidden', query && !card.textContent.toLowerCase().includes(query));
  });
});

document.querySelectorAll('.watchlist-button, .card-plus').forEach((button) => {
  button.addEventListener('click', (event) => {
    event.preventDefault();
    event.stopPropagation();
    button.textContent = '✓';
  });
});

document.querySelectorAll('.review-card footer button').forEach((button) => {
  button.addEventListener('click', () => {
    button.style.color = '#b95f82';
    const count = button.querySelector('span');
    if (count) count.textContent = String(Number(count.textContent) + 1);
  });
});
