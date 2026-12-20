(() => {
  'use strict';
  const ready = () => {
    const root = document.documentElement;
    root.classList.add('mf-motion-ready');
    const revealItems = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver((entries, obs) => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            obs.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -35px 0px' });
      revealItems.forEach(item => observer.observe(item));
    } else {
      revealItems.forEach(item => item.classList.add('is-visible'));
    }

    const progress = document.querySelector('[data-scroll-progress] span');
    const header = document.querySelector('[data-mf-header]');
    const backTop = document.querySelector('[data-back-top]');
    const updateScroll = () => {
      const max = document.documentElement.scrollHeight - window.innerHeight;
      const amount = max > 0 ? window.scrollY / max : 0;
      if (progress) progress.style.transform = `scaleX(${Math.min(1, Math.max(0, amount))})`;
      if (header) header.classList.toggle('is-scrolled', window.scrollY > 12);
      if (backTop) backTop.classList.toggle('is-visible', window.scrollY > 550);
    };
    window.addEventListener('scroll', updateScroll, { passive: true });
    updateScroll();
    if (backTop) backTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    document.querySelectorAll('[data-rail-prev], [data-rail-next]').forEach(button => {
      button.addEventListener('click', () => {
        const key = button.dataset.railPrev || button.dataset.railNext;
        const rail = document.querySelector(`[data-product-rail="${key}"] .mf-product-rail`);
        if (!rail) return;
        const direction = button.hasAttribute('data-rail-next') ? 1 : -1;
        rail.scrollBy({ left: direction * Math.max(240, rail.clientWidth * 0.78), behavior: 'smooth' });
      });
    });

    const toast = document.querySelector('[data-mf-toast]');
    let toastTimer;
    const showToast = message => {
      if (!toast) return;
      toast.textContent = message;
      toast.classList.add('is-visible');
      window.clearTimeout(toastTimer);
      toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 2200);
    };

    const savedDialog = document.querySelector('[data-saved-dialog]');
    const savedList = document.querySelector('[data-saved-list]');
    const savedEmpty = document.querySelector('[data-saved-empty]');
    const savedCounts = document.querySelectorAll('[data-saved-count]');
    const storageKey = 'mohanafresh_saved_products_v1';
    const readSaved = () => {
      try {
        const value = JSON.parse(window.localStorage.getItem(storageKey) || '[]');
        return Array.isArray(value) ? value.filter(item => item && typeof item.slug === 'string' && typeof item.name === 'string') : [];
      } catch (_) { return []; }
    };
    let savedItems = readSaved();
    const writeSaved = () => {
      try { window.localStorage.setItem(storageKey, JSON.stringify(savedItems)); } catch (_) { showToast('Your browser could not save favourites.'); }
      renderSaved();
    };
    const renderSaved = () => {
      savedCounts.forEach(counter => { counter.textContent = String(savedItems.length); });
      document.querySelectorAll('[data-wishlist-toggle]').forEach(button => {
        const active = savedItems.some(item => item.slug === button.dataset.slug);
        button.classList.toggle('is-saved', active);
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        button.setAttribute('aria-label', `${active ? 'Remove' : 'Save'} ${button.dataset.name || 'product'} ${active ? 'from' : 'to'} favourites`);
        const icon = button.querySelector('span');
        if (icon) icon.textContent = active ? '♥' : '♡';
      });
      if (!savedList || !savedEmpty) return;
      savedList.replaceChildren();
      savedEmpty.hidden = savedItems.length > 0;
      savedItems.forEach(item => {
        const row = document.createElement('div'); row.className = 'mf-saved-item';
        const img = document.createElement('img'); img.src = item.image || ''; img.alt = item.name; img.loading = 'lazy';
        const info = document.createElement('div');
        const name = document.createElement('strong'); name.textContent = item.name;
        const price = document.createElement('small'); price.textContent = item.price || '';
        info.append(name, price);
        const link = document.createElement('a'); link.href = item.url || '#'; link.textContent = 'View ↗';
        row.append(img, info, link); savedList.append(row);
      });
    };
    renderSaved();
    document.querySelectorAll('[data-wishlist-toggle]').forEach(button => {
      button.addEventListener('click', () => {
        const slug = button.dataset.slug;
        if (!slug) return;
        const index = savedItems.findIndex(item => item.slug === slug);
        if (index >= 0) { savedItems.splice(index, 1); showToast('Removed from your saved favourites.'); }
        else { savedItems.push({ slug, name: button.dataset.name || 'MohanaFresh product', image: button.dataset.image || '', price: button.dataset.price || '', url: button.dataset.url || '#' }); showToast('Added to your saved favourites.'); }
        writeSaved();
      });
    });

    // Gentle pointer parallax gives the hero depth on desktop without shifting its content.
    const stageVisual = document.querySelector('.mf-stage-visual');
    const stageMotionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    if (stageVisual && window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches
        && !(stageMotionQuery && stageMotionQuery.matches)) {
      let stageFrame = 0;
      stageVisual.addEventListener('pointermove', event => {
        if (stageFrame) window.cancelAnimationFrame(stageFrame);
        stageFrame = window.requestAnimationFrame(() => {
          const bounds = stageVisual.getBoundingClientRect();
          const x = (event.clientX - bounds.left) / bounds.width - .5;
          const y = (event.clientY - bounds.top) / bounds.height - .5;
          stageVisual.style.setProperty('--mf-pointer-x', (x * 13).toFixed(1) + 'px');
          stageVisual.style.setProperty('--mf-pointer-y', (y * 10).toFixed(1) + 'px');
        });
      });
      stageVisual.addEventListener('pointerleave', () => {
        if (stageFrame) window.cancelAnimationFrame(stageFrame);
        stageVisual.style.setProperty('--mf-pointer-x', '0px');
        stageVisual.style.setProperty('--mf-pointer-y', '0px');
      });
    }

    // Product spotlight carousel: auto-rotate, pause on interaction and respect reduced motion.
    const heroCarousel = document.querySelector('[data-mf-hero]');
    if (heroCarousel) {
      const heroSlides = Array.from(heroCarousel.querySelectorAll('[data-mf-hero-slide]'));
      const heroCurrent = heroCarousel.querySelector('[data-mf-hero-current]');
      const heroProgress = heroCarousel.querySelector('[data-mf-hero-progress]');
      const heroPrev = heroCarousel.querySelector('[data-mf-hero-prev]');
      const heroNext = heroCarousel.querySelector('[data-mf-hero-next]');
      const heroMotionQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
      const heroDuration = 6000;
      let heroIndex = Math.max(0, heroSlides.findIndex(slide => slide.classList.contains('is-active')));
      let heroTimer = null;
      const paintHeroProgress = () => {
        if (!heroProgress) return;
        heroProgress.classList.remove('is-running');
        void heroProgress.offsetWidth;
        if (!heroMotionQuery || !heroMotionQuery.matches) heroProgress.classList.add('is-running');
      };
      const showHeroSlide = nextIndex => {
        if (!heroSlides.length) return;
        heroIndex = (nextIndex + heroSlides.length) % heroSlides.length;
        heroSlides.forEach((slide, index) => {
          const active = index === heroIndex;
          slide.hidden = !active;
          slide.classList.toggle('is-active', active);
          slide.setAttribute('aria-hidden', active ? 'false' : 'true');
          const link = slide.querySelector('.mf-stage-packshot');
          if (link) link.tabIndex = active ? 0 : -1;
        });
        if (heroCurrent) heroCurrent.textContent = String(heroIndex + 1).padStart(2, '0');
        paintHeroProgress();
      };
      const stopHeroRotation = () => {
        if (heroTimer) window.clearInterval(heroTimer);
        heroTimer = null;
        if (heroProgress) heroProgress.classList.remove('is-running');
      };
      const startHeroRotation = () => {
        stopHeroRotation();
        if (heroSlides.length < 2 || (heroMotionQuery && heroMotionQuery.matches) || document.hidden) return;
        paintHeroProgress();
        heroTimer = window.setInterval(() => showHeroSlide(heroIndex + 1), heroDuration);
      };
      if (heroSlides.length) showHeroSlide(heroIndex);
      if (heroSlides.length > 1) {
        if (heroPrev) heroPrev.addEventListener('click', () => { showHeroSlide(heroIndex - 1); startHeroRotation(); });
        if (heroNext) heroNext.addEventListener('click', () => { showHeroSlide(heroIndex + 1); startHeroRotation(); });
        heroCarousel.addEventListener('mouseenter', stopHeroRotation);
        heroCarousel.addEventListener('mouseleave', startHeroRotation);
        heroCarousel.addEventListener('focusin', stopHeroRotation);
        heroCarousel.addEventListener('focusout', event => {
          if (!heroCarousel.contains(event.relatedTarget)) startHeroRotation();
        });
        document.addEventListener('visibilitychange', () => {
          if (document.hidden) stopHeroRotation(); else startHeroRotation();
        });
        if (heroMotionQuery) {
          const onMotionChange = () => {
            if (heroMotionQuery.matches) stopHeroRotation(); else startHeroRotation();
          };
          if (heroMotionQuery.addEventListener) heroMotionQuery.addEventListener('change', onMotionChange);
          else if (heroMotionQuery.addListener) heroMotionQuery.addListener(onMotionChange);
        }
        startHeroRotation();
      }
    }

    // Live product search: filter the server-rendered product shortlist without another request.
    const liveSearchForm = document.querySelector('[data-mf-live-search]');
    const liveSearchInput = document.querySelector('[data-mf-live-search-input]');
    const liveSearchPanel = document.querySelector('[data-mf-live-search-panel]');
    if (liveSearchForm && liveSearchInput && liveSearchPanel) {
      const searchItems = Array.from(liveSearchPanel.querySelectorAll('[data-mf-search-item]'));
      const searchEmpty = liveSearchPanel.querySelector('[data-mf-search-empty]');
      const searchAll = liveSearchPanel.querySelector('[data-mf-search-all]');
      const hideSearchPanel = () => {
        liveSearchPanel.hidden = true;
        liveSearchInput.setAttribute('aria-expanded', 'false');
      };
      const filterSearchItems = () => {
        const query = liveSearchInput.value.trim().toLocaleLowerCase();
        let visible = 0;
        searchItems.forEach(item => {
          const matches = query === '' || (item.dataset.searchText || '').includes(query);
          item.hidden = !matches || visible >= 6;
          if (matches && visible < 6) visible += 1;
        });
        if (searchEmpty) searchEmpty.hidden = visible > 0;
        if (searchAll) {
          const target = new URL(liveSearchForm.action, window.location.href);
          if (query) target.searchParams.set('q', liveSearchInput.value.trim());
          searchAll.href = target.toString();
          searchAll.textContent = query ? 'Search the full catalogue for “' + liveSearchInput.value.trim() + '” ↗' : 'View all products ↗';
        }
        liveSearchPanel.hidden = false;
        liveSearchInput.setAttribute('aria-expanded', 'true');
      };
      liveSearchInput.addEventListener('focus', filterSearchItems);
      liveSearchInput.addEventListener('input', filterSearchItems);
      liveSearchInput.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
          hideSearchPanel();
          liveSearchInput.blur();
        } else if (event.key === 'ArrowDown') {
          const firstVisible = searchItems.find(item => !item.hidden);
          if (firstVisible) {
            event.preventDefault();
            firstVisible.focus();
          }
        }
      });
      document.addEventListener('pointerdown', event => {
        if (!liveSearchForm.contains(event.target)) hideSearchPanel();
      });
      liveSearchForm.addEventListener('submit', () => hideSearchPanel());
    }

    const quickDialog = document.querySelector('[data-quickview-dialog]');
    const qvImage = document.querySelector('[data-quickview-image]');
    const qvCategory = document.querySelector('[data-quickview-category]');
    const qvTitle = document.querySelector('[data-quickview-title]');
    const qvDescription = document.querySelector('[data-quickview-description]');
    const qvPrice = document.querySelector('[data-quickview-price]');
    const qvStock = document.querySelector('[data-quickview-stock]');
    const qvLink = document.querySelector('[data-quickview-link]');
    document.querySelectorAll('[data-quickview-open]').forEach(button => {
      button.addEventListener('click', () => {
        if (!quickDialog) return;
        if (qvImage) { qvImage.src = button.dataset.image || ''; qvImage.alt = button.dataset.name || ''; }
        if (qvCategory) qvCategory.textContent = button.dataset.category || 'MOHANAFRESH';
        if (qvTitle) qvTitle.textContent = button.dataset.name || 'Product details';
        if (qvDescription) qvDescription.textContent = button.dataset.description || '';
        if (qvPrice) qvPrice.textContent = button.dataset.price || '';
        if (qvStock) qvStock.textContent = button.dataset.availability || '';
        if (qvLink) qvLink.href = button.dataset.url || '#';
        if (typeof quickDialog.showModal === 'function') quickDialog.showModal(); else quickDialog.setAttribute('open', '');
      });
    });
    document.querySelectorAll('[data-open-saved]').forEach(button => button.addEventListener('click', () => {
      if (!savedDialog) return;
      renderSaved();
      if (typeof savedDialog.showModal === 'function') savedDialog.showModal(); else savedDialog.setAttribute('open', '');
    }));
    document.querySelectorAll('[data-dialog-close]').forEach(button => button.addEventListener('click', () => {
      const dialog = button.closest('dialog');
      if (dialog && typeof dialog.close === 'function') dialog.close(); else if (dialog) dialog.removeAttribute('open');
    }));
    document.querySelectorAll('dialog.mf-dialog').forEach(dialog => {
      dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
      dialog.addEventListener('keydown', event => { if (event.key === 'Escape' && dialog.open) dialog.close(); });
    });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready, { once: true }); else ready();
})();
