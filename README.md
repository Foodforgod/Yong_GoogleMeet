# Google Meet – WebRTC Video Conferencing Web Application

A complete, peer-to-peer (P2P) browser video conferencing platform built with **PHP 8+**, **Vanilla JavaScript**, **WebRTC**, and **JSON file-based storage**. Designed to run out-of-the-box on **XAMPP** and **cPanel shared hosting** with zero external frameworks, databases, or third-party meeting SDKs.

---

## Table of Contents

1. [Key Features](#key-features)
2. [System Architecture & Signaling Flow](#system-architecture--signaling-flow)
3. [Project Directory Structure](#project-directory-structure)
4. [Installation & Local Setup (XAMPP)](#installation--local-setup-xampp)
5. [Production Deployment (cPanel / HTTPS)](#production-deployment-cpanel--https)
6. [API Reference](#api-reference)
7. [Keyboard Shortcuts](#keyboard-shortcuts)
8. [Troubleshooting](#troubleshooting)

---

## Key Features
<img width="1917" height="1081" alt="image" src="https://github.com/user-attachments/assets/99b0801e-ac75-4bd1-bb08-5b8502666290" />

### Home & Meeting Launcher (`index.php`)
* **Instant & Scheduled Rooms:** Generate unique `xxx-xxxx-xxx` meeting codes for later or launch an instant meeting in one click.
* **Smart Join Bar:** Automatically formats typed codes into `xxx-xxxx-xxx` and parses full pasted meeting URLs.
* **Persistent Profile:** Saves custom display names in browser `LocalStorage` (`meet_display_name`, defaulting to `Google User`).
* **Interactive Carousel:** Auto-rotating feature showcase with hover-pause, navigation arrows, and dot indicators.
<img width="1917" height="1087" alt="image" src="https://github.com/user-attachments/assets/41ccc80f-a6d2-4730-843f-b6288a61ab6e" />

### Pre-Join Lobby (`room.php`)
* **Hardware Check:** Live local camera preview with instant microphone and camera toggles prior to joining.
* **Direct Screen Presentation:** Enter the call with **Join now** or jump straight into screen sharing via **Present now**.

### Real-Time WebRTC Conference Room
* **Mesh P2P Media (`assets/js/webrtc.js`):** Direct browser-to-browser audio/video via `RTCPeerConnection` using Google STUN servers (`stun.l.google.com:19302`) and Polite Peer SDP collision resolution.
* **Dynamic Video Grid:** Responsive multi-participant grid featuring **Active Speaker** detection (`AnalyserNode`), tile pinning, Picture-in-Picture (PiP), and Fullscreen mode.
* **Screen Sharing:** Real-time display/window/tab capture (`getDisplayMedia()`) with hot-swapped video tracks (`RTCRtpSender.replaceTrack`) and automatic webcam restoration.
* **Live Captions & Recording:** Browser-native speech-to-text captions (`SpeechRecognition`) synced across peers, plus local WebM recording (`MediaRecorder`) with automatic file download.
* **In-Call Collaboration:** Animated floating emoji reactions, hand raising, searchable participant list, meeting info drawer, and real-time group chat with unread message counters.
<img width="1070" height="530" alt="image" src="https://github.com/user-attachments/assets/8a068ad1-c4de-407f-a6f0-88e75bbd393f" />

### Device Settings & Post-Meeting Flow
* **Hot-Swappable Devices (`assets/js/settings.js`):** Switch microphones, speakers, and cameras mid-call with live audio input metering and a 440Hz speaker test tone.
* **Exit Screen:** Clean media/peer teardown, 5-star call quality feedback, instant rejoin option, and a 60-second automatic redirect countdown.

---

## System Architecture & Signaling Flow

Because PHP shared hosting does not run persistent WebSocket daemons, peer discovery and WebRTC negotiation use **HTTP Polling (`750ms` interval)** backed by concurrency-safe JSON room files (`flock($fp, LOCK_EX)`).

```text
+-------------------+       POST api/room.php        +-------------------------+
|   Browser Client  | -----------------------------> |   Room Management API   |
|    (index.php)    | <----------------------------- |  Creates [code].json    |
+-------------------+      { code, roomUrl }         +-------------------------+
          |
          v
+-------------------+       POST api/signal.php      +-------------------------+
|  WebRTC Mesh Peer | <============================> |   HTTP Polling Relay    |
|    (room.php)     |   join / heartbeat (750ms)     |  • SDP Offer / Answer   |
+-------------------+   SDP / ICE / chat / events    |  • ICE Candidates       |
          |                                          |  • 15s Stale Pruning    |
          +=========== Direct P2P Media =============+-------------------------+
                  (SRTP Audio/Video via WebRTC)
```

---

## Project Directory Structure

```text
GoogleMeet/
├── index.php               # Landing page, meeting generator, join bar & settings modal
├── room.php                # Pre-join lobby, active video grid, side drawers & exit screen
├── api/
│   ├── room.php            # Generates & validates xxx-xxxx-xxx room JSON files
│   └── signal.php          # Exclusive-locked JSON signaling, heartbeat & event queue
├── assets/
│   ├── css/
│   │   └── style.css       # Google Meet-inspired dark theme (#202124) & responsive grid
│   └── js/
│       ├── app.js          # Home page interactions, clock, carousel & LocalStorage profile
│       ├── settings.js     # MeetSettingsModal (device enumeration, mic meter, test tone)
│       ├── signaling.js    # MeetSignaling (750ms polling loop & event deduplication)
│       └── webrtc.js       # MeetWebRTC (mesh connections, screen share, recording, captions)
└── data/
    └── rooms/              # Runtime storage for active rooms ([meeting-code].json)
```

---

## Installation & Local Setup (XAMPP)

### Prerequisites
* **XAMPP** with **Apache** and **PHP 8.0+**
* A modern browser (Chrome, Edge, Firefox, or Safari)

### Steps
1. Place the `GoogleMeet` folder inside your XAMPP web root:
   ```text
   C:\xampp\htdocs\GoogleMeet\
   ```
2. Verify that `data/rooms/` exists and is writable by Apache/PHP.
3. Open **XAMPP Control Panel** and start **Apache**.
4. Open your browser to:
   ```text
   http://localhost/GoogleMeet/
   ```
5. **Multi-User Local Test:** Click **New Meeting → Start an instant meeting**, copy the `room.php?code=xxx-xxxx-xxx` URL, and open it in a second browser window or Incognito/Private session.

---

## Production Deployment (cPanel / HTTPS)

1. **Upload Files:** Upload the project directory into `public_html/` (or a subdomain folder) via cPanel File Manager or SFTP.
2. **Set Directory Permissions:** Ensure `data/rooms/` has `0755` or `0775` permissions so PHP can create and update `.json` room files.
3. **Protect Room JSON Files (Recommended):** Add a `.htaccess` file inside `data/rooms/` containing `Require all denied` (Apache 2.4+) to block direct public HTTP reads of room JSON files while allowing PHP backend access.
4. **Enable HTTPS:** Browsers restrict `getUserMedia()` and `getDisplayMedia()` to secure origins (`https://` or `localhost`). Install AutoSSL / Let's Encrypt in cPanel before testing remotely.
5. **Cross-Network NAT Traversal (Optional):** The app includes public Google STUN servers. If participants join from behind strict corporate firewalls or symmetric NATs, add a TURN server entry inside `assets/js/webrtc.js`:
   ```javascript
   this.rtcConfig = {
     iceServers: [
       { urls: 'stun:stun.l.google.com:19302' },
       {
         urls: 'turn:your-turn-server.example.com:3478',
         username: 'turn_user',
         credential: 'turn_password'
       }
     ]
   };
   ```

---

## API Reference

### `api/room.php`
| Action | Method | Request Payload | Description |
| :--- | :--- | :--- | :--- |
| `create` | `POST` | `?action=create` | Creates a unique `xxx-xxxx-xxx` JSON file and returns `{ success, code, url }`. |
| `validate` | `POST` | `{ "code": "abc-defg-hij" }` | Normalizes a code or URL, initializes the room file if missing, and returns `{ success, valid, code, url }`. |

### `api/signal.php`
All requests expect JSON containing `action`, `roomCode`, and `participantId`.

| Action | Key Fields | Description |
| :--- | :--- | :--- |
| `join` | `name`, `audioEnabled`, `videoEnabled` | Registers participant, creates signal queue, and broadcasts `user_joined`. |
| `heartbeat` | `since`, media & hand flags | Updates `lastSeen`, prunes peers inactive `> 15s`, and returns pending SDP/ICE signals + new events. |
| `signal` | `targetId`, `signalType`, `payload` | Queues WebRTC `offer`, `answer`, or `candidate` messages for `targetId`. |
| `event` | `eventType`, `payload` | Broadcasts `chat`, `reaction`, `hand_raise`, `caption`, or `screen_share` events. |
| `leave` | — | Removes participant and signal queue immediately and broadcasts `user_left`. |

---

## Keyboard Shortcuts

| Shortcut | Action |
| :--- | :--- |
| `Ctrl + D` / `Cmd + D` | Toggle microphone mute |
| `Ctrl + E` / `Cmd + E` | Toggle camera on/off |
| `C` | Toggle live speech captions |

---

## Troubleshooting

* **Camera or Microphone Blocked:** Ensure the site is loaded over `http://localhost` or `https://` and grant browser media permissions in the address bar.
* **Second Window Can't Open Camera on Windows:** Windows locks physical webcams to a single process/profile in some setups. The second session will automatically fall back to audio-only or avatar mode while still receiving video from the first session.
* **No Remote Video Between Peers:** Open browser DevTools (`F12` → **Network**) and verify `api/signal.php` returns `200 OK` JSON responses. Check that `data/rooms/` is writable.
* **Audio Echo During Local Testing:** Mute the speaker output on one browser tab when running two sessions on the same computer.
