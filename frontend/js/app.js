const API_BASE = '/api';
const GENRES = { 12: 'Adventure', 14: 'Fantasy', 16: 'Animation', 18: 'Drama', 27: 'Horror', 28: 'Action', 35: 'Comedy', 36: 'History', 37: 'Western', 53: 'Thriller', 80: 'Crime', 878: 'Science Fiction', 10749: 'Romance' };
let currentUser = null;
let currentMediaType = 'movie';
let activeCategory = 'all';
let searchQuery = '';
let catalogItems = [];
let catalogRequest = 0;
let heroCarouselController;
let heroCarouselTimer;

async function api(path, options = {}) {
  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    credentials: 'include',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', ...(options.headers || {}) },
  });
  let payload;
  try {
    payload = await response.json();
  } catch {
    throw new Error('Server mengirim respons yang tidak valid.');
  }
  if (!response.ok || payload?.success === false) {
    const error = new Error(payload?.error?.message || 'Permintaan gagal.');
    error.status = response.status;
    error.code = payload?.error?.code;
    throw error;
  }
  return payload;
}

function openModal(title, body) {
  document.querySelector('.pc-modal')?.remove();
  const modal = document.createElement('div');
  modal.className = 'pc-modal';
  modal.innerHTML = `<div class="pc-modal-card" role="dialog" aria-modal="true"><button class="pc-modal-close" type="button" aria-label="Tutup">×</button><h2>${title}</h2>${body}</div>`;
  document.body.append(modal);
  const closeModal = () => {
    modal.remove();
    document.removeEventListener('keydown', closeOnEscape);
  };
  const closeOnEscape = event => {
    if (event.key === 'Escape' && modal.isConnected) {
      closeModal();
    }
  };
  modal.querySelector('.pc-modal-close').addEventListener('click', closeModal);
  modal.addEventListener('click', event => { if (event.target === modal) closeModal(); });
  document.addEventListener('keydown', closeOnEscape);
  return modal;
}

async function showAuth(mode = 'login') {
  const isLogin = mode === 'login';
  const modal = openModal(isLogin ? 'Masuk ke PopCorner' : 'Buat akun PopCorner', `
    <form class="pc-auth-form">
      ${isLogin ? '' : '<label>Nama pengguna<input name="username" required maxlength="50" autocomplete="username"></label>'}
      <label>Email<input name="email" type="email" required autocomplete="email"></label>
      <label>Password<input name="password" type="password" required minlength="${isLogin ? 1 : 8}" autocomplete="${isLogin ? 'current-password' : 'new-password'}"></label>
      ${isLogin ? '' : '<label>Konfirmasi password<input name="password_confirm" type="password" required minlength="8" autocomplete="new-password"></label>'}
      <p class="pc-form-message" aria-live="polite"></p><button type="submit">${isLogin ? 'Masuk' : 'Daftar'}</button>
    </form>
    <button class="pc-auth-switch" type="button">${isLogin ? 'Belum punya akun? Daftar' : 'Sudah punya akun? Masuk'}</button>`);

  modal.querySelector('.pc-auth-switch').addEventListener('click', () => showAuth(isLogin ? 'register' : 'login'));
  modal.querySelector('form').addEventListener('submit', async event => {
    event.preventDefault();
    const form = event.currentTarget;
    const values = Object.fromEntries(new FormData(form));
    const message = form.querySelector('.pc-form-message');
    const submit = form.querySelector('[type="submit"]');
    message.textContent = 'Memproses...';
    submit.disabled = true;
    try {
      if (isLogin) {
        await api('/login', { method: 'POST', body: JSON.stringify(values) });
      } else {
        await api('/register', { method: 'POST', body: JSON.stringify(values) });
        await api('/login', { method: 'POST', body: JSON.stringify({ email: values.email, password: values.password }) });
      }
      modal.remove();
      window.location.reload();
    } catch (error) {
      message.textContent = error.message;
      submit.disabled = false;
    }
  });
}

async function loadProfile() {
  const button = document.querySelector('.profile-button');
  try {
    const payload = await api('/profile');
    currentUser = payload.data;
    if (button) {
      button.textContent = currentUser.username.slice(0, 2).toUpperCase();
      button.title = currentUser.username;
      button.setAttribute('aria-label', `Akun ${currentUser.username}`);
    }
    if (button && !document.querySelector('.logout-button')) {
      const logout = document.createElement('button');
      logout.className = 'logout-button';
      logout.type = 'button';
      logout.textContent = 'Keluar';
      logout.addEventListener('click', async () => {
        logout.disabled = true;
        try {
          await api('/logout', { method: 'POST' });
          window.location.reload();
        } catch (error) {
          logout.disabled = false;
          alert(error.message);
        }
      });
      button.after(logout);
    }
    await syncWatchlistButtons();
  } catch (error) {
    if (error.status !== 401 && button) button.title = error.message;
  }
}

function escapeHtml(value) {
  const span = document.createElement('span');
  span.textContent = String(value ?? '');
  return span.innerHTML;
}

function posterUrl(path, size = 'w342') {
  return path ? `https://image.tmdb.org/t/p/${size}${escapeHtml(path)}` : 'assets/images/past-lives.jpg';
}

function cardHtml(item, mediaType = 'movie', saved = false) {
  const type = mediaType === 'tv' ? 'tv' : 'movie';
  const id = Number(item.tmdb_id || item.id);
  const title = escapeHtml(item.title || item.name);
  const year = (item.release_date || item.first_air_date || '').slice(0, 4);
  const categories = (item.genre_ids || []).map(id => GENRES[id]).filter(Boolean).join(' ');
  const score = Number(item.vote_average || 0);
  return `<article class="movie-card" data-category="${categories}" data-title="${title.toLowerCase()}">
    <a class="poster" href="movie.html?tmdb_id=${id}&amp;media_type=${type}" aria-label="Lihat ${title}">
      <img src="${posterUrl(item.poster_path)}" alt="Poster ${title}" loading="lazy">
    </a>
    <button class="card-plus${saved ? ' saved' : ''}" type="button" aria-label="${saved ? 'Hapus dari' : 'Tambah ke'} watchlist" data-tmdb-id="${id}" data-media-type="${type}">${saved ? '✓' : '＋'}</button>
    <div class="poster-info"><strong>${title}</strong><div><span class="stars">★&nbsp; ${score.toFixed(1)}</span><span>/10</span><small>${escapeHtml(year)}</small></div></div>
  </article>`;
}

const posterGrid = document.querySelector('.poster-grid');

function setupNavIndicator() {
  const nav = document.querySelector('.main-nav');
  const indicator = nav?.querySelector('.nav-indicator');
  if (!nav || !indicator) return;
  const links = [...nav.querySelectorAll('a')];
  if (!links.length) return;
  let pinnedLink = links.find(link => link.classList.contains('active')) || links[0];

  const moveIndicator = link => {
    indicator.style.width = `${link.offsetWidth}px`;
    indicator.style.transform = `translateX(${link.offsetLeft}px)`;
  };
  const selectLink = link => {
    pinnedLink = link;
    links.forEach(item => item.classList.toggle('active', item === link));
    moveIndicator(link);
  };
  const syncToLocation = () => {
    const currentPath = location.pathname.replace(/\/$/, '');
    const matchingPath = links.find(link => {
      const target = new URL(link.href, location.href);
      return target.pathname.replace(/\/$/, '') === currentPath && target.hash === location.hash && (target.hash || !location.hash);
    });
    const target = matchingPath || links.find(link => {
      const url = new URL(link.href, location.href);
      return url.pathname.replace(/\/$/, '') === currentPath && !url.hash && currentPath.endsWith('/watchlist.html');
    });
    selectLink(target || pinnedLink);
  };

  links.forEach(link => {
    link.addEventListener('pointerenter', () => moveIndicator(link));
    link.addEventListener('focus', () => moveIndicator(link));
    link.addEventListener('click', () => selectLink(link));
  });
  nav.addEventListener('pointerleave', () => moveIndicator(pinnedLink));
  nav.addEventListener('focusout', event => {
    if (!nav.contains(event.relatedTarget)) moveIndicator(pinnedLink);
  });
  window.addEventListener('resize', () => moveIndicator(pinnedLink));
  window.addEventListener('hashchange', syncToLocation);
  syncToLocation();
  requestAnimationFrame(() => moveIndicator(pinnedLink));

  if ('IntersectionObserver' in window && document.querySelector('#movies')) {
    const sections = ['movies', 'reviews']
      .map(id => document.getElementById(id))
      .filter(Boolean);
    const observer = new IntersectionObserver(entries => {
      const visible = entries.filter(entry => entry.isIntersecting).sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
      if (!visible) return;
      const link = links.find(item => new URL(item.href, location.href).hash === `#${visible.target.id}`);
      if (link) selectLink(link);
    }, { rootMargin: '-20% 0px -55% 0px', threshold: [0, 0.1, 0.4] });
    sections.forEach(section => observer.observe(section));
  }
}

function setupHeroCarousel(items) {
  const carousel = document.querySelector('.hero-carousel');
  const track = carousel?.querySelector('.hero-track');
  const pagination = carousel?.querySelector('.hero-pagination');
  if (!carousel || !track || !pagination) return;
  heroCarouselController?.abort();
  window.clearInterval(heroCarouselTimer);
  heroCarouselController = new AbortController();
  const { signal } = heroCarouselController;

  const recommendations = items
    .filter(item => item.backdrop_path || item.poster_path)
    .slice(0, 8);
  if (!recommendations.length) return;

  track.innerHTML = recommendations.map((item, index) => {
    const id = Number(item.tmdb_id || item.id);
    const title = escapeHtml(item.title || item.name || 'Film pilihan');
    const date = item.release_date || item.first_air_date || '';
    const year = date.slice(0, 4);
    const genres = (item.genre_ids || []).map(id => GENRES[id]).filter(Boolean).slice(0, 3).join(', ');
    const overview = item.overview?.trim() || 'Temukan cerita baru dari pilihan film populer minggu ini.';
    const rating = Number(item.vote_average || 0).toFixed(1);
    const mediaType = 'movie';
    return `<article class="hero-card${index === 0 ? ' is-active' : ''}" aria-label="${title}">
      <div class="hero-copy">
        <span class="corner-badge">✣ &nbsp; PILIHAN POPCORNER</span>
        <p class="hero-kicker">Rekomendasi buat kamu</p>
        <h1>${title}</h1>
        <div class="hero-meta">${year ? `<span>${escapeHtml(year)}</span><i></i>` : ''}<span>${escapeHtml(genres || 'Film populer')}</span></div>
        <p class="hero-description">${escapeHtml(overview)}</p>
        <div class="hero-buttons"><a class="primary-button" href="movie.html?tmdb_id=${id}&amp;media_type=${mediaType}">Lihat detail <span>→</span></a><button class="secondary-button watchlist-button" type="button" data-tmdb-id="${id}" data-media-type="${mediaType}"><span>＋</span> Watchlist</button></div>
      </div>
      <span class="rating-badge"><strong>★ &nbsp;${rating}</strong><small>/10</small><span>Rating TMDB</span></span>
    </article>`;
  }).join('');

  recommendations.forEach((item, index) => {
    const slide = track.children[index];
    const path = item.backdrop_path || item.poster_path;
    if (/^\/[a-zA-Z0-9/_-]+\.(?:jpg|jpeg|png|webp)$/i.test(path)) {
      slide.style.setProperty('--hero-image', `url("https://image.tmdb.org/t/p/w1280${path}")`);
    }
  });

  pagination.innerHTML = recommendations.map((item, index) =>
    `<button class="hero-dot" type="button" aria-label="Tampilkan rekomendasi ${index + 1}: ${escapeHtml(item.title || item.name || '')}" aria-current="${index === 0}"></button>`
  ).join('');

  let activeIndex = 0;
  const interval = Math.max(5000, Number(carousel.dataset.interval) || 6500);
  const dots = [...pagination.querySelectorAll('.hero-dot')];
  const show = index => {
    activeIndex = (index + recommendations.length) % recommendations.length;
    track.style.transform = `translateX(-${activeIndex * 100}%)`;
    [...track.children].forEach((slide, slideIndex) => slide.classList.toggle('is-active', slideIndex === activeIndex));
    dots.forEach((dot, dotIndex) => dot.setAttribute('aria-current', String(dotIndex === activeIndex)));
  };
  const stop = () => window.clearInterval(heroCarouselTimer);
  const start = () => {
    stop();
    if (recommendations.length > 1 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      heroCarouselTimer = window.setInterval(() => show(activeIndex + 1), interval);
    }
  };
  const go = index => {
    show(index);
    start();
  };

  dots.forEach((dot, index) => dot.addEventListener('click', () => go(index), { signal }));
  carousel.querySelector('.hero-previous')?.addEventListener('click', () => go(activeIndex - 1), { signal });
  carousel.querySelector('.hero-next')?.addEventListener('click', () => go(activeIndex + 1), { signal });
  carousel.addEventListener('mouseenter', stop, { signal });
  carousel.addEventListener('mouseleave', start, { signal });
  carousel.addEventListener('focusin', stop, { signal });
  carousel.addEventListener('focusout', event => {
    if (!carousel.contains(event.relatedTarget)) start();
  }, { signal });

  let pointerStart = null;
  carousel.addEventListener('pointerdown', event => {
    if (event.target.closest('button, a')) return;
    pointerStart = event.clientX;
  }, { signal });
  carousel.addEventListener('pointerup', event => {
    if (pointerStart === null) return;
    const delta = event.clientX - pointerStart;
    pointerStart = null;
    if (Math.abs(delta) > 50) go(activeIndex + (delta < 0 ? 1 : -1));
  }, { signal });
  carousel.addEventListener('pointercancel', () => { pointerStart = null; }, { signal });
  start();
}

function showGridMessage(message) {
  if (!posterGrid) return;
  const paragraph = document.createElement('p');
  paragraph.className = 'grid-message';
  paragraph.textContent = message;
  posterGrid.replaceChildren(paragraph);
}

function applyCatalogFilters() {
  document.querySelectorAll('.movie-card').forEach(card => {
    const matchesCategory = activeCategory === 'all' || card.dataset.category.split(' ').includes(activeCategory);
    const matchesSearch = !searchQuery || card.dataset.title.includes(searchQuery);
    card.classList.toggle('hidden', !matchesCategory || !matchesSearch);
  });
}

async function loadCatalog(mediaType = currentMediaType) {
  if (!posterGrid) return;
  currentMediaType = mediaType;
  const request = ++catalogRequest;
  showGridMessage('Memuat katalog...');
  try {
    const payload = await api(`/${mediaType === 'tv' ? 'tv' : 'movies'}?page=1&limit=20`);
    if (request !== catalogRequest) return;
    catalogItems = payload.data || [];
    posterGrid.innerHTML = catalogItems.map(item => cardHtml(item, mediaType)).join('');
    if (mediaType === 'movie') setupHeroCarousel(catalogItems);
    applyCatalogFilters();
    attachCardActions();
    await loadCommunityReviews(catalogItems.slice(0, 8), mediaType);
    await syncWatchlistButtons();
  } catch (error) {
    if (request !== catalogRequest) return;
    showGridMessage(`Katalog gagal dimuat: ${error.message}`);
  }
}

async function searchContent(query) {
  if (!posterGrid || !query) return;
  const request = ++catalogRequest;
  searchQuery = '';
  showGridMessage('Memuat hasil pencarian...');
  try {
    const payload = await api(`/search?q=${encodeURIComponent(query)}&media_type=all&limit=20`);
    if (request !== catalogRequest) return;
    catalogItems = payload.data || [];
    posterGrid.innerHTML = catalogItems.length
      ? catalogItems.map(item => cardHtml(item, item.media_type || 'movie')).join('')
      : '<p class="grid-message">Tidak ada hasil untuk pencarian tersebut.</p>';
    attachCardActions();
    await syncWatchlistButtons();
  } catch (error) {
    if (request !== catalogRequest) return;
    showGridMessage(`Pencarian gagal: ${error.message}`);
  }
}

async function loadCommunityReviews(items, mediaType) {
  const grid = document.querySelector('.review-grid');
  if (!grid) return;
  if (!items.length) {
    grid.innerHTML = '<p class="grid-message">Belum ada film untuk menampilkan ulasan.</p>';
    return;
  }
  const [results, ratingResults] = await Promise.all([
    Promise.allSettled(items.map(item =>
      api(`/reviews?tmdb_id=${item.tmdb_id}&media_type=${mediaType}&limit=5`)
    )),
    Promise.allSettled(items.map(item =>
      api(`/ratings?tmdb_id=${item.tmdb_id}&media_type=${mediaType}`)
    )),
  ]);
  if (results.every(result => result.status === 'rejected')) {
    grid.innerHTML = '<p class="grid-message">Ulasan komunitas gagal dimuat. Coba lagi nanti.</p>';
    return;
  }
  const titles = new Map(items.map(item => [Number(item.tmdb_id), item.title || item.name]));
  const reviews = results.flatMap((result, index) => result.status === 'fulfilled'
    ? result.value.data.map(review => ({
        ...review,
        tmdb_id: items[index].tmdb_id,
        title: titles.get(Number(items[index].tmdb_id)),
        communityRating: ratingResults[index]?.status === 'fulfilled' ? ratingResults[index].value.data : null,
      }))
    : []);
  reviews.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
  const latest = reviews.slice(0, 3);
  grid.innerHTML = latest.length
    ? latest.map((review, index) => `<article class="review-card">
        <header><span class="avatar ${['rose', 'green', 'blue'][index]}">${escapeHtml((review.username || '?').slice(0, 1).toUpperCase())}</span><div><strong>${escapeHtml(review.username)}</strong><small>Komunitas PopCorner</small></div><time>${formatDate(review.created_at)}</time></header>
        <div class="review-title-row"><h3>${escapeHtml(review.title || 'Film')}</h3>${review.communityRating?.avg_rating !== null && review.communityRating?.avg_rating !== undefined
          ? `<span class="review-score" title="Rata-rata rating pengguna untuk film ini"><span aria-hidden="true">★</span> ${Number(review.communityRating.avg_rating).toFixed(1)}/10 <small>rating komunitas</small></span>`
          : '<span class="review-score is-empty">Belum ada rating</span>'}</div>
        <p>${escapeHtml(review.content)}</p>
        <footer><a href="movie.html?tmdb_id=${Number(review.tmdb_id)}&amp;media_type=${mediaType}">Lihat film →</a></footer>
      </article>`).join('')
    : '<p class="grid-message">Belum ada ulasan komunitas untuk judul-judul ini.</p>';
}

function formatDate(value) {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return '';
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(date);
}

async function syncWatchlistButtons() {
  if (!currentUser) return;
  try {
    const payload = await api('/watchlist?limit=50');
    const saved = new Set((payload.data || []).map(item => `${item.media_type}:${item.tmdb_id}`));
    document.querySelectorAll('.card-plus, .watchlist-button, .detail-actions .dark').forEach(button => {
      const key = `${button.dataset.mediaType}:${button.dataset.tmdbId}`;
      const isSaved = saved.has(key);
      button.classList.toggle('saved', isSaved);
      if (button.classList.contains('card-plus')) {
        button.textContent = isSaved ? '✓' : '＋';
        button.setAttribute('aria-label', `${isSaved ? 'Hapus dari' : 'Tambah ke'} watchlist`);
      } else if (button.classList.contains('watchlist-button')) {
        button.querySelector('span').textContent = isSaved ? '✓' : '＋';
        button.lastChild.textContent = isSaved ? ' Tersimpan' : ' Watchlist';
      }
    });
  } catch (error) {
    if (error.status !== 401) console.error('Gagal memuat watchlist:', error);
  }
}

async function toggleWatchlist(button) {
  const tmdbId = button.dataset.tmdbId;
  const mediaType = button.dataset.mediaType || 'movie';
  if (!tmdbId) return;
  const isSaved = button.classList.contains('saved');
  try {
    await api(isSaved ? `/watchlist?tmdb_id=${tmdbId}&media_type=${mediaType}` : '/watchlist', {
      method: isSaved ? 'DELETE' : 'POST',
      body: isSaved ? undefined : JSON.stringify({ tmdb_id: Number(tmdbId), media_type: mediaType }),
    });
    button.classList.toggle('saved', !isSaved);
    if (button.classList.contains('card-plus')) {
      if (isSaved && button.closest('.watchlist-grid')) {
        button.closest('.movie-card').remove();
        if (!document.querySelector('.watchlist-grid .movie-card')) {
          document.querySelector('.watchlist-grid').innerHTML = '<p class="grid-message">Watchlist kamu masih kosong. Simpan film atau serial yang ingin ditonton.</p>';
        }
        return;
      }
      button.textContent = isSaved ? '＋' : '✓';
    } else {
      button.querySelector('span').textContent = isSaved ? '＋' : '✓';
      button.lastChild.textContent = isSaved ? ' Watchlist' : ' Tersimpan';
    }
  } catch (error) {
    if (error.status === 401) showAuth('login');
    else alert(error.message);
  }
}

function attachCardActions() {
  document.querySelectorAll('.card-plus').forEach(button => {
    if (button.dataset.bound) return;
    button.dataset.bound = 'true';
    button.addEventListener('click', event => {
      event.preventDefault();
      event.stopPropagation();
      toggleWatchlist(button);
    });
  });
}

document.querySelector('.search-toggle')?.addEventListener('click', () => {
  const search = document.querySelector('.header-search');
  search?.classList.toggle('open');
  if (search?.classList.contains('open')) search.querySelector('input')?.focus();
});
document.querySelector('.header-search')?.addEventListener('submit', event => {
  event.preventDefault();
  const query = event.currentTarget.querySelector('input').value.trim();
  if (!query) return;
  if (!posterGrid) {
    window.location.href = `index.html?q=${encodeURIComponent(query)}#movies`;
    return;
  }
  searchContent(query);
  document.querySelector('.poster-grid')?.scrollIntoView({ behavior: 'smooth' });
});

document.querySelector('.poster-search input')?.addEventListener('input', event => {
  searchQuery = event.target.value.trim().toLowerCase();
  applyCatalogFilters();
});

document.querySelectorAll('.category-tabs [data-media-type]').forEach(button => {
  button.addEventListener('click', () => {
    document.querySelectorAll('.category-tabs [data-media-type]').forEach(tab => {
      tab.classList.toggle('active', tab === button);
      tab.setAttribute('aria-selected', String(tab === button));
    });
    activeCategory = 'all';
    document.querySelectorAll('.category-tabs [data-category]').forEach(tab => {
      tab.classList.toggle('active', tab.dataset.category === 'all');
      tab.setAttribute('aria-selected', String(tab.dataset.category === 'all'));
    });
    loadCatalog(button.dataset.mediaType);
  });
});

document.querySelectorAll('.category-tabs [data-category]').forEach(button => {
  button.addEventListener('click', () => {
    activeCategory = button.dataset.category;
    document.querySelectorAll('.category-tabs [data-category]').forEach(tab => {
      tab.classList.toggle('active', tab === button);
      tab.setAttribute('aria-selected', String(tab === button));
    });
    applyCatalogFilters();
  });
});

document.querySelector('.profile-button')?.addEventListener('click', () => {
  if (!currentUser) showAuth('login');
});
document.querySelector('.discussion-button')?.addEventListener('click', () => {
  if (document.querySelector('#detailTitle')) {
    const params = new URLSearchParams(location.search);
    showReviewModal(Number(params.get('tmdb_id')), params.get('media_type') || 'movie');
  } else {
    document.querySelector('#movies')?.scrollIntoView({ behavior: 'smooth' });
  }
});
document.querySelector('button.primary-button')?.addEventListener('click', () => {
  document.querySelector('#movies')?.scrollIntoView({ behavior: 'smooth' });
});
document.querySelector('.hero-carousel')?.addEventListener('click', event => {
  const button = event.target.closest('.watchlist-button');
  if (button) toggleWatchlist(button);
});

async function loadDetailPage() {
  const title = document.querySelector('#detailTitle');
  if (!title) return;
  const params = new URLSearchParams(location.search);
  const tmdbId = Number(params.get('tmdb_id') || 0);
  const mediaType = params.get('media_type') || 'movie';
  if (!Number.isInteger(tmdbId) || tmdbId <= 0 || !['movie', 'tv'].includes(mediaType)) {
    title.textContent = 'Film tidak ditemukan';
    document.querySelector('.detail-copy > p:not(.eyebrow)').textContent = 'Pilih film atau serial dari halaman Jelajahi untuk melihat detailnya.';
    document.querySelector('.detail-actions').hidden = true;
    return;
  }

  const reviewsContainer = document.querySelector('.detail-reviews');
  try {
    const [detailPayload, ratingsPayload, reviewsPayload] = await Promise.all([
      api(`/detail?tmdb_id=${tmdbId}&media_type=${mediaType}`),
      api(`/ratings?tmdb_id=${tmdbId}&media_type=${mediaType}`),
      api(`/reviews?tmdb_id=${tmdbId}&media_type=${mediaType}&limit=10`),
    ]);
    const detail = detailPayload.data;
    title.textContent = detail.title;
    document.title = `${detail.title} - PopCorner`;
    document.querySelector('#detailPoster').src = posterUrl(detail.poster_path, 'w500');
    document.querySelector('#detailPoster').alt = `Poster ${detail.title}`;
    document.querySelector('.detail-copy .eyebrow').textContent = `${mediaType === 'tv' ? 'SERIAL' : 'FILM'} • ${(detail.release_date || detail.first_air_date || '').slice(0, 4)} • ${(detail.genres || []).map(genre => genre.name).join(', ')}`;
    document.querySelector('.detail-copy > p:not(.eyebrow)').textContent = detail.overview || 'Sinopsis belum tersedia.';

    const actions = document.querySelector('.detail-actions');
    const average = ratingsPayload.data.avg_rating ?? detail.vote_average;
    const total = ratingsPayload.data.total_ratings || 0;
    actions.querySelector('.detail-rating')?.remove();
    actions.insertAdjacentHTML('beforeend', `<span class="detail-rating">★ ${Number(average || 0).toFixed(1)}/10${total ? ` · ${total} nilai` : ''}</span>`);

    const watchButton = actions.querySelector('.dark');
    watchButton.dataset.tmdbId = String(tmdbId);
    watchButton.dataset.mediaType = mediaType;
    watchButton.addEventListener('click', () => toggleWatchlist(watchButton));
    await syncWatchlistButtons();
    actions.querySelector('.review-trigger')?.addEventListener('click', () =>
      showReviewModal(tmdbId, mediaType, ratingsPayload.data.user_rating)
    );

    const reviews = reviewsPayload.data || [];
    const communityScore = ratingsPayload.data.avg_rating === null
      ? 'Belum ada rating komunitas'
      : `★ ${Number(ratingsPayload.data.avg_rating).toFixed(1)}/10 rating komunitas${ratingsPayload.data.total_ratings ? ` · ${ratingsPayload.data.total_ratings} rating` : ''}`;
    reviewsContainer.innerHTML = `<h2>Ulasan komunitas</h2><p class="detail-community-score">${communityScore}</p>${reviews.length
      ? reviews.map(review => `<article><strong>${escapeHtml(review.username)}</strong><time>${formatDate(review.created_at)}</time><p>${escapeHtml(review.content)}</p></article>`).join('')
      : '<p class="grid-message">Belum ada ulasan. Jadilah yang pertama bercerita.</p>'}`;
  } catch (error) {
    title.textContent = error.message;
    reviewsContainer.innerHTML = `<h2>Ulasan komunitas</h2><p class="grid-message">Ulasan gagal dimuat.</p>`;
  }
}

function showReviewModal(tmdbId, mediaType, existingRating = null) {
  if (!tmdbId) {
    document.querySelector('#movies')?.scrollIntoView({ behavior: 'smooth' });
    return;
  }
  const selectedRating = Number(existingRating) || 0;
  const ratingStars = Array.from({ length: 10 }, (_, index) => {
    const rating = index + 1;
    return `<button class="pc-rating-star${rating <= selectedRating ? ' is-filled' : ''}" type="button" role="radio" aria-label="${rating} dari 10 bintang" aria-checked="${rating === selectedRating}" tabindex="${rating === selectedRating || (!selectedRating && rating === 1) ? 0 : -1}" data-rating="${rating}">★</button>`;
  }).join('');
  const modal = openModal('Beri nilai & tulis ulasan', `<form class="pc-review-form">
    <fieldset class="pc-rating-fieldset"><legend>Nilai kamu <span class="pc-rating-value">${selectedRating ? `${selectedRating}/10` : 'Pilih bintang'}</span></legend>
      <div class="pc-rating-stars" role="radiogroup" aria-label="Pilih rating dari 1 sampai 10">${ratingStars}</div>
      <input type="hidden" name="rating" value="${selectedRating}">
    </fieldset>
    <label>Ulasan<textarea name="content" required maxlength="5000" rows="5" placeholder="Apa pendapatmu tentang film ini?"></textarea></label>
    <p class="pc-form-message" aria-live="polite"></p><button type="submit">Kirim nilai & ulasan</button>
  </form>`);
  const form = modal.querySelector('form');
  const ratingInput = form.querySelector('[name="rating"]');
  const ratingValue = form.querySelector('.pc-rating-value');
  const starButtons = [...form.querySelectorAll('.pc-rating-star')];
  const updateStars = (value, preview = false) => {
    starButtons.forEach((star, index) => {
      const rating = index + 1;
      star.classList.toggle('is-filled', rating <= value);
      star.classList.toggle('is-preview', preview && rating <= value);
      if (!preview) {
        star.setAttribute('aria-checked', String(rating === value));
        star.tabIndex = rating === value || (!value && rating === 1) ? 0 : -1;
      }
    });
    if (!preview) {
      ratingInput.value = String(value || '');
      ratingValue.textContent = value ? `${value}/10` : 'Pilih bintang';
    }
  };
  starButtons.forEach((star, index) => {
    star.addEventListener('click', () => updateStars(index + 1));
    star.addEventListener('pointerenter', () => updateStars(index + 1, true));
    star.addEventListener('focus', () => updateStars(index + 1, true));
    star.addEventListener('keydown', event => {
      let nextRating = index + 1;
      if (event.key === 'ArrowRight' || event.key === 'ArrowUp') nextRating = Math.min(10, nextRating + 1);
      else if (event.key === 'ArrowLeft' || event.key === 'ArrowDown') nextRating = Math.max(1, nextRating - 1);
      else if (event.key === 'Home') nextRating = 1;
      else if (event.key === 'End') nextRating = 10;
      else return;
      event.preventDefault();
      starButtons[nextRating - 1].focus();
      updateStars(nextRating);
    });
  });
  form.querySelector('.pc-rating-stars').addEventListener('pointerleave', () => updateStars(Number(ratingInput.value)));
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const message = form.querySelector('.pc-form-message');
    const submit = form.querySelector('[type="submit"]');
    const rating = Number(ratingInput.value);
    if (!Number.isInteger(rating) || rating < 1 || rating > 10) {
      message.textContent = 'Pilih rating dengan menekan bintang terlebih dahulu.';
      starButtons[0].focus();
      return;
    }
    submit.disabled = true;
    message.textContent = 'Menyimpan nilai dan ulasan...';
    let ratingSaved = false;
    try {
      await api('/ratings', {
        method: 'POST',
        body: JSON.stringify({ tmdb_id: tmdbId, media_type: mediaType, rating }),
      });
      ratingSaved = true;
      await api('/reviews', {
        method: 'POST',
        body: JSON.stringify({ tmdb_id: tmdbId, media_type: mediaType, content: form.querySelector('[name="content"]').value.trim() }),
      });
      window.location.reload();
    } catch (error) {
      message.textContent = error.status === 401
        ? error.message
        : ratingSaved
          ? `Nilai sudah tersimpan, tetapi ulasan gagal disimpan: ${error.message}`
          : `Nilai dan ulasan gagal disimpan: ${error.message}`;
      submit.disabled = false;
      if (error.status === 401) showAuth('login');
    }
  });
}

async function loadWatchlistPage() {
  const grid = document.querySelector('.watchlist-grid');
  if (!grid) return;
  try {
    const payload = await api('/watchlist?limit=50');
    const items = payload.data || [];
    grid.innerHTML = items.length
      ? items.map(item => cardHtml(item, item.media_type, true)).join('')
      : '<p class="grid-message">Watchlist kamu masih kosong. Simpan film atau serial yang ingin ditonton.</p>';
    attachCardActions();
  } catch (error) {
    if (error.status === 401) {
      grid.innerHTML = '<p class="grid-message">Masuk untuk melihat watchlist kamu.</p>';
      showAuth('login');
    } else {
      grid.innerHTML = `<p class="grid-message">Watchlist gagal dimuat: ${escapeHtml(error.message)}</p>`;
    }
  }
}



// Handle inline rating form in movie.html
(function() {
  const formSection = document.getElementById('ratingFormSection');
  if (!formSection) return;

  const stars = formSection.querySelectorAll('.rating-star');
  const textarea = formSection.querySelector('.rating-form-textarea');
  const cancelBtn = formSection.querySelector('.btn-cancel');
  const submitBtn = formSection.querySelector('.btn-submit');
  const tmdbId = Number(new URLSearchParams(location.search).get('tmdb_id') || 0);
  const mediaType = new URLSearchParams(location.search).get('media_type') || 'movie';

  if (!tmdbId) return;

  let selectedRating = 0;

  // Star click handler
  stars.forEach(star => {
    star.addEventListener('click', () => {
      selectedRating = Number(star.getAttribute('data-value'));
      updateStarSelection();
    });
  });

  function updateStarSelection() {
    stars.forEach(star => {
      const isSelected = Number(star.getAttribute('data-value')) <= selectedRating;
      star.setAttribute('aria-checked', String(isSelected));
      star.tabIndex = isSelected || (!selectedRating && Number(star.getAttribute('data-value')) === 1) ? 0 : -1;
      star.classList.toggle('is-filled', isSelected);
    });
  }

  // Initial selection if there's a saved rating (from API)
  const savedRating = Number(formSection.getAttribute('data-saved-rating') || 0);
  if (savedRating) {
    selectedRating = savedRating;
    updateStarSelection();
  }

  // Form submit handler
  submitBtn.addEventListener('click', async () => {
    if (!selectedRating) {
      alert('Pilih rating dengan menekan bintang terlebih dahulu.');
      return;
    }
    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan...';
    try {
      // Save rating
      await api('/ratings', {
        method: 'POST',
        body: JSON.stringify({ tmdb_id: tmdbId, media_type: mediaType, rating: selectedRating }),
      });
      // Save review (content from textarea)
      const content = textarea.value.trim();
      if (content) {
        await api('/reviews', {
          method: 'POST',
          body: JSON.stringify({ tmdb_id: tmdbId, media_type: mediaType, content }),
        });
      }
      window.location.reload();
    } catch (error) {
      alert(error.message || 'Gagal menyimpan rating dan/atau ulasan.');
      submitBtn.disabled = false;
      submitBtn.textContent = 'Kirim Rating & Ulasan';
    }
  });

  // Cancel handler
  cancelBtn.addEventListener('click', () => {
    formSection.style.display = 'none';
  });

  // Close if user clicks outside
  formSection.addEventListener('click', (e) => {
    if (e.target === formSection) {
      formSection.style.display = 'none';
    }
  });
})();


setupNavIndicator();
loadProfile();
loadCatalog();
loadDetailPage();
refreshAuth();
loadWatchlistPage();
const initialQuery = new URLSearchParams(location.search).get('q');
if (initialQuery && posterGrid) searchContent(initialQuery);
