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
  const votesTableEl = document.getElementById('votes-table');
  const imageCreditEl = document.getElementById('cartoon-image-credit');
  const youtubeBox = document.getElementById('youtube-player-box');
  const youtubeFacade = youtubeBox ? youtubeBox.querySelector('.youtube-facade') : null;
  const youtubeFacadeContent = document.getElementById('youtube-facade-content');
  const youtubeThumbnail = document.getElementById('youtube-thumbnail');
  const youtubeThumbnailError = document.getElementById('youtube-thumbnail-error');
  const youtubeThumbnailBtn = document.getElementById('youtube-thumbnail-btn');
  const youtubePlayBtn = document.getElementById('youtube-facade-btn');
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

  function renderVotesTable(rows) {
    if (!votesTableEl) return;
    const tbody = votesTableEl.querySelector('tbody');
    if (!tbody) return;
    tbody.innerHTML = '';
    const rows_ = rows || [];
    if (rows_.length === 0) {
      const empty = document.createElement('tr');
      const cell = document.createElement('td');
      cell.className = 'muted';
      cell.colSpan = 2;
      cell.textContent = votesTableEl.dataset.emptyText || '';
      empty.appendChild(cell);
      tbody.appendChild(empty);
      return;
    }
    rows_.forEach((row) => {
      const tr = document.createElement('tr');
      const name = document.createElement('td');
      name.textContent = row.nickname;
      const tier = document.createElement('td');
      if (row.tier === 'not_voted') {
        tier.className = 'muted';
        tier.textContent = votesTableEl.dataset.notVotedText || '...';
      } else {
        tier.className = 'tier-cell';
        tier.innerHTML = '<span class="pill tier-badge tier-badge-' + row.tier + '">' + row.tier + '</span>';
      }
      tr.appendChild(name);
      tr.appendChild(tier);
      tbody.appendChild(tr);
    });
  }

  function renderImageCredit(cartoon) {
    if (!imageCreditEl) return;
    imageCreditEl.innerHTML = '';
    if (cartoon.imageLicense) {
      const prefix = document.createElement('span');
      prefix.textContent = imageCreditEl.dataset.creditPrefix + ' ';
      const link = document.createElement('a');
      link.href = cartoon.imageUrl || '#';
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = cartoon.imageLicense;
      imageCreditEl.appendChild(prefix);
      imageCreditEl.appendChild(link);
    } else {
      const badge = document.createElement('span');
      badge.className = 'pill image-credit-badge';
      badge.textContent = imageCreditEl.dataset.placeholderText || 'placeholder';
      imageCreditEl.appendChild(badge);
    }
  }

  // FR-10 / NFR-05 — click-to-load façade: no iframe (hence no connection
  // to YouTube/Google) is ever created before the user clicks play. The
  // embed URL comes from the server-built allowlist (youtube-nocookie.com,
  // no autoplay); it is re-validated here before any iframe is inserted.
  const YOUTUBE_EMBED_PATTERN = /^https:\/\/www\.youtube-nocookie\.com\/embed\/([A-Za-z0-9_-]{11})\?rel=0$/;
  const YOUTUBE_THUMBNAIL_URL = 'https://i.ytimg.com/vi/%s/hqdefault.jpg';
  let youtubeEmbedUrl = null;
  let youtubeLoadedUrl = null;

  function resetYoutubeThumbnail() {
    if (!youtubeThumbnail) return;
    youtubeThumbnail.onload = null;
    youtubeThumbnail.onerror = null;
    youtubeThumbnail.removeAttribute('src');
    youtubeThumbnail.classList.add('hidden');
    youtubeThumbnailError?.classList.add('hidden');
    if (youtubeThumbnailBtn) {
      youtubeThumbnailBtn.disabled = false;
      youtubeThumbnailBtn.classList.remove('hidden');
    }
  }

  function resetYoutubeFacade() {
    if (!youtubeFacade) return;
    if (youtubeLoadedUrl !== null) {
      youtubeFacade.innerHTML = '';
      if (youtubeFacadeContent) youtubeFacade.appendChild(youtubeFacadeContent);
    }
    youtubeLoadedUrl = null;
    resetYoutubeThumbnail();
  }

  function renderYoutubePlayer(cartoon) {
    if (!youtubeBox || !youtubeFacade) return;
    const embedUrl = typeof cartoon.youtubeEmbedUrl === 'string' ? cartoon.youtubeEmbedUrl : null;
    const embedMatch = embedUrl !== null ? embedUrl.match(YOUTUBE_EMBED_PATTERN) : null;
    const validEmbed = embedMatch !== null;

    if (!validEmbed) {
      // No usable video: no player, no player trace at all (fallback).
      youtubeEmbedUrl = null;
      youtubeBox.classList.add('hidden');
      resetYoutubeFacade();
      return;
    }

    youtubeBox.classList.remove('hidden');
    if (embedUrl === youtubeEmbedUrl) return;

    youtubeEmbedUrl = embedUrl;
    resetYoutubeFacade();
  }

  youtubeThumbnailBtn?.addEventListener('click', () => {
    if (!youtubeEmbedUrl || !youtubeThumbnail || youtubeThumbnailBtn?.disabled) return;
    const match = youtubeEmbedUrl.match(YOUTUBE_EMBED_PATTERN);
    if (!match) return;

    youtubeThumbnailBtn.disabled = true;
    youtubeThumbnailError?.classList.add('hidden');
    youtubeThumbnail.onload = () => {
      youtubeThumbnail.classList.remove('hidden');
      youtubeThumbnailBtn.classList.add('hidden');
      youtubeThumbnailBtn.disabled = false;
    };
    youtubeThumbnail.onerror = () => {
      youtubeThumbnail.removeAttribute('src');
      youtubeThumbnail.classList.add('hidden');
      youtubeThumbnailError?.classList.remove('hidden');
      youtubeThumbnailBtn.disabled = false;
    };
    youtubeThumbnail.classList.remove('hidden');
    youtubeThumbnail.src = YOUTUBE_THUMBNAIL_URL.replace('%s', match[1]);
  });

  youtubePlayBtn?.addEventListener('click', () => {
    if (!youtubeEmbedUrl || youtubeLoadedUrl === youtubeEmbedUrl || !youtubeFacade) return;
    const iframe = document.createElement('iframe');
    iframe.src = youtubeEmbedUrl;
    iframe.title = youtubePlayBtn.dataset.title || 'YouTube player';
    iframe.loading = 'lazy';
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    iframe.allow = 'fullscreen; encrypted-media';
    iframe.allowFullscreen = true;
    iframe.className = 'youtube-iframe';
    youtubeFacade.innerHTML = '';
    youtubeFacade.appendChild(iframe);
    youtubeLoadedUrl = youtubeEmbedUrl;
  });

  function renderState(data) {
    if (data.status === 'finished') {
      window.location.href = resultsUrl;
      return;
    }

    renderPlayers(data.participants || []);

    if (data.status === 'waiting') {
      waitingBox?.classList.remove('hidden');
      stageBox?.classList.add('hidden');
      renderYoutubePlayer({});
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
      renderImageCredit(data.currentCartoon);
      renderYoutubePlayer(data.currentCartoon);
    }

    renderVotesTable(data.votesTable);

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
