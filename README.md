# Google Meet – WebRTC Video Conferencing Web Application

A lightweight, peer-to-peer (P2P) video conferencing web application built with **PHP 8+**, **Vanilla JavaScript**, **WebRTC**, and **JSON file-based storage**—requiring no database, Node.js server, or external video SDKs.

---

## Features

- **Home & Meeting Launcher (`index.php`):**
  - Generate unique `xxx-xxxx-xxx` meeting codes for later or start instant meetings.
  - Auto-formatting code input (`xxx-xxxx-xxx`) and direct meeting URL joining.
  - Persistent display name saved in browser `LocalStorage` (defaults to `Google User`).
  - Promotional info carousel with auto-rotation, hover-pause, and slide controls.
- **Pre-Join Lobby (`room.php`):**
  - Live webcam preview, camera/mic toggles, display name entry, **Join now**, and **Present now** (enters directly into screen sharing).
- **Real-Time WebRTC Conference Room:**
  - P2P mesh video and audio via `RTCPeerConnection` with Google STUN servers and Polite Peer offer-collision handling.
  - Dynamic responsive video grid with **Active Speaker** detection (Web Audio API `AnalyserNode`), tile pinning, Picture-in-Picture (PiP), and Fullscreen support.
  - Live screen sharing (`getDisplayMedia()`) with automatic camera restoration when sharing ends.
  - Local WebM meeting recording (`MediaRecorder` API) with `REC` indicator and automatic file download.
  - Live speech-to-text captions (`SpeechRecognition` API) broadcast to all participants.
  - Floating animated emoji reactions, hand raising, in-call group chat with unread badges, and searchable participant roster.
- **Audio, Video & General Settings Modal:**
  - Hot-swap microphones, speakers, and cameras mid-call with live audio level metering and speaker tone testing.
- **Post-Meeting Exit Screen:**
  - Automatic track/peer cleanup, 5-star call quality feedback, rejoin button, and a 60-second auto-return countdown.

---

## Project Structure

```text
GoogleMeet/
├── index.php               # Landing page, meeting generator, join bar, settings modal
├── room.php                # Pre-join lobby, active video grid, drawers, exit screen
├── api/
│   ├── room.php            # Meeting code creation & room validation API
│   └── signal.php          # HTTP polling heartbeat, WebRTC SDP/ICE relay & event sync
├── assets/
│   ├── css/
│   │   └── style.css       # Dark theme UI, responsive grid, drawers & modals
│   └── js/
│       ├── app.js          # Home page UI logic, carousel & profile state
│       ├── settings.js     # Device enumeration, mic meter, speaker test & camera preview
│       ├── signaling.js    # 750ms HTTP polling client with event deduplication
│       └── webrtc.js       # Mesh RTCPeerConnection manager, screen share, recording & captions
└── data/
    └── rooms/              # Runtime JSON storage for active meeting rooms ([code].json)
```

---

## Requirements

- **PHP:** 8.0 or higher (with `json` extension enabled)
- **Web Server:** Apache (XAMPP on Windows/macOS/Linux, or cPanel shared hosting)
- **Browser:** Modern Chromium-based browser (Chrome, Edge), Firefox, or Safari with WebRTC support
- **Secure Context:** `http://localhost` for local development, or **HTTPS** for remote/online deployment (required by browsers for `getUserMedia()` and `getDisplayMedia()`)

---

## Local Setup (XAMPP)

1. Copy the `GoogleMeet` folder into your XAMPP `htdocs` directory:
   ```text
   C:\xampp\htdocs\GoogleMeet\
   ```
2. Ensure the `data/rooms/` directory exists and is writable by PHP.
3. Open the **XAMPP Control Panel** and start **Apache**.
4. Open your browser and navigate to:
   ```text
   http://localhost/GoogleMeet/
   ```
5. To test a multi-participant call locally, start an instant meeting in one browser window and open the copied `room.php?code=xxx-xxxx-xxx` link in a second browser window or Incognito/Private profile.

---

## Online Deployment (cPanel / Shared Hosting)

1. Upload the project files to your domain's `public_html/` (or a subdirectory) via File Manager or FTP.
2. Verify that `data/rooms/` has writable permissions (`0755` or `0775`).
3. Enable **SSL/TLS (HTTPS)** on your domain so browsers allow camera, microphone, and screen-sharing access.

---

## Keyboard Shortcuts

| Shortcut | Action |
| :--- | :--- |
| `Ctrl + D` (or `Cmd + D`) | Mute / unmute microphone |
| `Ctrl + E` (or `Cmd + E`) | Turn camera on / off |
| `C` | Toggle live speech captions |

---

## Architecture Notes

- **Signaling:** Uses lock-safe JSON file storage (`flock($fp, LOCK_EX)`) paired with a `750ms` HTTP polling loop in `MeetSignaling`. Participants inactive for more than `15 seconds` are automatically pruned during polling.
- **NAT Traversal:** Configured with public Google STUN servers (`stun.l.google.com:19302`). For connections across restrictive corporate firewalls or symmetric NATs, add a TURN server entry to `rtcConfig.iceServers` inside `assets/js/webrtc.js`.