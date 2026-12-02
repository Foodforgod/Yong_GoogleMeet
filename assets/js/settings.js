class MeetSettingsModal {
  constructor({ onDeviceChange } = {}) {
    this.onDeviceChange = onDeviceChange || (() => {});
    this.modalEl = document.getElementById('settingsModal');
    this.micSelect = document.getElementById('settingMicSelect');
    this.speakerSelect = document.getElementById('settingSpeakerSelect');
    this.cameraSelect = document.getElementById('settingCameraSelect');
    this.previewVideo = document.getElementById('settingCameraPreview');
    this.micMeterBar = document.getElementById('settingMicLevel');
    this.testSpeakerBtn = document.getElementById('testSpeakerBtn');

    this.selectedMicId = localStorage.getItem('meet_mic_id') || '';
    this.selectedSpeakerId = localStorage.getItem('meet_speaker_id') || '';
    this.selectedCameraId = localStorage.getItem('meet_camera_id') || '';

    this.previewStream = null;
    this.audioCtx = null;
    this.meterRaf = null;

    this.bindEvents();
  }

  bindEvents() {
    if (!this.modalEl) return;

    this.modalEl.querySelectorAll('[data-close-settings]').forEach((btn) => {
      btn.addEventListener('click', () => this.close());
    });

    this.modalEl.querySelectorAll('.settings-tab-btn').forEach((tabBtn) => {
      tabBtn.addEventListener('click', () => {
        const targetTab = tabBtn.dataset.tab;
        this.switchTab(targetTab);
      });
    });

    if (this.micSelect) {
      this.micSelect.addEventListener('change', async () => {
        this.selectedMicId = this.micSelect.value;
        localStorage.setItem('meet_mic_id', this.selectedMicId);
        await this.startMicMeter();
        this.onDeviceChange('audioinput', this.selectedMicId);
      });
    }

    if (this.speakerSelect) {
      this.speakerSelect.addEventListener('change', () => {
        this.selectedSpeakerId = this.speakerSelect.value;
        localStorage.setItem('meet_speaker_id', this.selectedSpeakerId);
        this.onDeviceChange('audiooutput', this.selectedSpeakerId);
      });
    }

    if (this.cameraSelect) {
      this.cameraSelect.addEventListener('change', async () => {
        this.selectedCameraId = this.cameraSelect.value;
        localStorage.setItem('meet_camera_id', this.selectedCameraId);
        await this.startCameraPreview();
        this.onDeviceChange('videoinput', this.selectedCameraId);
      });
    }

    if (this.testSpeakerBtn) {
      this.testSpeakerBtn.addEventListener('click', () => this.playTestTone());
    }
  }

  async open(initialTab = 'audio') {
    if (!this.modalEl) return;
    this.modalEl.classList.add('open');
    this.modalEl.setAttribute('aria-hidden', 'false');
    await this.refreshDevices();
    this.switchTab(initialTab);
  }

  close() {
    if (!this.modalEl) return;
    this.modalEl.classList.remove('open');
    this.modalEl.setAttribute('aria-hidden', 'true');
    this.releaseStreams();
  }

  switchTab(tabName) {
    this.modalEl.querySelectorAll('.settings-tab-btn').forEach((btn) => {
      btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    this.modalEl.querySelectorAll('.settings-panel').forEach((panel) => {
      panel.classList.toggle('active', panel.dataset.panel === tabName);
    });

    if (tabName === 'audio') {
      this.stopCameraPreview();
      this.startMicMeter();
    } else if (tabName === 'video') {
      this.stopMicMeter();
      this.startCameraPreview();
    } else {
      this.releaseStreams();
    }
  }

  async refreshDevices() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
    try {
      // Request temporary permission so labels appear
      const tempStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: true }).catch(() => null);
      if (tempStream) {
        tempStream.getTracks().forEach((t) => t.stop());
      }

      const devices = await navigator.mediaDevices.enumerateDevices();
      const mics = devices.filter((d) => d.kind === 'audioinput');
      const speakers = devices.filter((d) => d.kind === 'audiooutput');
      const cameras = devices.filter((d) => d.kind === 'videoinput');

      this.populateSelect(this.micSelect, mics, this.selectedMicId, 'Microphone');
      this.populateSelect(this.speakerSelect, speakers, this.selectedSpeakerId, 'Speaker');
      this.populateSelect(this.cameraSelect, cameras, this.selectedCameraId, 'Camera');
    } catch (err) {
      console.error('Device enumeration error:', err);
    }
  }

  populateSelect(selectEl, list, currentId, fallbackLabel) {
    if (!selectEl) return;
    selectEl.innerHTML = '';
    list.forEach((dev, idx) => {
      const opt = document.createElement('option');
      opt.value = dev.deviceId;
      opt.textContent = dev.label || `${fallbackLabel} ${idx + 1}`;
      if (dev.deviceId === currentId) {
        opt.selected = true;
      }
      selectEl.appendChild(opt);
    });
  }

  async startMicMeter() {
    this.stopMicMeter();
    try {
      const stream = await navigator.mediaDevices.getUserMedia({
        audio: this.selectedMicId ? { deviceId: { exact: this.selectedMicId } } : true,
        video: false,
      });
      this.micStream = stream;
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      this.audioCtx = new AudioCtx();
      const src = this.audioCtx.createMediaStreamSource(stream);
      const analyser = this.audioCtx.createAnalyser();
      analyser.fftSize = 256;
      src.connect(analyser);
      const data = new Uint8Array(analyser.frequencyBinCount);

      const tick = () => {
        analyser.getByteFrequencyData(data);
        let sum = 0;
        for (let i = 0; i < data.length; i++) sum += data[i];
        const pct = Math.min(100, Math.round((sum / data.length / 128) * 100));
        if (this.micMeterBar) {
          this.micMeterBar.style.width = `${pct}%`;
        }
        this.meterRaf = requestAnimationFrame(tick);
      };
      this.meterRaf = requestAnimationFrame(tick);
    } catch (err) {
      console.warn('Mic meter unavailable:', err);
    }
  }

  stopMicMeter() {
    if (this.meterRaf) {
      cancelAnimationFrame(this.meterRaf);
      this.meterRaf = null;
    }
    if (this.micStream) {
      this.micStream.getTracks().forEach((t) => t.stop());
      this.micStream = null;
    }
    if (this.audioCtx) {
      this.audioCtx.close().catch(() => {});
      this.audioCtx = null;
    }
    if (this.micMeterBar) {
      this.micMeterBar.style.width = '0%';
    }
  }

  async startCameraPreview() {
    this.stopCameraPreview();
    if (!this.previewVideo) return;
    try {
      this.previewStream = await navigator.mediaDevices.getUserMedia({
        video: this.selectedCameraId ? { deviceId: { exact: this.selectedCameraId } } : true,
        audio: false,
      });
      this.previewVideo.srcObject = this.previewStream;
    } catch (err) {
      console.warn('Camera preview error:', err);
    }
  }

  stopCameraPreview() {
    if (this.previewStream) {
      this.previewStream.getTracks().forEach((t) => t.stop());
      this.previewStream = null;
    }
    if (this.previewVideo) {
      this.previewVideo.srcObject = null;
    }
  }

  playTestTone() {
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      const ctx = new AudioCtx();
      const osc = ctx.createOscillator();
      const gain = ctx.createGain();
      osc.type = 'sine';
      osc.frequency.value = 440;
      gain.gain.setValueAtTime(0.15, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.7);
      osc.connect(gain);
      gain.connect(ctx.destination);
      if (this.selectedSpeakerId && typeof ctx.setSinkId === 'function') {
        ctx.setSinkId(this.selectedSpeakerId).catch(() => {});
      }
      osc.start();
      osc.stop(ctx.currentTime + 0.7);
      setTimeout(() => ctx.close().catch(() => {}), 800);
    } catch (err) {
      console.warn('Test tone error:', err);
    }
  }

  releaseStreams() {
    this.stopMicMeter();
    this.stopCameraPreview();
  }
}