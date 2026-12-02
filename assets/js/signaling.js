class MeetSignaling {
  constructor({ roomCode, participantId, name, pollInterval = 750, onSignal, onParticipantsUpdate, onEvent }) {
    this.roomCode = roomCode;
    this.participantId = participantId;
    this.name = name;
    this.pollInterval = pollInterval;
    this.onSignal = onSignal || (() => {});
    this.onParticipantsUpdate = onParticipantsUpdate || (() => {});
    this.onEvent = onEvent || (() => {});

    this.timerId = null;
    this.isPolling = false;
    this.inFlight = false;
    this.sinceTimestamp = Math.floor(Date.now() / 1000) - 2;
    this.seenEventIds = new Set();
    this.state = {
      audioEnabled: true,
      videoEnabled: true,
      screenSharing: false,
      handRaised: false,
    };
  }

  async post(payload) {
    const res = await fetch('api/signal.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        roomCode: this.roomCode,
        participantId: this.participantId,
        ...payload,
      }),
    });
    return res.json();
  }

  async join(initialState = {}) {
    this.state = { ...this.state, ...initialState };
    const data = await this.post({
      action: 'join',
      name: this.name,
      ...this.state,
    });
    if (data.success && data.participants) {
      this.onParticipantsUpdate(data.participants);
    }
    this.startPolling();
    return data;
  }

  updateMediaState(partial) {
    this.state = { ...this.state, ...partial };
  }

  setName(name) {
    this.name = name;
  }

  startPolling() {
    if (this.isPolling) return;
    this.isPolling = true;
    this.pollOnce();
    this.timerId = window.setInterval(() => this.pollOnce(), this.pollInterval);
  }

  stopPolling() {
    this.isPolling = false;
    if (this.timerId !== null) {
      clearInterval(this.timerId);
      this.timerId = null;
    }
  }

  async pollOnce() {
    if (!this.isPolling || this.inFlight) return;
    this.inFlight = true;
    try {
      const data = await this.post({
        action: 'heartbeat',
        name: this.name,
        since: this.sinceTimestamp,
        ...this.state,
      });
      if (!data.success) return;

      if (data.serverTime) {
        this.sinceTimestamp = Math.max(this.sinceTimestamp, Number(data.serverTime) - 2);
      }
      if (data.participants) {
        this.onParticipantsUpdate(data.participants);
      }
      if (Array.isArray(data.signals)) {
        for (const sig of data.signals) {
          this.onSignal(sig);
        }
      }
      if (Array.isArray(data.events)) {
        for (const ev of data.events) {
          if (ev.id && this.seenEventIds.has(ev.id)) continue;
          if (ev.id) this.seenEventIds.add(ev.id);
          if (this.seenEventIds.size > 500) {
            const first = this.seenEventIds.values().next().value;
            this.seenEventIds.delete(first);
          }
          this.onEvent(ev);
        }
      }
    } catch (err) {
      console.error('Signaling poll error:', err);
    } finally {
      this.inFlight = false;
    }
  }

  async sendSignal(targetId, signalType, payload) {
    return this.post({
      action: 'signal',
      targetId,
      signalType,
      payload,
    });
  }

  async sendEvent(eventType, payload = {}) {
    return this.post({
      action: 'event',
      eventType,
      senderName: this.name,
      payload,
    });
  }

  async sendChat(text) {
    return this.sendEvent('chat', { text });
  }

  async sendReaction(emoji, label) {
    return this.sendEvent('reaction', { emoji, label });
  }

  async sendHandRaise(raised) {
    this.state.handRaised = Boolean(raised);
    return this.sendEvent('hand_raise', { raised: Boolean(raised) });
  }

  async sendCaption(text, isFinal = true) {
    return this.sendEvent('caption', { text, isFinal });
  }

  async sendScreenShareState(sharing) {
    this.state.screenSharing = Boolean(sharing);
    return this.sendEvent('screen_share', { sharing: Boolean(sharing) });
  }

  async leave() {
    this.stopPolling();
    try {
      await this.post({ action: 'leave' });
    } catch (err) {
      console.error('Leave error:', err);
    }
  }
}