(() => {
  const root = document.getElementById('party-app');
  if (!root) return;

  const mode = root.dataset.mode; // 'host' or 'play'
  const stateUrl = root.dataset.stateUrl;
  const voteUrl = root.dataset.voteUrl;
  const hostActionUrl = root.dataset.hostActionUrl;
  const resultsUrl = root.dataset.resultsUrl;

  const waitingBox = document.getElementById('waiting-box');
  const stageBox = document.getElementById('stage-box');
  const playersList = document.getElementById('players-list');
  const playerCountEl = document.getElementById('player-count');
  const progressEl = document.getElementById('round-progress');
  const thumbEl = document.getElementById('cartoon-thumb');
  const titleEl = document.getElementById('cartoon-title');
  const altTitleEl = document.getElementById('cartoon-alt-title');
  const yearEl = document.getElementById('cartoon-year');
  const genericLinkEl = document.getElementById('cartoon-generic-link');
  const voteCountEl = document.getElementById('vote-count');
  const roundResultEl = document.getElementById('round-result');
  const votedBadgeEl = document.getElementById('voted-badge');
  const tierButtons = document.querySelectorAll('.tier-btn');

  const btnStart = document.getElementById('btn-start');
  const btnReveal = document.getElementById('btn-reveal');
  const btnNext = document.getElementById('btn-next');

  function renderPlayers(participants) {
    if (!playersList) return;
    if (playerCountEl) playerCountEl.textContent = String(participants.length);
    playersList.innerHTML = '';
    if (participants.length === 0) {
      const span = document.createElement('span');
      span.className = 'muted';
      span.textContent = playersList.dataset.emptyText || '...';
      playersList.appendChild(span);
      return;
    }
    participants.forEach((p) => {
      const pill = document.createElement('span');
      pill.className = 'pill';
      pill.textContent = p.nickname;
      playersList.appendChild(pill);
    });
  }

  function renderState(data) {
    if (data.status === 'finished') {
      window.location.href = resultsUrl;
      return;
    }

    renderPlayers(data.participants || []);

    if (data.status === 'waiting') {
      waitingBox?.classList.remove('hidden');
      stageBox?.classList.add('hidden');
      return;
    }

    waitingBox?.classList.add('hidden');
    stageBox?.classList.remove('hidden');

    if (progressEl) {
      progressEl.textContent = `${data.currentCartoonIndex + 1} / ${data.totalCartoons}`;
    }

    if (data.currentCartoon) {
      if (thumbEl) {
        thumbEl.src = data.currentCartoon.imagePath;
        thumbEl.alt = data.currentCartoon.title;
      }
      if (titleEl) titleEl.textContent = data.currentCartoon.title;
      if (altTitleEl) {
        altTitleEl.textContent = `${data.currentCartoon.titleFr} / ${data.currentCartoon.titleRu}`;
      }
      if (yearEl) yearEl.textContent = String(data.currentCartoon.releaseYear);
      if (genericLinkEl) genericLinkEl.href = data.currentCartoon.genericUrl;
    }

    if (voteCountEl) {
      voteCountEl.textContent = `${data.voteCount} / ${data.participantCount}`;
    }

    if (mode === 'host') {
      if (data.roundStatus === 'voting') {
        btnReveal?.classList.remove('hidden');
        btnNext?.classList.add('hidden');
      } else {
        btnReveal?.classList.add('hidden');
        btnNext?.classList.remove('hidden');
      }
    }

    if (mode === 'play') {
      tierButtons.forEach((btn) => {
        const tier = btn.dataset.tier;
        btn.classList.toggle('selected', data.hasVoted && data.myVote === tier);
        btn.disabled = data.hasVoted || data.roundStatus !== 'voting';
      });
      if (votedBadgeEl) {
        votedBadgeEl.classList.toggle('hidden', !data.hasVoted);
      }
    }

    if (roundResultEl) {
      if (data.roundStatus === 'revealed' && data.roundResult) {
        roundResultEl.classList.remove('hidden');
        if (data.roundResult.tier) {
          roundResultEl.textContent = `${roundResultEl.dataset.prefix || ''} ${data.roundResult.tier} (${roundResultEl.dataset.avgLabel || ''}: ${data.roundResult.average}, ${data.roundResult.voteCount} ${roundResultEl.dataset.votesLabel || ''})`;
        } else {
          roundResultEl.textContent = roundResultEl.dataset.noVotes || '0 vote';
        }
      } else {
        roundResultEl.classList.add('hidden');
      }
    }
  }

  async function poll() {
    try {
      const res = await fetch(stateUrl, { headers: { Accept: 'application/json' } });
      if (res.ok) {
        const data = await res.json();
        renderState(data);
      }
    } catch (_) {
      // ignore transient network errors
    }
  }

  async function sendHostAction(action) {
    const res = await fetch(hostActionUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action }),
    });
    if (res.ok) {
      await poll();
    }
  }

  if (mode === 'host') {
    btnStart?.addEventListener('click', () => sendHostAction('start'));
    btnReveal?.addEventListener('click', () => sendHostAction('reveal'));
    btnNext?.addEventListener('click', () => sendHostAction('next'));
  }

  if (mode === 'play') {
    tierButtons.forEach((btn) => {
      btn.addEventListener('click', async () => {
        const tier = btn.dataset.tier;
        const res = await fetch(voteUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ tier }),
        });
        if (res.ok) {
          await poll();
        }
      });
    });
  }

  poll();
  setInterval(poll, 2000);
})();
