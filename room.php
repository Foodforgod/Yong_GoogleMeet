<?php
declare(strict_types=1);

$rawCode = strtolower(trim((string) ($_GET['code'] ?? '')));
$clean = preg_replace('/[^a-z0-9]/', '', $rawCode) ?? '';
if (strlen($clean) === 10) {
    $meetingCode = substr($clean, 0, 3) . '-' . substr($clean, 3, 4) . '-' . substr($clean, 7, 3);
} else {
    $meetingCode = preg_match('/^[a-z0-9]{3}-[a-z0-9]{4}-[a-z0-9]{3}$/', $rawCode) ? $rawCode : 'abc-defg-hij';
}
$safeCode = htmlspecialchars($meetingCode, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Meet – <?= $safeCode ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body class="room-page" data-room-code="<?= $safeCode ?>">

  <!-- MODULE 02: MEETING LOBBY -->
  <section id="lobbyScreen" class="lobby-screen">
    <div class="lobby-container">
      <div class="lobby-preview-col">
        <div class="lobby-video-card">
          <video id="lobbyVideoPreview" autoplay playsinline muted></video>
          <div id="lobbyCameraOffOverlay" class="camera-off-overlay hidden">
            <div id="lobbyInitials" class="big-avatar">G</div>
            <span>Camera is off</span>
          </div>
          <div class="lobby-media-controls">
            <button id="lobbyMicToggle" class="round-ctrl-btn active" type="button" title="Toggle microphone">Mic</button>
            <button id="lobbyCamToggle" class="round-ctrl-btn active" type="button" title="Toggle camera">Cam</button>
          </div>
        </div>
        <button id="lobbySettingsBtn" class="btn-ghost" type="button">Settings</button>
      </div>

      <div class="lobby-join-col">
        <h2>Ready to join?</h2>
        <p class="lobby-code-sub">Meeting code: <strong><?= $safeCode ?></strong></p>
        <label for="lobbyNameInput" class="field-label">Your name</label>
        <input id="lobbyNameInput" type="text" class="text-input" maxlength="60" placeholder="Google User" />

        <div class="lobby-cta-row">
          <button id="joinNowBtn" class="btn-primary" type="button">Join now</button>
          <button id="presentNowBtn" class="btn-secondary" type="button">Present now</button>
        </div>
      </div>
    </div>
  </section>

  <!-- MODULE 03: ACTIVE CONFERENCE ROOM -->
  <section id="conferenceScreen" class="conference-screen hidden">
    <div class="room-main-area">
      <div id="recordingBadge" class="rec-badge hidden"><span class="rec-dot"></span> REC</div>

      <div id="captionsOverlay" class="captions-overlay hidden">
        <span id="captionSpeaker" class="caption-speaker"></span>
        <span id="captionText" class="caption-text"></span>
      </div>

      <div id="reactionsLayer" class="reactions-layer"></div>

      <div id="videoGrid" class="video-grid grid-1"></div>

      <!-- RIGHT SIDE DRAWERS (Modules 04, 05, 06) -->
      <aside id="sideDrawer" class="side-drawer hidden">
        <div class="drawer-header">
          <h3 id="drawerTitle">Meeting details</h3>
          <button id="closeDrawerBtn" class="icon-btn" type="button" aria-label="Close drawer">&times;</button>
        </div>

        <!-- Module 04: Meeting Details -->
        <div id="drawerInfoPanel" class="drawer-panel hidden">
          <div class="info-block">
            <span class="field-label">Joining info</span>
            <p class="info-url" id="drawerMeetingUrl"></p>
            <button id="drawerCopyLinkBtn" class="btn-secondary btn-sm" type="button">Copy joining link</button>
          </div>
          <div class="info-block">
            <span class="field-label">Meeting code</span>
            <p class="info-code"><?= $safeCode ?></p>
            <p class="muted-note">Share this meeting code with participants so they can join directly from the home page.</p>
          </div>
        </div>

        <!-- Module 05: People -->
        <div id="drawerPeoplePanel" class="drawer-panel hidden">
          <button id="drawerAddOthersBtn" class="btn-secondary btn-sm full-width" type="button">Add others (Copy link)</button>
          <input id="peopleSearchInput" type="text" class="text-input" placeholder="Search for people" />
          <div class="people-section-title">
            <span>In call</span>
            <span id="participantCountBadge" class="count-badge">1</span>
          </div>
          <ul id="participantsList" class="participants-list"></ul>
        </div>

        <!-- Module 06: In-call Chat -->
        <div id="drawerChatPanel" class="drawer-panel hidden chat-panel">
          <div id="chatMessagesList" class="chat-messages">
            <div id="chatEmptyState" class="empty-state">No messages yet. Say hello!</div>
          </div>
          <div class="quick-emojis">
            <button class="emoji-quick-btn" type="button" data-emoji="👍">👍</button>
            <button class="emoji-quick-btn" type="button" data-emoji="👏">👏</button>
            <button class="emoji-quick-btn" type="button" data-emoji="❤️">❤️</button>
            <button class="emoji-quick-btn" type="button" data-emoji="🎉">🎉</button>
            <button class="emoji-quick-btn" type="button" data-emoji="😂">😂</button>
            <button class="emoji-quick-btn" type="button" data-emoji="👋">👋</button>
          </div>
          <form id="chatForm" class="chat-input-row">
            <input id="chatInput" type="text" class="text-input" placeholder="Send a message to everyone" autocomplete="off" />
            <button id="chatSendBtn" class="btn-primary btn-sm" type="submit">Send</button>
          </form>
        </div>
      </aside>
    </div>

    <!-- Reaction Popup -->
    <div id="reactionPopup" class="reaction-popup hidden">
      <button class="reaction-choice" type="button" data-emoji="❤️" data-label="Love">❤️</button>
      <button class="reaction-choice" type="button" data-emoji="👍" data-label="Thumbs up">👍</button>
      <button class="reaction-choice" type="button" data-emoji="🎉" data-label="Celebrate">🎉</button>
      <button class="reaction-choice" type="button" data-emoji="👏" data-label="Applause">👏</button>
      <button class="reaction-choice" type="button" data-emoji="😂" data-label="Laugh">😂</button>
      <button class="reaction-choice" type="button" data-emoji="😮" data-label="Surprised">😮</button>
      <button class="reaction-choice" type="button" data-emoji="😢" data-label="Sad">😢</button>
      <button class="reaction-choice" type="button" data-emoji="🤔" data-label="Thinking">🤔</button>
      <button class="reaction-choice" type="button" data-emoji="👎" data-label="Thumbs down">👎</button>
    </div>

    <!-- Bottom Meeting Control Bar -->
    <footer class="bottom-bar">
      <div class="bar-left">
        <span class="bar-code"><?= $safeCode ?></span>
      </div>

      <div class="bar-center">
        <button id="btnToggleMic" class="ctrl-btn active" type="button" title="Microphone (Ctrl + D)">Mic</button>
        <button id="btnToggleCam" class="ctrl-btn active" type="button" title="Camera (Ctrl + E)">Cam</button>
        <button id="btnToggleCaptions" class="ctrl-btn" type="button" title="Live captions (C)">CC</button>
        <button id="btnReactions" class="ctrl-btn" type="button" title="Send a reaction">React</button>
        <button id="btnScreenShare" class="ctrl-btn" type="button" title="Share screen">Share</button>
        <button id="btnRaiseHand" class="ctrl-btn" type="button" title="Raise hand">Hand</button>
        <button id="btnRecord" class="ctrl-btn" type="button" title="Record meeting">Record</button>
        <button id="btnRoomSettings" class="ctrl-btn" type="button" title="Settings">Settings</button>
        <button id="btnLeaveCall" class="ctrl-btn leave-btn" type="button" title="Leave call">Leave</button>
      </div>

      <div class="bar-right">
        <button id="btnDrawerInfo" class="icon-btn" type="button" title="Meeting details">Info</button>
        <button id="btnDrawerPeople" class="icon-btn" type="button" title="People">
          <span>People</span>
          <span id="barPeopleCount" class="mini-count">1</span>
        </button>
        <button id="btnDrawerChat" class="icon-btn" type="button" title="In-call messages">
          <span>Chat</span>
          <span id="unreadChatBadge" class="unread-badge hidden">0</span>
        </button>
      </div>
    </footer>
  </section>

  <!-- MODULE 07: MEETING EXIT SCREEN -->
  <section id="exitScreen" class="exit-screen hidden">
    <div class="exit-card">
      <h1>You left the meeting</h1>
      <div class="exit-actions">
        <button id="rejoinBtn" class="btn-primary" type="button">Rejoin</button>
        <a href="index.php" class="btn-secondary">Return to home screen</a>
      </div>

      <div class="feedback-box">
        <p>Rate audio and video quality</p>
        <div id="starRatingRow" class="star-row">
          <button class="star-btn" type="button" data-rating="1" title="Very Poor">&#9733;</button>
          <button class="star-btn" type="button" data-rating="2" title="Poor">&#9733;</button>
          <button class="star-btn" type="button" data-rating="3" title="Average">&#9733;</button>
          <button class="star-btn" type="button" data-rating="4" title="Good">&#9733;</button>
          <button class="star-btn" type="button" data-rating="5" title="Excellent">&#9733;</button>
        </div>
        <p id="feedbackThanks" class="feedback-thanks hidden">Thank you for your feedback!</p>
      </div>

      <p class="countdown-text">Returning to home screen in <strong id="exitCountdown">60</strong>s...</p>
    </div>
  </section>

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
  <script src="assets/js/signaling.js"></script>
  <script src="assets/js/webrtc.js"></script>
  <script>
    (function () {
      const body = document.body;
      const roomCode = body.dataset.roomCode;
      const localId = 'p_' + Math.random().toString(36).slice(2, 10);
      const nameKey = 'meet_display_name';
      let displayName = localStorage.getItem(nameKey) || 'Google User';

      const lobbyScreen = document.getElementById('lobbyScreen');
      const conferenceScreen = document.getElementById('conferenceScreen');
      const exitScreen = document.getElementById('exitScreen');

      const lobbyVideo = document.getElementById('lobbyVideoPreview');
      const lobbyCamOff = document.getElementById('lobbyCameraOffOverlay');
      const lobbyInitials = document.getElementById('lobbyInitials');
      const lobbyNameInput = document.getElementById('lobbyNameInput');
      const lobbyMicBtn = document.getElementById('lobbyMicToggle');
      const lobbyCamBtn = document.getElementById('lobbyCamToggle');

      lobbyNameInput.value = displayName;
      lobbyInitials.textContent = (displayName[0] || 'G').toUpperCase();

      let micEnabled = true;
      let camEnabled = true;
      let handRaised = false;
      let activeDrawer = null;
      let pinnedTileId = null;
      let unreadChat = 0;
      let latestParticipants = {};
      let exitTimer = null;

      let signaling = null;
      let webrtc = null;

      const settingsModal = new MeetSettingsModal({
        onDeviceChange: async (kind, deviceId) => {
          if (!webrtc) return;
          if (kind === 'audioinput') await webrtc.switchMicrophone(deviceId);
          if (kind === 'videoinput') await webrtc.switchCamera(deviceId);
          if (kind === 'audiooutput') {
            document.querySelectorAll('video, audio').forEach((el) => {
              if (typeof el.setSinkId === 'function' && deviceId) {
                el.setSinkId(deviceId).catch(() => {});
              }
            });
          }
        },
      });

      document.getElementById('lobbySettingsBtn').addEventListener('click', () => settingsModal.open('audio'));
      document.getElementById('btnRoomSettings').addEventListener('click', () => settingsModal.open('audio'));

      async function prepareLobbyPreview() {
        try {
          const stream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true });
          lobbyVideo.srcObject = stream;
          window.__lobbyStream = stream;
        } catch (err) {
          lobbyCamOff.classList.remove('hidden');
        }
      }
      prepareLobbyPreview();

      lobbyMicBtn.addEventListener('click', () => {
        micEnabled = !micEnabled;
        lobbyMicBtn.classList.toggle('active', micEnabled);
        lobbyMicBtn.textContent = micEnabled ? 'Mic' : 'Mic Off';
        if (window.__lobbyStream) {
          window.__lobbyStream.getAudioTracks().forEach((t) => (t.enabled = micEnabled));
        }
      });

      lobbyCamBtn.addEventListener('click', () => {
        camEnabled = !camEnabled;
        lobbyCamBtn.classList.toggle('active', camEnabled);
        lobbyCamBtn.textContent = camEnabled ? 'Cam' : 'Cam Off';
        lobbyCamOff.classList.toggle('hidden', camEnabled);
        if (window.__lobbyStream) {
          window.__lobbyStream.getVideoTracks().forEach((t) => (t.enabled = camEnabled));
        }
      });

      function playChatDing() {
        try {
          const AudioCtx = window.AudioContext || window.webkitAudioContext;
          const ctx = new AudioCtx();
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.frequency.value = 660;
          gain.gain.setValueAtTime(0.08, ctx.currentTime);
          gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.15);
          osc.connect(gain);
          gain.connect(ctx.destination);
          osc.start();
          osc.stop(ctx.currentTime + 0.15);
          setTimeout(() => ctx.close().catch(() => {}), 250);
        } catch (e) {}
      }

      function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
      }

      function renderGridLayout() {
        const grid = document.getElementById('videoGrid');
        const tiles = Array.from(grid.children);
        const count = Math.max(1, tiles.length);
        grid.className = 'video-grid';
        if (pinnedTileId) {
          grid.classList.add('has-pinned');
          tiles.forEach((t) => t.classList.toggle('pinned', t.dataset.pid === pinnedTileId));
        } else {
          tiles.forEach((t) => t.classList.remove('pinned'));
          const cls = count === 1 ? 'grid-1' : count === 2 ? 'grid-2' : count <= 4 ? 'grid-4' : 'grid-6';
          grid.classList.add(cls);
        }
      }

      function createOrUpdateTile(pid, name, stream, isLocal, meta = {}) {
        const grid = document.getElementById('videoGrid');
        let tile = grid.querySelector(`[data-pid="${pid}"]`);
        const initial = (name.trim()[0] || 'U').toUpperCase();

        if (!tile) {
          tile = document.createElement('div');
          tile.className = 'video-tile';
          tile.dataset.pid = pid;

          const video = document.createElement('video');
          video.autoplay = true;
          video.playsinline = true;
          video.muted = Boolean(isLocal);
          tile.appendChild(video);

          const placeholder = document.createElement('div');
          placeholder.className = 'tile-avatar-overlay';
          placeholder.innerHTML = `<div class="tile-avatar">${escapeHtml(initial)}</div>`;
          tile.appendChild(placeholder);

          const footer = document.createElement('div');
          footer.className = 'tile-footer';
          footer.innerHTML = `<span class="tile-name">${escapeHtml(name)}${isLocal ? ' (You)' : ''}</span><span class="tile-badges"></span>`;
          tile.appendChild(footer);

          const actions = document.createElement('div');
          actions.className = 'tile-actions';

          const pinBtn = document.createElement('button');
          pinBtn.type = 'button';
          pinBtn.className = 'tile-act-btn';
          pinBtn.textContent = 'Pin';
          pinBtn.addEventListener('click', () => {
            pinnedTileId = pinnedTileId === pid ? null : pid;
            renderGridLayout();
          });

          const pipBtn = document.createElement('button');
          pipBtn.type = 'button';
          pipBtn.className = 'tile-act-btn';
          pipBtn.textContent = 'PiP';
          pipBtn.addEventListener('click', async () => {
            if (document.pictureInPictureElement) {
              await document.exitPictureInPicture().catch(() => {});
            } else if (video.requestPictureInPicture) {
              await video.requestPictureInPicture().catch(() => {});
            }
          });

          const fsBtn = document.createElement('button');
          fsBtn.type = 'button';
          fsBtn.className = 'tile-act-btn';
          fsBtn.textContent = 'Full';
          fsBtn.addEventListener('click', () => {
            if (document.fullscreenElement === tile) {
              document.exitFullscreen().catch(() => {});
            } else if (tile.requestFullscreen) {
              tile.requestFullscreen().catch(() => {});
            }
          });

          actions.append(pinBtn, pipBtn, fsBtn);
          tile.appendChild(actions);
          grid.appendChild(tile);
        }

        const videoEl = tile.querySelector('video');
        if (stream && videoEl.srcObject !== stream) {
          videoEl.srcObject = stream;
        }

        const nameEl = tile.querySelector('.tile-name');
        if (nameEl) {
          nameEl.textContent = `${name}${isLocal ? ' (You)' : ''}`;
        }

        const camOn = meta.videoEnabled !== undefined ? Boolean(meta.videoEnabled) : true;
        const micOn = meta.audioEnabled !== undefined ? Boolean(meta.audioEnabled) : true;
        const raised = Boolean(meta.handRaised);
        const sharing = Boolean(meta.screenSharing);

        const overlay = tile.querySelector('.tile-avatar-overlay');
        if (overlay) {
          overlay.classList.toggle('hidden', camOn || sharing);
        }

        const badgesEl = tile.querySelector('.tile-badges');
        if (badgesEl) {
          const badges = [];
          if (raised) badges.push('✋');
          if (sharing) badges.push('🖥️');
          badges.push(micOn ? '🎙️' : '🔇');
          badgesEl.textContent = badges.join(' ');
        }

        renderGridLayout();
      }

      function removeTile(pid) {
        const grid = document.getElementById('videoGrid');
        const tile = grid.querySelector(`[data-pid="${pid}"]`);
        if (tile) {
          if (pinnedTileId === pid) pinnedTileId = null;
          tile.remove();
          renderGridLayout();
        }
      }

      function renderParticipantsDrawer() {
        const filter = (document.getElementById('peopleSearchInput').value || '').toLowerCase().trim();
        const listEl = document.getElementById('participantsList');
        const entries = Object.values(latestParticipants);
        const totalCount = entries.length || 1;
        document.getElementById('participantCountBadge').textContent = String(totalCount);
        document.getElementById('barPeopleCount').textContent = String(totalCount);

        listEl.innerHTML = '';
        entries
          .filter((p) => !filter || (p.name || '').toLowerCase().includes(filter))
          .forEach((p) => {
            const li = document.createElement('li');
            li.className = 'participant-item';
            const initial = ((p.name || 'U')[0] || 'U').toUpperCase();
            li.innerHTML = `
              <div class="p-avatar">${escapeHtml(initial)}</div>
              <div class="p-info">
                <span class="p-name">${escapeHtml(p.name || 'Participant')}${p.id === localId ? ' (You)' : ''}</span>
              </div>
              <div class="p-status">
                ${p.handRaised ? '<span class="p-hand">✋</span>' : ''}
                <span>${p.audioEnabled === false ? '🔇' : '🎙️'}</span>
              </div>
            `;
            listEl.appendChild(li);
          });
      }

      function spawnFloatingReaction(emoji, senderName) {
        const layer = document.getElementById('reactionsLayer');
        const el = document.createElement('div');
        el.className = 'floating-reaction';
        el.style.left = `${15 + Math.random() * 70}%`;
        el.innerHTML = `<span class="reaction-emoji">${escapeHtml(emoji)}</span><span class="reaction-sender">${escapeHtml(senderName)}</span>`;
        layer.appendChild(el);
        setTimeout(() => el.remove(), 2600);
      }

      function appendChatMessage(senderName, text, timestampSec, isSelf) {
        const list = document.getElementById('chatMessagesList');
        const empty = document.getElementById('chatEmptyState');
        if (empty) empty.remove();

        const timeStr = new Date((timestampSec || Math.floor(Date.now() / 1000)) * 1000)
          .toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

        const item = document.createElement('div');
        item.className = `chat-msg ${isSelf ? 'self' : 'remote'}`;
        item.innerHTML = `
          <div class="chat-meta"><strong>${escapeHtml(senderName)}</strong> <span>${escapeHtml(timeStr)}</span></div>
          <div class="chat-bubble">${escapeHtml(text)}</div>
        `;
        list.appendChild(item);
        list.scrollTop = list.scrollHeight;

        if (!isSelf && activeDrawer !== 'chat') {
          unreadChat += 1;
          const badge = document.getElementById('unreadChatBadge');
          badge.textContent = String(unreadChat);
          badge.classList.remove('hidden');
          playChatDing();
        }
      }

      async function enterConference(startScreenShare = false) {
        displayName = (lobbyNameInput.value || '').trim() || 'Google User';
        localStorage.setItem(nameKey, displayName);

        if (window.__lobbyStream) {
          window.__lobbyStream.getTracks().forEach((t) => t.stop());
          window.__lobbyStream = null;
        }

        lobbyScreen.classList.add('hidden');
        exitScreen.classList.add('hidden');
        conferenceScreen.classList.remove('hidden');

        document.getElementById('drawerMeetingUrl').textContent = window.location.href;

        signaling = new MeetSignaling({
          roomCode,
          participantId: localId,
          name: displayName,
          onSignal: (sig) => webrtc && webrtc.handleSignal(sig),
          onParticipantsUpdate: (parts) => {
            latestParticipants = parts || {};
            if (!latestParticipants[localId]) {
              latestParticipants[localId] = {
                id: localId,
                name: displayName,
                audioEnabled: micEnabled,
                videoEnabled: camEnabled,
                screenSharing: webrtc ? webrtc.isScreenSharing : false,
                handRaised,
              };
            }
            webrtc && webrtc.syncParticipants(latestParticipants);
            Object.values(latestParticipants).forEach((p) => {
              if (p.id !== localId) {
                const peerObj = webrtc && webrtc.peers.get(p.id);
                createOrUpdateTile(p.id, p.name || 'Participant', peerObj ? peerObj.stream : null, false, p);
              } else {
                createOrUpdateTile(localId, displayName, webrtc ? webrtc.localStream : null, true, {
                  audioEnabled: micEnabled,
                  videoEnabled: camEnabled,
                  handRaised,
                  screenSharing: webrtc ? webrtc.isScreenSharing : false,
                });
              }
            });
            renderParticipantsDrawer();
          },
          onEvent: (ev) => {
            if (ev.type === 'chat' && ev.senderId !== localId) {
              appendChatMessage(ev.senderName, ev.payload?.text || '', ev.timestamp, false);
            } else if (ev.type === 'reaction') {
              spawnFloatingReaction(ev.payload?.emoji || '👍', ev.senderName);
            } else if (ev.type === 'caption' && ev.senderId !== localId) {
              const capBox = document.getElementById('captionsOverlay');
              capBox.classList.remove('hidden');
              document.getElementById('captionSpeaker').textContent = ev.senderName + ': ';
              document.getElementById('captionText').textContent = ev.payload?.text || '';
            }
          },
        });

        webrtc = new MeetWebRTC({
          localId,
          signaling,
          onRemoteStream: (remoteId, stream) => {
            const p = latestParticipants[remoteId] || { name: 'Participant' };
            createOrUpdateTile(remoteId, p.name, stream, false, p);
          },
          onRemoteLeave: (remoteId) => removeTile(remoteId),
          onActiveSpeaker: (speakerId) => {
            document.querySelectorAll('.video-tile').forEach((tile) => {
              tile.classList.toggle('active-speaker', tile.dataset.pid === speakerId);
            });
          },
        });

        webrtc.onCaption = (text) => {
          const capBox = document.getElementById('captionsOverlay');
          capBox.classList.remove('hidden');
          document.getElementById('captionSpeaker').textContent = displayName + ': ';
          document.getElementById('captionText').textContent = text;
        };

        webrtc.onRecordingStop = () => {
          const recBtn = document.getElementById('btnRecord');
          const badge = document.getElementById('recordingBadge');
          recBtn.classList.remove('recording-active');
          recBtn.textContent = 'Record';
          badge.classList.add('hidden');
        };

        await webrtc.initLocalMedia({
          audio: micEnabled,
          video: camEnabled,
          audioDeviceId: settingsModal.selectedMicId,
          videoDeviceId: settingsModal.selectedCameraId,
        });
        webrtc.setAudioEnabled(micEnabled);
        webrtc.setVideoEnabled(camEnabled);

        createOrUpdateTile(localId, displayName, webrtc.localStream, true, {
          audioEnabled: micEnabled,
          videoEnabled: camEnabled,
          handRaised,
          screenSharing: false,
        });

        await signaling.join({
          audioEnabled: micEnabled,
          videoEnabled: camEnabled,
          screenSharing: false,
          handRaised: false,
        });

        if (startScreenShare) {
          await toggleScreenShare();
        }
      }

      document.getElementById('joinNowBtn').addEventListener('click', () => enterConference(false));
      document.getElementById('presentNowBtn').addEventListener('click', () => enterConference(true));

      // Control Bar Actions
      const btnMic = document.getElementById('btnToggleMic');
      const btnCam = document.getElementById('btnToggleCam');
      const btnCaptions = document.getElementById('btnToggleCaptions');
      const btnReactions = document.getElementById('btnReactions');
      const reactionPopup = document.getElementById('reactionPopup');
      const btnShare = document.getElementById('btnScreenShare');
      const btnHand = document.getElementById('btnRaiseHand');
      const btnRecord = document.getElementById('btnRecord');
      const btnLeave = document.getElementById('btnLeaveCall');

      function toggleMic() {
        micEnabled = !micEnabled;
        btnMic.classList.toggle('active', micEnabled);
        btnMic.textContent = micEnabled ? 'Mic' : 'Muted';
        if (webrtc) webrtc.setAudioEnabled(micEnabled);
        createOrUpdateTile(localId, displayName, webrtc ? webrtc.localStream : null, true, {
          audioEnabled: micEnabled,
          videoEnabled: camEnabled,
          handRaised,
          screenSharing: webrtc ? webrtc.isScreenSharing : false,
        });
      }

      function toggleCam() {
        camEnabled = !camEnabled;
        btnCam.classList.toggle('active', camEnabled);
        btnCam.textContent = camEnabled ? 'Cam' : 'Cam Off';
        if (webrtc) webrtc.setVideoEnabled(camEnabled);
        createOrUpdateTile(localId, displayName, webrtc ? webrtc.localStream : null, true, {
          audioEnabled: micEnabled,
          videoEnabled: camEnabled,
          handRaised,
          screenSharing: webrtc ? webrtc.isScreenSharing : false,
        });
      }

      function toggleCaptions() {
        if (!webrtc) return;
        const nextState = !webrtc.isTranscribing;
        const started = webrtc.toggleCaptions(nextState);
        btnCaptions.classList.toggle('active', started);
        document.getElementById('captionsOverlay').classList.toggle('hidden', !started);
      }

      async function toggleScreenShare() {
        if (!webrtc) return;
        if (!webrtc.isScreenSharing) {
          try {
            await webrtc.startScreenShare();
            btnShare.classList.add('active');
            btnShare.textContent = 'Stop Share';
          } catch (e) {
            console.warn('Screen share cancelled:', e);
          }
        } else {
          await webrtc.stopScreenShare();
          btnShare.classList.remove('active');
          btnShare.textContent = 'Share';
        }
        createOrUpdateTile(localId, displayName, webrtc.localStream, true, {
          audioEnabled: micEnabled,
          videoEnabled: camEnabled,
          handRaised,
          screenSharing: webrtc.isScreenSharing,
        });
      }

      btnMic.addEventListener('click', toggleMic);
      btnCam.addEventListener('click', toggleCam);
      btnCaptions.addEventListener('click', toggleCaptions);
      btnShare.addEventListener('click', toggleScreenShare);

      btnReactions.addEventListener('click', (e) => {
        e.stopPropagation();
        reactionPopup.classList.toggle('hidden');
      });
      document.addEventListener('click', () => reactionPopup.classList.add('hidden'));
      reactionPopup.addEventListener('click', (e) => e.stopPropagation());

      document.querySelectorAll('.reaction-choice').forEach((btn) => {
        btn.addEventListener('click', async () => {
          const emoji = btn.dataset.emoji;
          const label = btn.dataset.label;
          spawnFloatingReaction(emoji, displayName);
          if (signaling) await signaling.sendReaction(emoji, label);
          reactionPopup.classList.add('hidden');
        });
      });

      btnHand.addEventListener('click', async () => {
        handRaised = !handRaised;
        btnHand.classList.toggle('active', handRaised);
        if (signaling) await signaling.sendHandRaise(handRaised);
        createOrUpdateTile(localId, displayName, webrtc ? webrtc.localStream : null, true, {
          audioEnabled: micEnabled,
          videoEnabled: camEnabled,
          handRaised,
          screenSharing: webrtc ? webrtc.isScreenSharing : false,
        });
        renderParticipantsDrawer();
      });

      btnRecord.addEventListener('click', () => {
        if (!webrtc) return;
        if (!webrtc.isRecording) {
          if (webrtc.startRecording()) {
            btnRecord.classList.add('recording-active');
            btnRecord.textContent = 'Stop Rec';
            document.getElementById('recordingBadge').classList.remove('hidden');
          }
        } else {
          webrtc.stopRecording();
        }
      });

      // Drawers
      const sideDrawer = document.getElementById('sideDrawer');
      const drawerTitle = document.getElementById('drawerTitle');
      const infoPanel = document.getElementById('drawerInfoPanel');
      const peoplePanel = document.getElementById('drawerPeoplePanel');
      const chatPanel = document.getElementById('drawerChatPanel');

      function openDrawer(name) {
        if (activeDrawer === name) {
          sideDrawer.classList.add('hidden');
          activeDrawer = null;
          return;
        }
        activeDrawer = name;
        sideDrawer.classList.remove('hidden');
        infoPanel.classList.add('hidden');
        peoplePanel.classList.add('hidden');
        chatPanel.classList.add('hidden');

        if (name === 'info') {
          drawerTitle.textContent = 'Meeting details';
          infoPanel.classList.remove('hidden');
        } else if (name === 'people') {
          drawerTitle.textContent = 'People';
          peoplePanel.classList.remove('hidden');
          renderParticipantsDrawer();
        } else if (name === 'chat') {
          drawerTitle.textContent = 'In-call messages';
          chatPanel.classList.remove('hidden');
          unreadChat = 0;
          const badge = document.getElementById('unreadChatBadge');
          badge.textContent = '0';
          badge.classList.add('hidden');
        }
      }

      document.getElementById('btnDrawerInfo').addEventListener('click', () => openDrawer('info'));
      document.getElementById('btnDrawerPeople').addEventListener('click', () => openDrawer('people'));
      document.getElementById('btnDrawerChat').addEventListener('click', () => openDrawer('chat'));
      document.getElementById('closeDrawerBtn').addEventListener('click', () => {
        sideDrawer.classList.add('hidden');
        activeDrawer = null;
      });

      const copyMeetingUrl = async () => {
        try {
          await navigator.clipboard.writeText(window.location.href);
        } catch (e) {}
      };
      document.getElementById('drawerCopyLinkBtn').addEventListener('click', copyMeetingUrl);
      document.getElementById('drawerAddOthersBtn').addEventListener('click', copyMeetingUrl);
      document.getElementById('peopleSearchInput').addEventListener('input', renderParticipantsDrawer);

      // Chat send
      const chatForm = document.getElementById('chatForm');
      const chatInput = document.getElementById('chatInput');
      chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = chatInput.value.trim();
        if (!text || !signaling) return;
        chatInput.value = '';
        appendChatMessage(displayName, text, Math.floor(Date.now() / 1000), true);
        await signaling.sendChat(text);
      });

      document.querySelectorAll('.emoji-quick-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
          chatInput.value += btn.dataset.emoji;
          chatInput.focus();
        });
      });

      // Keyboard shortcuts
      document.addEventListener('keydown', (e) => {
        if (conferenceScreen.classList.contains('hidden')) return;
        const tag = (e.target && e.target.tagName) || '';
        const isTyping = tag === 'INPUT' || tag === 'TEXTAREA';

        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'd') {
          e.preventDefault();
          toggleMic();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'e') {
          e.preventDefault();
          toggleCam();
        } else if (!isTyping && !e.ctrlKey && !e.metaKey && e.key.toLowerCase() === 'c') {
          e.preventDefault();
          toggleCaptions();
        }
      });

      // Exit screen & Leave flow
      function startExitCountdown() {
        let secs = 60;
        const countEl = document.getElementById('exitCountdown');
        countEl.textContent = String(secs);
        if (exitTimer) clearInterval(exitTimer);
        exitTimer = window.setInterval(() => {
          secs -= 1;
          countEl.textContent = String(secs);
          if (secs <= 0) {
            clearInterval(exitTimer);
            window.location.href = 'index.php';
          }
        }, 1000);
      }

      async function leaveConference() {
        if (webrtc) {
          webrtc.cleanupAll();
          webrtc = null;
        }
        if (signaling) {
          await signaling.leave();
          signaling = null;
        }
        document.getElementById('videoGrid').innerHTML = '';
        conferenceScreen.classList.add('hidden');
        exitScreen.classList.remove('hidden');
        startExitCountdown();
      }

      btnLeave.addEventListener('click', leaveConference);
      window.addEventListener('beforeunload', () => {
        if (webrtc) webrtc.cleanupAll();
        if (signaling && signaling.isPolling) {
          navigator.sendBeacon('api/signal.php', JSON.stringify({
            action: 'leave',
            roomCode,
            participantId: localId,
          }));
        }
      });

      document.getElementById('rejoinBtn').addEventListener('click', async () => {
        if (exitTimer) clearInterval(exitTimer);
        exitScreen.classList.add('hidden');
        lobbyScreen.classList.remove('hidden');
        await prepareLobbyPreview();
      });

      document.querySelectorAll('.star-btn').forEach((star) => {
        star.addEventListener('click', () => {
          const val = Number(star.dataset.rating);
          document.querySelectorAll('.star-btn').forEach((s) => {
            s.classList.toggle('selected', Number(s.dataset.rating) <= val);
          });
          document.getElementById('feedbackThanks').classList.remove('hidden');
        });
      });
    })();
  </script>
</body>
</html>