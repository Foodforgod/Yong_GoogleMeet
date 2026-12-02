document.addEventListener('DOMContentLoaded', () => {
  const settingsModal = new MeetSettingsModal();

  // Clock
  const clockEl = document.getElementById('liveClock');
  const updateClock = () => {
    if (!clockEl) return;
    const now = new Date();
    clockEl.textContent = now.toLocaleString([], {
      weekday: 'short',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  };
  updateClock();
  setInterval(updateClock, 15000);

  // User display name in LocalStorage
  const nameKey = 'meet_display_name';
  let displayName = localStorage.getItem(nameKey) || 'Google User';

  const avatarEl = document.getElementById('profileAvatar');
  const profileNameLabel = document.getElementById('profileNameDisplay');
  const profileInput = document.getElementById('profileNameInput');
  const saveNameBtn = document.getElementById('saveNameBtn');
  const profileBtn = document.getElementById('profileBtn');
  const profileMenu = document.getElementById('profileDropdown');

  const syncProfileUI = () => {
    const initial = (displayName.trim()[0] || 'G').toUpperCase();
    if (avatarEl) avatarEl.textContent = initial;
    if (profileNameLabel) profileNameLabel.textContent = displayName;
    if (profileInput) profileInput.value = displayName;
  };
  syncProfileUI();

  if (saveNameBtn && profileInput) {
    saveNameBtn.addEventListener('click', () => {
      const next = profileInput.value.trim();
      displayName = next || 'Google User';
      localStorage.setItem(nameKey, displayName);
      syncProfileUI();
      if (profileMenu) profileMenu.classList.remove('open');
    });
  }

  // Dropdowns (Profile, Help, New Meeting)
  const helpBtn = document.getElementById('helpBtn');
  const helpMenu = document.getElementById('helpDropdown');
  const newMeetingBtn = document.getElementById('newMeetingBtn');
  const newMeetingMenu = document.getElementById('newMeetingDropdown');

  const closeAllDropdowns = (except = null) => {
    [profileMenu, helpMenu, newMeetingMenu].forEach((m) => {
      if (m && m !== except) m.classList.remove('open');
    });
  };

  if (profileBtn && profileMenu) {
    profileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      closeAllDropdowns(profileMenu);
      profileMenu.classList.toggle('open');
    });
  }

  if (helpBtn && helpMenu) {
    helpBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      closeAllDropdowns(helpMenu);
      helpMenu.classList.toggle('open');
    });
  }

  if (newMeetingBtn && newMeetingMenu) {
    newMeetingBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      closeAllDropdowns(newMeetingMenu);
      newMeetingMenu.classList.toggle('open');
    });
  }

  document.addEventListener('click', () => closeAllDropdowns());
  [profileMenu, helpMenu, newMeetingMenu].forEach((m) => {
    if (m) m.addEventListener('click', (e) => e.stopPropagation());
  });

  // Help actions
  const shortcutsBtn = document.getElementById('helpShortcutsBtn');
  const feedbackBtn = document.getElementById('helpFeedbackBtn');
  if (shortcutsBtn) {
    shortcutsBtn.addEventListener('click', () => {
      closeAllDropdowns();
      settingsModal.open('general');
    });
  }
  if (feedbackBtn) {
    feedbackBtn.addEventListener('click', () => {
      closeAllDropdowns();
      alert('Thank you for your feedback! Your report has been noted.');
    });
  }

  // Settings button
  const openSettingsBtn = document.getElementById('openSettingsBtn');
  if (openSettingsBtn) {
    openSettingsBtn.addEventListener('click', () => settingsModal.open('audio'));
  }

  // Create meeting for later / Instant meeting
  const laterBtn = document.getElementById('createLaterBtn');
  const instantBtn = document.getElementById('startInstantBtn');
  const laterModal = document.getElementById('laterMeetingModal');
  const laterLinkInput = document.getElementById('laterMeetingLink');
  const copyLaterBtn = document.getElementById('copyLaterLinkBtn');
  const closeLaterBtn = document.getElementById('closeLaterModalBtn');

  async function createRoom() {
    const res = await fetch('api/room.php?action=create', { method: 'POST' });
    return res.json();
  }

  if (laterBtn) {
    laterBtn.addEventListener('click', async () => {
      closeAllDropdowns();
      const data = await createRoom();
      if (data.success && laterModal && laterLinkInput) {
        const fullUrl = new URL(data.url, window.location.href).href;
        laterLinkInput.value = fullUrl;
        laterModal.classList.add('open');
      }
    });
  }

  if (copyLaterBtn && laterLinkInput) {
    copyLaterBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(laterLinkInput.value);
        copyLaterBtn.textContent = 'Copied';
        setTimeout(() => (copyLaterBtn.textContent = 'Copy link'), 1500);
      } catch (e) {
        laterLinkInput.select();
        document.execCommand('copy');
      }
    });
  }

  if (closeLaterBtn && laterModal) {
    closeLaterBtn.addEventListener('click', () => laterModal.classList.remove('open'));
  }

  if (instantBtn) {
    instantBtn.addEventListener('click', async () => {
      closeAllDropdowns();
      const data = await createRoom();
      if (data.success && data.url) {
        window.location.href = data.url;
      }
    });
  }

  // Join meeting code formatting (xxx-xxxx-xxx) & validation
  const codeInput = document.getElementById('meetingCodeInput');
  const joinBtn = document.getElementById('joinMeetingBtn');
  const joinError = document.getElementById('joinErrorMsg');

  if (codeInput) {
    codeInput.addEventListener('input', () => {
      const val = codeInput.value;
      if (val.includes('http') || val.includes('/')) return;
      const raw = val.replace(/[^a-zA-Z0-9]/g, '').toLowerCase().slice(0, 10);
      let formatted = raw;
      if (raw.length > 7) {
        formatted = `${raw.slice(0, 3)}-${raw.slice(3, 7)}-${raw.slice(7)}`;
      } else if (raw.length > 3) {
        formatted = `${raw.slice(0, 3)}-${raw.slice(3)}`;
      }
      codeInput.value = formatted;
      if (joinBtn) joinBtn.disabled = raw.length < 10;
      if (joinError) joinError.textContent = '';
    });
  }

  async function handleJoin() {
    if (!codeInput) return;
    const rawValue = codeInput.value.trim();
    if (!rawValue) return;
    const res = await fetch('api/room.php?action=validate', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ code: rawValue }),
    });
    const data = await res.json();
    if (data.success && data.valid && data.url) {
      window.location.href = data.url;
    } else if (joinError) {
      joinError.textContent = data.error || 'Please enter a valid meeting code or link.';
    }
  }

  if (joinBtn) {
    joinBtn.addEventListener('click', handleJoin);
  }
  if (codeInput) {
    codeInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') handleJoin();
    });
  }

  // Carousel
  const slides = Array.from(document.querySelectorAll('.carousel-slide'));
  const dots = Array.from(document.querySelectorAll('.carousel-dot'));
  const prevSlideBtn = document.getElementById('prevSlideBtn');
  const nextSlideBtn = document.getElementById('nextSlideBtn');
  const carouselBox = document.getElementById('promoCarousel');

  let slideIdx = 0;
  let slideTimer = null;

  const showSlide = (idx) => {
    if (slides.length === 0) return;
    slideIdx = (idx + slides.length) % slides.length;
    slides.forEach((s, i) => s.classList.toggle('active', i === slideIdx));
    dots.forEach((d, i) => d.classList.toggle('active', i === slideIdx));
  };

  const startCarousel = () => {
    stopCarousel();
    if (slides.length > 1) {
      slideTimer = window.setInterval(() => showSlide(slideIdx + 1), 5000);
    }
  };

  const stopCarousel = () => {
    if (slideTimer) {
      clearInterval(slideTimer);
      slideTimer = null;
    }
  };

  if (prevSlideBtn) prevSlideBtn.addEventListener('click', () => showSlide(slideIdx - 1));
  if (nextSlideBtn) nextSlideBtn.addEventListener('click', () => showSlide(slideIdx + 1));
  dots.forEach((dot, i) => dot.addEventListener('click', () => showSlide(i)));

  if (carouselBox) {
    carouselBox.addEventListener('mouseenter', stopCarousel);
    carouselBox.addEventListener('mouseleave', startCarousel);
  }
  startCarousel();
});