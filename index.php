<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Meet – Video calls and meetings</title>
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body class="home-page">
  <header class="top-nav">
    <div class="nav-brand">
      <svg class="meet-logo-icon" viewBox="0 0 24 24" width="28" height="28" fill="currentColor">
        <path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"/>
      </svg>
      <span class="brand-text">Meet</span>
    </div>

    <div class="nav-right">
      <span id="liveClock" class="live-clock"></span>

      <div class="dropdown-wrap">
        <button id="helpBtn" class="icon-btn" title="Support" aria-label="Support">
          <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"/>
          </svg>
        </button>
        <div id="helpDropdown" class="dropdown-menu">
          <button id="helpShortcutsBtn" class="dropdown-item" type="button">Keyboard shortcuts</button>
          <button id="helpFeedbackBtn" class="dropdown-item" type="button">Report feedback</button>
        </div>
      </div>

      <button id="openSettingsBtn" class="icon-btn" title="Settings" aria-label="Settings">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
          <path d="M19.14 12.94c.04-.31.06-.63.06-.94s-.02-.63-.06-.94l2.03-1.58a.49.49 0 0 0 .12-.61l-1.92-3.32a.49.49 0 0 0-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54a.484.484 0 0 0-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96a.48.48 0 0 0-.59.22L2.74 8.87a.47.47 0 0 0 .12.61l2.03 1.58c-.04.31-.06.63-.06.94s.02.63.06.94l-2.03 1.58a.49.49 0 0 0-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z"/>
        </svg>
      </button>

      <div class="dropdown-wrap">
        <button id="profileBtn" class="avatar-btn" type="button" title="Google Account">
          <span id="profileAvatar" class="avatar-circle">G</span>
        </button>
        <div id="profileDropdown" class="dropdown-menu profile-card">
          <div class="profile-header">
            <strong id="profileNameDisplay">Google User</strong>
          </div>
          <label for="profileNameInput" class="field-label">Display name</label>
          <input id="profileNameInput" type="text" class="text-input" maxlength="60" placeholder="Enter display name" />
          <button id="saveNameBtn" class="btn-primary btn-sm" type="button">Save Name</button>
        </div>
      </div>
    </div>
  </header>

  <main class="home-main">
    <section class="hero-left">
      <h1>Video calls and meetings for everyone</h1>
      <p class="hero-subtitle">Connect, collaborate, and celebrate from anywhere with real-time peer-to-peer video and audio.</p>

      <div class="join-actions">
        <div class="dropdown-wrap">
          <button id="newMeetingBtn" class="btn-primary" type="button">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor">
              <path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4zM14 13h-3v3H9v-3H6v-2h3V8h2v3h3v2z"/>
            </svg>
            <span>New Meeting</span>
          </button>
          <div id="newMeetingDropdown" class="dropdown-menu">
            <button id="createLaterBtn" class="dropdown-item" type="button">Create a meeting for later</button>
            <button id="startInstantBtn" class="dropdown-item" type="button">Start an instant meeting</button>
          </div>
        </div>

        <div class="code-input-group">
          <input id="meetingCodeInput" type="text" class="text-input code-input" placeholder="Enter a code or link" autocomplete="off" />
          <button id="joinMeetingBtn" class="btn-ghost" type="button" disabled>Join</button>
        </div>
      </div>
      <p id="joinErrorMsg" class="error-text" role="alert"></p>
    </section>

    <section class="hero-right">
      <div id="promoCarousel" class="carousel-box">
        <button id="prevSlideBtn" class="carousel-nav prev" type="button" aria-label="Previous slide">&#10094;</button>
        <div class="carousel-slides">
          <div class="carousel-slide active">
            <h3>Get a link you can share</h3>
            <p>Click <strong>New Meeting</strong> to generate a code or link you can send to people you want to meet with.</p>
          </div>
          <div class="carousel-slide">
            <h3>Your meeting is safe</h3>
            <p>Peer-to-peer WebRTC streams connect participants directly with instant mute, camera, and screen share controls.</p>
          </div>
          <div class="carousel-slide">
            <h3>Built-in captions, chat, and recording</h3>
            <p>Use live speech captions, emoji reactions, hand raising, in-call chat, and local WebM recording.</p>
          </div>
        </div>
        <button id="nextSlideBtn" class="carousel-nav next" type="button" aria-label="Next slide">&#10095;</button>
        <div class="carousel-dots">
          <button class="carousel-dot active" type="button" aria-label="Slide 1"></button>
          <button class="carousel-dot" type="button" aria-label="Slide 2"></button>
          <button class="carousel-dot" type="button" aria-label="Slide 3"></button>
        </div>
      </div>
    </section>
  </main>

  <!-- Create Meeting for Later Modal -->
  <div id="laterMeetingModal" class="modal-backdrop" aria-hidden="true">
    <div class="modal-card">
      <div class="modal-header">
        <h2>Here's your joining link</h2>
        <button id="closeLaterModalBtn" class="icon-btn" type="button" aria-label="Close">&times;</button>
      </div>
      <p class="modal-desc">Copy this link and send it to people you want to meet with. Be sure to save it for later.</p>
      <div class="copy-row">
        <input id="laterMeetingLink" type="text" class="text-input" readonly />
        <button id="copyLaterLinkBtn" class="btn-primary btn-sm" type="button">Copy link</button>
      </div>
    </div>
  </div>

  <!-- Settings Modal -->
  <div id="settingsModal" class="modal-backdrop" aria-hidden="true">
    <div class="modal-card modal-wide">
      <div class="modal-header">
        <h2>Settings</h2>
        <button class="icon-btn" type="button" data-close-settings aria-label="Close settings">&times;</button>
      </div>
      <div class="settings-body">
        <div class="settings-tabs">
          <button class="settings-tab-btn active" data-tab="audio" type="button">Audio</button>
          <button class="settings-tab-btn" data-tab="video" type="button">Video</button>
          <button class="settings-tab-btn" data-tab="general" type="button">General</button>
        </div>
        <div class="settings-panels">
          <div class="settings-panel active" data-panel="audio">
            <label for="settingMicSelect" class="field-label">Microphone</label>
            <select id="settingMicSelect" class="select-input"></select>

            <div class="mic-meter-wrap">
              <span class="field-label">Microphone level</span>
              <div class="meter-track"><div id="settingMicLevel" class="meter-fill"></div></div>
            </div>

            <label for="settingSpeakerSelect" class="field-label">Speakers</label>
            <div class="copy-row">
              <select id="settingSpeakerSelect" class="select-input"></select>
              <button id="testSpeakerBtn" class="btn-secondary btn-sm" type="button">Test speaker</button>
            </div>
          </div>

          <div class="settings-panel" data-panel="video">
            <label for="settingCameraSelect" class="field-label">Camera</label>
            <select id="settingCameraSelect" class="select-input"></select>
            <div class="preview-box">
              <video id="settingCameraPreview" autoplay playsinline muted></video>
            </div>
          </div>

          <div class="settings-panel" data-panel="general">
            <h3>Keyboard shortcuts</h3>
            <ul class="shortcuts-list">
              <li><span>Toggle microphone</span><kbd>Ctrl + D</kbd></li>
              <li><span>Toggle camera</span><kbd>Ctrl + E</kbd></li>
              <li><span>Toggle live captions</span><kbd>C</kbd></li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="assets/js/settings.js"></script>
  <script src="assets/js/app.js"></script>
</body>
</html>