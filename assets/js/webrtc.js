class MeetWebRTC {
  constructor({ localId, signaling, onRemoteStream, onRemoteLeave, onActiveSpeaker }) {
    this.localId = localId;
    this.signaling = signaling;
    this.onRemoteStream = onRemoteStream || (() => {});
    this.onRemoteLeave = onRemoteLeave || (() => {});
    this.onActiveSpeaker = onActiveSpeaker || (() => {});

    this.rtcConfig = {
      iceServers: [
        { urls: 'stun:stun.l.google.com:19302' },
        { urls: 'stun:stun1.l.google.com:19302' },
        { urls: 'stun:stun2.l.google.com:19302' },
      ],
    };

    this.localStream = new MediaStream();
    this.cameraStream = null;
    this.screenStream = null;
    this.isScreenSharing = false;

    this.peers = new Map(); // remoteId -> { pc, makingOffer, ignoreOffer, isSettingRemoteAnswerPending, iceQueue, stream }
    this.audioContext = null;
    this.analysers = new Map(); // participantId -> { analyser, dataArray }
    this.speakerTimer = null;

    this.mediaRecorder = null;
    this.recordedChunks = [];
    this.isRecording = false;
    this.onRecordingStop = null;

    this.recognition = null;
    this.isTranscribing = false;
    this.onCaption = null;
  }

  async initLocalMedia({ audio = true, video = true, audioDeviceId = '', videoDeviceId = '' } = {}) {
    this.stopCameraStream();
    const constraints = {
      audio: audio ? (audioDeviceId ? { deviceId: { exact: audioDeviceId } } : true) : false,
      video: video ? (videoDeviceId ? { deviceId: { exact: videoDeviceId } } : { width: { ideal: 1280 }, height: { ideal: 720 } }) : false,
    };

    if (!constraints.audio && !constraints.video) {
      return this.localStream;
    }

    try {
      this.cameraStream = await navigator.mediaDevices.getUserMedia(constraints);
    } catch (err) {
      // Fallback if camera or mic is unavailable
      if (constraints.video && constraints.audio) {
        try {
          this.cameraStream = await navigator.mediaDevices.getUserMedia({ audio: constraints.audio, video: false });
        } catch (e2) {
          this.cameraStream = await navigator.mediaDevices.getUserMedia({ audio: false, video: true });
        }
      } else {
        throw err;
      }
    }

    for (const track of this.localStream.getTracks()) {
      this.localStream.removeTrack(track);
    }
    for (const track of this.cameraStream.getTracks()) {
      this.localStream.addTrack(track);
      this.replaceTrackOnPeers(track);
    }

    this.attachAnalyser(this.localId, this.localStream);
    this.startSpeakerDetection();
    return this.localStream;
  }

  stopCameraStream() {
    if (this.cameraStream) {
      this.cameraStream.getTracks().forEach((t) => t.stop());
      this.cameraStream = null;
    }
  }

  setAudioEnabled(enabled) {
    this.localStream.getAudioTracks().forEach((track) => {
      track.enabled = Boolean(enabled);
    });
    this.signaling.updateMediaState({ audioEnabled: Boolean(enabled) });
  }

  setVideoEnabled(enabled) {
    this.localStream.getVideoTracks().forEach((track) => {
      track.enabled = Boolean(enabled);
    });
    this.signaling.updateMediaState({ videoEnabled: Boolean(enabled) });
  }

  async switchMicrophone(deviceId) {
    const stream = await navigator.mediaDevices.getUserMedia({
      audio: deviceId ? { deviceId: { exact: deviceId } } : true,
      video: false,
    });
    const newAudioTrack = stream.getAudioTracks()[0];
    if (!newAudioTrack) return;

    const audioEnabled = this.localStream.getAudioTracks().some((t) => t.enabled);
    newAudioTrack.enabled = audioEnabled;

    this.localStream.getAudioTracks().forEach((oldTrack) => {
      this.localStream.removeTrack(oldTrack);
      oldTrack.stop();
    });
    this.localStream.addTrack(newAudioTrack);
    this.replaceTrackOnPeers(newAudioTrack);
    this.attachAnalyser(this.localId, this.localStream);
  }

  async switchCamera(deviceId) {
    if (this.isScreenSharing) return;
    const stream = await navigator.mediaDevices.getUserMedia({
      video: deviceId ? { deviceId: { exact: deviceId } } : true,
      audio: false,
    });
    const newVideoTrack = stream.getVideoTracks()[0];
    if (!newVideoTrack) return;

    const videoEnabled = this.localStream.getVideoTracks().some((t) => t.enabled);
    newVideoTrack.enabled = videoEnabled;

    this.localStream.getVideoTracks().forEach((oldTrack) => {
      this.localStream.removeTrack(oldTrack);
      oldTrack.stop();
    });
    this.localStream.addTrack(newVideoTrack);
    this.replaceTrackOnPeers(newVideoTrack);
  }

  async startScreenShare() {
    if (this.isScreenSharing) return this.localStream;
    this.screenStream = await navigator.mediaDevices.getDisplayMedia({
      video: true,
      audio: true,
    });
    const screenTrack = this.screenStream.getVideoTracks()[0];
    if (!screenTrack) return this.localStream;

    screenTrack.onended = () => {
      this.stopScreenShare();
    };

    this.localStream.getVideoTracks().forEach((t) => {
      this.localStream.removeTrack(t);
    });
    this.localStream.addTrack(screenTrack);
    this.isScreenSharing = true;
    this.replaceTrackOnPeers(screenTrack);
    await this.signaling.sendScreenShareState(true);
    return this.localStream;
  }

  async stopScreenShare() {
    if (!this.isScreenSharing) return this.localStream;
    if (this.screenStream) {
      this.screenStream.getTracks().forEach((t) => t.stop());
      this.screenStream = null;
    }
    this.isScreenSharing = false;

    const camTrack = this.cameraStream ? this.cameraStream.getVideoTracks()[0] : null;
    this.localStream.getVideoTracks().forEach((t) => this.localStream.removeTrack(t));

    if (camTrack && camTrack.readyState === 'live') {
      this.localStream.addTrack(camTrack);
      this.replaceTrackOnPeers(camTrack);
    } else {
      try {
        const freshCam = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
        const freshTrack = freshCam.getVideoTracks()[0];
        this.cameraStream = this.cameraStream || new MediaStream();
        this.cameraStream.getVideoTracks().forEach((t) => t.stop());
        this.cameraStream.addTrack(freshTrack);
        this.localStream.addTrack(freshTrack);
        this.replaceTrackOnPeers(freshTrack);
      } catch (err) {
        console.warn('Could not restore camera after screen share:', err);
      }
    }

    await this.signaling.sendScreenShareState(false);
    return this.localStream;
  }

  replaceTrackOnPeers(newTrack) {
    for (const [, peer] of this.peers.entries()) {
      const sender = peer.pc.getSenders().find((s) => s.track && s.track.kind === newTrack.kind);
      if (sender) {
        sender.replaceTrack(newTrack).catch((err) => console.error('replaceTrack failed:', err));
      } else {
        peer.pc.addTrack(newTrack, this.localStream);
      }
    }
  }

  ensurePeerConnection(remoteId) {
    if (remoteId === this.localId) return null;
    if (this.peers.has(remoteId)) return this.peers.get(remoteId);

    const polite = this.localId < remoteId;
    const pc = new RTCPeerConnection(this.rtcConfig);
    const remoteStream = new MediaStream();

    const peerObj = {
      pc,
      polite,
      makingOffer: false,
      ignoreOffer: false,
      isSettingRemoteAnswerPending: false,
      iceQueue: [],
      stream: remoteStream,
    };

    for (const track of this.localStream.getTracks()) {
      pc.addTrack(track, this.localStream);
    }

    pc.ontrack = (event) => {
      const incomingStream = event.streams && event.streams[0];
      if (incomingStream) {
        incomingStream.getTracks().forEach((t) => {
          if (!remoteStream.getTracks().some((existing) => existing.id === t.id)) {
            remoteStream.addTrack(t);
          }
        });
      } else if (event.track) {
        if (!remoteStream.getTracks().some((existing) => existing.id === event.track.id)) {
          remoteStream.addTrack(event.track);
        }
      }
      this.attachAnalyser(remoteId, remoteStream);
      this.onRemoteStream(remoteId, remoteStream);
    };

    pc.onicecandidate = (event) => {
      if (event.candidate) {
        this.signaling.sendSignal(remoteId, 'candidate', event.candidate.toJSON());
      }
    };

    pc.onnegotiationneeded = async () => {
      try {
        peerObj.makingOffer = true;
        await pc.setLocalDescription();
        await this.signaling.sendSignal(remoteId, 'offer', pc.localDescription.toJSON());
      } catch (err) {
        console.error('Negotiation error:', err);
      } finally {
        peerObj.makingOffer = false;
      }
    };

    pc.onconnectionstatechange = () => {
      if (pc.connectionState === 'failed' || pc.connectionState === 'closed') {
        this.closePeer(remoteId);
      }
    };

    this.peers.set(remoteId, peerObj);

    // Lexicographically smaller ID initiates initial offer
    if (polite) {
      this.createAndSendOffer(remoteId);
    }

    return peerObj;
  }

  async createAndSendOffer(remoteId) {
    const peerObj = this.peers.get(remoteId);
    if (!peerObj) return;
    try {
      peerObj.makingOffer = true;
      const offer = await peerObj.pc.createOffer();
      await peerObj.pc.setLocalDescription(offer);
      await this.signaling.sendSignal(remoteId, 'offer', peerObj.pc.localDescription.toJSON());
    } catch (err) {
      console.error('Offer creation error:', err);
    } finally {
      peerObj.makingOffer = false;
    }
  }

  async handleSignal(signal) {
    const remoteId = signal.from;
    if (!remoteId || remoteId === this.localId) return;
    const peerObj = this.ensurePeerConnection(remoteId);
    if (!peerObj) return;
    const { pc, polite } = peerObj;

    try {
      if (signal.type === 'offer' || signal.type === 'answer') {
        const description = new RTCSessionDescription(signal.payload);
        const readyForOffer =
          !peerObj.makingOffer &&
          (pc.signalingState === 'stable' || peerObj.isSettingRemoteAnswerPending);
        const offerCollision = description.type === 'offer' && !readyForOffer;

        peerObj.ignoreOffer = !polite && offerCollision;
        if (peerObj.ignoreOffer) {
          return;
        }

        peerObj.isSettingRemoteAnswerPending = description.type === 'answer';
        await pc.setRemoteDescription(description);
        peerObj.isSettingRemoteAnswerPending = false;

        while (peerObj.iceQueue.length > 0) {
          const cand = peerObj.iceQueue.shift();
          await pc.addIceCandidate(cand);
        }

        if (description.type === 'offer') {
          await pc.setLocalDescription();
          await this.signaling.sendSignal(remoteId, 'answer', pc.localDescription.toJSON());
        }
      } else if (signal.type === 'candidate' && signal.payload) {
        const candidate = new RTCIceCandidate(signal.payload);
        if (pc.remoteDescription && pc.remoteDescription.type) {
          try {
            await pc.addIceCandidate(candidate);
          } catch (err) {
            if (!peerObj.ignoreOffer) throw err;
          }
        } else {
          peerObj.iceQueue.push(candidate);
        }
      }
    } catch (err) {
      console.error('Error handling signal:', err);
    }
  }

  syncParticipants(participantsMap) {
    const activeIds = new Set(Object.keys(participantsMap || {}));
    for (const [remoteId] of this.peers.entries()) {
      if (!activeIds.has(remoteId)) {
        this.closePeer(remoteId);
        this.onRemoteLeave(remoteId);
      }
    }
    for (const id of activeIds) {
      if (id !== this.localId && !this.peers.has(id)) {
        this.ensurePeerConnection(id);
      }
    }
  }

  closePeer(remoteId) {
    const peerObj = this.peers.get(remoteId);
    if (peerObj) {
      peerObj.pc.ontrack = null;
      peerObj.pc.onicecandidate = null;
      peerObj.pc.onnegotiationneeded = null;
      peerObj.pc.close();
      this.peers.delete(remoteId);
    }
    this.analysers.delete(remoteId);
  }

  attachAnalyser(participantId, stream) {
    if (!stream || stream.getAudioTracks().length === 0) return;
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      if (!this.audioContext) {
        this.audioContext = new AudioCtx();
      }
      if (this.audioContext.state === 'suspended') {
        this.audioContext.resume().catch(() => {});
      }
      const source = this.audioContext.createMediaStreamSource(stream);
      const analyser = this.audioContext.createAnalyser();
      analyser.fftSize = 256;
      source.connect(analyser);
      const dataArray = new Uint8Array(analyser.frequencyBinCount);
      this.analysers.set(participantId, { analyser, dataArray });
    } catch (err) {
      // AudioContext may be blocked until user gesture
    }
  }

  startSpeakerDetection() {
    if (this.speakerTimer) return;
    this.speakerTimer = window.setInterval(() => {
      let loudestId = null;
      let maxVolume = 22; // threshold

      for (const [id, entry] of this.analysers.entries()) {
        if (id === this.localId) {
          const hasLiveAudio = this.localStream.getAudioTracks().some((t) => t.enabled && t.readyState === 'live');
          if (!hasLiveAudio) continue;
        }
        entry.analyser.getByteFrequencyData(entry.dataArray);
        let sum = 0;
        for (let i = 0; i < entry.dataArray.length; i++) {
          sum += entry.dataArray[i];
        }
        const avg = sum / entry.dataArray.length;
        if (avg > maxVolume) {
          maxVolume = avg;
          loudestId = id;
        }
      }

      this.onActiveSpeaker(loudestId);
    }, 180);
  }

  startRecording() {
    if (this.isRecording) return false;
    const tracks = [];
    this.localStream.getVideoTracks().forEach((t) => {
      if (t.readyState === 'live') tracks.push(t);
    });
    this.localStream.getAudioTracks().forEach((t) => {
      if (t.readyState === 'live') tracks.push(t);
    });
    if (tracks.length === 0) return false;

    const recordStream = new MediaStream(tracks);
    const mimeType = MediaRecorder.isTypeSupported('video/webm;codecs=vp9,opus')
      ? 'video/webm;codecs=vp9,opus'
      : 'video/webm';

    this.recordedChunks = [];
    this.mediaRecorder = new MediaRecorder(recordStream, { mimeType });
    this.mediaRecorder.ondataavailable = (e) => {
      if (e.data && e.data.size > 0) {
        this.recordedChunks.push(e.data);
      }
    };
    this.mediaRecorder.onstop = () => {
      const blob = new Blob(this.recordedChunks, { type: 'video/webm' });
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `meeting-recording-${Date.now()}.webm`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      setTimeout(() => URL.revokeObjectURL(url), 5000);
      this.isRecording = false;
      if (this.onRecordingStop) this.onRecordingStop();
    };

    this.mediaRecorder.start(500);
    this.isRecording = true;
    return true;
  }

  stopRecording() {
    if (this.mediaRecorder && this.isRecording) {
      this.mediaRecorder.stop();
    }
  }

  toggleCaptions(enable) {
    const SpeechRec = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechRec) return false;

    if (!enable) {
      this.isTranscribing = false;
      if (this.recognition) {
        try { this.recognition.stop(); } catch (e) {}
      }
      return false;
    }

    const rec = new SpeechRec();
    rec.continuous = true;
    rec.interimResults = true;
    rec.lang = navigator.language || 'en-US';

    rec.onresult = (event) => {
      let interim = '';
      for (let i = event.resultIndex; i < event.results.length; i++) {
        const transcript = event.results[i][0].transcript.trim();
        if (event.results[i].isFinal) {
          if (transcript && this.onCaption) {
            this.onCaption(transcript, true);
          }
          if (transcript) {
            this.signaling.sendCaption(transcript, true);
          }
        } else {
          interim += transcript + ' ';
        }
      }
      if (interim.trim() && this.onCaption) {
        this.onCaption(interim.trim(), false);
      }
    };

    rec.onend = () => {
      if (this.isTranscribing) {
        try { rec.start(); } catch (e) {}
      }
    };

    this.recognition = rec;
    this.isTranscribing = true;
    rec.start();
    return true;
  }

  cleanupAll() {
    if (this.speakerTimer) {
      clearInterval(this.speakerTimer);
      this.speakerTimer = null;
    }
    this.stopRecording();
    this.toggleCaptions(false);
    for (const [remoteId] of this.peers.entries()) {
      this.closePeer(remoteId);
    }
    this.stopCameraStream();
    if (this.screenStream) {
      this.screenStream.getTracks().forEach((t) => t.stop());
      this.screenStream = null;
    }
    this.localStream.getTracks().forEach((t) => t.stop());
    if (this.audioContext) {
      this.audioContext.close().catch(() => {});
      this.audioContext = null;
    }
  }
}