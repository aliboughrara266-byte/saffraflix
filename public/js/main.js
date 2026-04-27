function toggleTheme() {
  const isLight = document.body.classList.toggle('light-theme');
  localStorage.setItem('saffraflix_theme', isLight ? 'light' : 'dark');
}

// Initial theme setup
document.addEventListener('DOMContentLoaded', () => {
  const savedTheme = localStorage.getItem('saffraflix_theme');
  if (savedTheme === 'light') {
    document.body.classList.add('light-theme');
  }
});

function toggleProfileSidebar() {
  document.getElementById('profile-sidebar').classList.toggle('active');
  document.getElementById('profile-backdrop').classList.toggle('active');
}

let currentModalMediaId = null;

function openModal(data) {
  currentModalMediaId = parseInt(data.id);

  // Title
  document.getElementById("modal-title").textContent = data.title;

  // Badges (header row)
  document.getElementById("mm-rating").textContent = data.rating || "8.5";
  document.getElementById("mm-year").textContent = data.year;
  document.getElementById("mm-type").textContent = data.type;

  // Stats bar
  document.getElementById("mm-stat-rating").textContent = data.rating || "8.5";
  document.getElementById("mm-stat-year").textContent = data.year;
  document.getElementById("mm-stat-type").textContent = data.type;

  // Age badge
  var ageBadge = document.getElementById("mm-age-badge");
  var ageRating = data.age_rating || "PG-13";
  ageBadge.textContent = ageRating;
  ageBadge.className = "mm-badge mm-badge-age";
  if (ageRating === "G") ageBadge.classList.add("age-g");
  else if (ageRating === "PG") ageBadge.classList.add("age-pg");
  else if (ageRating === "PG-13") ageBadge.classList.add("age-pg13");
  else if (ageRating === "R") ageBadge.classList.add("age-r");
  else if (ageRating === "NC-17") ageBadge.classList.add("age-nc17");
  else ageBadge.classList.add("age-tv");

  // Description
  document.getElementById("modal-desc").textContent = data.desc;

  // Genre tags
  var genreRow = document.getElementById("mm-genre-row");
  genreRow.innerHTML = "";
  if (data.genre) {
    data.genre.split(",").map(function(g){ return g.trim(); }).filter(Boolean).forEach(function(g) {
      var span = document.createElement("span");
      span.className = "mm-tag";
      span.textContent = g;
      genreRow.appendChild(span);
    });
  }

  // Poster + backdrop
  var posterImg = document.getElementById("mm-poster-img");
  var posterFallback = document.getElementById("mm-poster-fallback");
  var backdrop = document.getElementById("mm-backdrop");
  if (data.poster) {
    posterImg.src = data.poster;
    posterImg.classList.remove("hidden");
    posterFallback.classList.add("hidden");
    backdrop.style.backgroundImage = "url('" + data.poster + "')";
    backdrop.style.filter = "blur(4px) brightness(0.45) saturate(1.3)";
    backdrop.style.transform = "scale(1.08)";
  } else {
    posterImg.classList.add("hidden");
    posterFallback.className = "poster-art " + (data.pClass || "p1");
    posterFallback.classList.remove("hidden");
    document.getElementById("mm-poster-emoji").textContent = data.emoji || "";
    backdrop.style.backgroundImage = "none";
    backdrop.style.filter = "";
    backdrop.style.transform = "";
  }

  // Director
  var dirSection = document.getElementById("mm-director-section");
  if (data.director && data.director.trim()) {
    document.getElementById("mm-director-name").textContent = data.director;
    var initials = data.director.trim().split(" ").map(function(w){ return w[0]; }).join("").substring(0,2).toUpperCase();
    document.getElementById("mm-director-avatar").textContent = initials;
    dirSection.classList.remove("hidden");
  } else { dirSection.classList.add("hidden"); }

  // Actors
  var castSection = document.getElementById("mm-cast-section");
  var actorList = document.getElementById("mm-actor-list");
  actorList.innerHTML = "";
  var colors = [
    ["rgba(245,166,35,0.15)","#f5a623","rgba(245,166,35,0.3)"],
    ["rgba(204,51,0,0.15)","#cc6633","rgba(204,51,0,0.3)"],
    ["rgba(96,200,240,0.12)","#60c8f0","rgba(96,200,240,0.3)"],
    ["rgba(77,255,110,0.12)","#4dff6e","rgba(77,255,110,0.3)"],
    ["rgba(255,255,255,0.08)","#888","rgba(255,255,255,0.15)"]
  ];
  if (data.actors && data.actors.trim()) {
    data.actors.split(",").map(function(a){ return a.trim(); }).filter(Boolean).forEach(function(actor, i) {
      var c = colors[i % colors.length];
      var initials = actor.split(" ").map(function(w){ return w[0] || ""; }).join("").substring(0,2).toUpperCase();
      var row = document.createElement("div");
      row.className = "mm-actor-row";
      row.innerHTML = '<div class="mm-avatar" style="background:' + c[0] + ';color:' + c[1] + ';border:0.5px solid ' + c[2] + ';">' + initials + '</div>' +
        '<div style="color:#e0e0e0;font-size:14px;">' + actor + '</div>';
      actorList.appendChild(row);
    });
    castSection.classList.remove("hidden");
  } else { castSection.classList.add("hidden"); }

  // Watchlist button
  var watchBtn = document.getElementById("modal-watchlist-btn");
  if (data.inWatchlist) {
    watchBtn.textContent = "Dans Ma Liste";
    watchBtn.classList.add("in-watchlist");
  } else {
    watchBtn.textContent = "+ Ma Liste";
    watchBtn.classList.remove("in-watchlist");
  }

  // Reset votes & comments
  updateVoteButtons(0, 0, null);
  document.getElementById("comments-list").innerHTML = '<p style="color:#444;font-size:12px;text-align:center;">Chargement...</p>';
  document.getElementById("comment-input").value = "";
  document.getElementById("modal").classList.add("active");

  // ── Fetch gamification stats & comments ──
  fetch("ajax_gamification.php", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ media_id: currentModalMediaId, action: "fetch_stats" }) })
  .then(function(res){ return res.json(); }).then(function(result) {
    if (result.success) {
      updateVoteButtons(result.likes, result.dislikes, result.user_vote);
      var clist = document.getElementById("comments-list");
      if (result.comments.length === 0) {
        clist.innerHTML = '<p style="color:#444;font-size:12px;text-align:center;">Aucun commentaire. Soyez le premier !</p>';
      } else {
        clist.innerHTML = "";
        result.comments.forEach(function(c) {
          clist.innerHTML += '<div style="margin-bottom:8px;padding-bottom:8px;border-bottom:0.5px solid rgba(255,255,255,0.05);"><strong style="color:#f5a623;">' + c.author + '</strong> <small style="color:#555;">' + c.date + '</small><br><span style="color:#bbb;">' + c.content + '</span></div>';
        });
      }
    }
  }).catch(function(err){ console.error("Fetch error:", err); });

  // ── Fire BFS recommendations ──
  renderBfsSection(currentModalMediaId);
}

function updateVoteButtons(likes, dislikes, userVote) {
  var likeCount = document.getElementById("modal-like-count");
  var dislikeCount = document.getElementById("modal-dislike-count");
  var likeBtn = document.getElementById("modal-like-btn");
  var dislikeBtn = document.getElementById("modal-dislike-btn");
  if (likeCount) likeCount.textContent = likes;
  if (dislikeCount) dislikeCount.textContent = dislikes;
  likeBtn.classList.remove("voted-like"); dislikeBtn.classList.remove("voted-dislike");
  if (userVote === "like") likeBtn.classList.add("voted-like");
  else if (userVote === "dislike") dislikeBtn.classList.add("voted-dislike");
}
// ── Vote (like or dislike) ──
async function voteMedia(type) {
    if (!currentModalMediaId) return;
    try {
        const response = await fetch('ajax_gamification.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ media_id: currentModalMediaId, action: type })
        });
        const result = await response.json();
        if (result.success) {
            updateVoteButtons(result.likes, result.dislikes, result.user_vote);
            if (result.points_earned > 0) {
                showToast('+' + result.points_earned + ' Point' + (result.points_earned > 1 ? 's' : '') + ' !');
            } else if (result.status === 'removed') {
                showToast('Vote retiré');
            }
        } else {
            showToast(result.error, true);
        }
    } catch(err) {
        console.error(err);
        showToast('Erreur de connexion.', true);
    }
}

function closeModal() {
  document.getElementById('modal').classList.remove('active');
}

// ── BFS Recommendation Panel ──────────────────────────────
function renderBfsSection(mediaId) {
  var section  = document.getElementById('mm-bfs-section');
  var loading  = document.getElementById('mm-bfs-loading');
  var grid     = document.getElementById('mm-bfs-grid');
  var edgeLbl  = document.getElementById('mm-bfs-edge-count');

  // Reset state
  section.classList.remove("hidden");
  loading.style.display = 'block';
  grid.innerHTML = '';
  edgeLbl.textContent = '';

  fetch('ajax_bfs.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ media_id: mediaId, limit: 6 })
  })
  .then(function(r){ return r.json(); })
  .then(function(data) {
    loading.style.display = 'none';
    if (!data.success || !data.results || data.results.length === 0) {
      section.classList.add("hidden");
      return;
    }

    edgeLbl.textContent = data.graph_edges + ' connexions dans le graphe';

    var distColors = { 1: '#e8193c', 2: '#f5a623', 3: '#60c8f0', 4: '#4dff6e' };

    data.results.forEach(function(m) {
      var dist     = m.bfs_distance || 1;
      var distCol  = distColors[dist] || '#888';
      var reasons  = (m.bfs_reasons || []).join(' · ');
      var poster   = m.poster_url
        ? '<img src="' + escHtml(m.poster_url) + '" style="width:100%;height:80px;object-fit:cover;border-radius:6px 6px 0 0;">'
        : '<div style="width:100%;height:80px;background:rgba(255,255,255,0.05);border-radius:6px 6px 0 0;display:flex;align-items:center;justify-content:center;font-size:1.4rem;">' + (m.title.charAt(0).toUpperCase()) + '</div>';

      var modalPayload = JSON.stringify({
        id: String(m.id),
        inWatchlist: false,
        title: m.title,
        genre: m.genre || '',
        year: String(m.release_year),
        rating: parseFloat(m.rating || 8.5).toFixed(1),
        type: m.type ? m.type.charAt(0).toUpperCase() + m.type.slice(1) : '',
        desc: m.description || '',
        poster: m.poster_url || '',
        emoji: '🎬', pClass: 'p1',
        director: m.director || '',
        actors: m.actors || '',
        age_rating: m.age_rating || 'PG-13'
      }).replace(/"/g, '&quot;').replace(/'/g, '&#39;');

      var card = '<div onclick="openModal(' + modalPayload + ')" style="cursor:pointer;border-radius:6px;overflow:hidden;background:rgba(255,255,255,0.04);border:0.5px solid rgba(255,255,255,0.08);transition:transform .15s;" onmouseover="this.style.transform=\'scale(1.03)\'" onmouseout="this.style.transform=\'scale(1)\'">' +
        poster +
        '<div style="padding:6px 7px;">' +
          '<div style="font-size:11px;font-weight:600;color:#e0e0e0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="' + escHtml(m.title) + '">' + escHtml(m.title) + '</div>' +
          '<div style="display:flex;gap:4px;flex-wrap:wrap;margin-top:4px;">' +
            '<span style="font-size:9px;background:' + distCol + '22;color:' + distCol + ';border:0.5px solid ' + distCol + '44;padding:1px 5px;border-radius:8px;">D' + dist + '</span>' +
            (reasons ? '<span style="font-size:9px;color:#666;padding:1px 4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:90px;" title="' + escHtml(reasons) + '">' + escHtml(reasons) + '</span>' : '') +
          '</div>' +
        '</div>' +
      '</div>';

      grid.innerHTML += card;
    });
  })
  .catch(function(err) {
    console.error('BFS error:', err);
    section.classList.add("hidden");
  });
}

function switchTab(el, tabId) {
  document.querySelectorAll('.panel-tab').forEach(t => t.classList.remove('active'));
  el.classList.add('active');
  document.querySelectorAll('.panel-content').forEach(c => c.classList.add('hidden'));
  document.getElementById('panel-' + tabId).classList.remove('hidden');
}

async function toggleWatchlist(mediaId, event) {
  if (event) {
    event.preventDefault();
    event.stopPropagation();
  }
  
  const btn = event.currentTarget || event.target;
  const isAdding = btn.innerText.includes('+');
  const action = isAdding ? 'add' : 'remove';
  
  try {
    const response = await fetch('ajax_watchlist.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ media_id: mediaId, action: action })
    });
    
    const result = await response.json();
    if (result.success) {
      if (result.status === 'added') {
        btn.innerText = '✓ Dans Ma Liste';
        btn.classList.add('in-watchlist');
        btn.classList.remove('btn-white');
      } else {
        btn.innerText = '+ Ma Liste';
        btn.classList.remove('in-watchlist');
        btn.classList.add('btn-white');
      }
    } else {
      alert("Erreur: " + result.error);
    }
  } catch (err) {
    alert("Erreur de connexion.");
    console.error(err);
  }
}

async function toggleWatchlistModal(event) {
  if (event) {
    event.preventDefault();
    event.stopPropagation();
  }
  const btn = document.getElementById('modal-watchlist-btn');
  const isAdding = btn.innerText.includes('+');
  const action = isAdding ? 'add' : 'remove';
  
  try {
    const response = await fetch('ajax_watchlist.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ media_id: currentModalMediaId, action: action })
    });
    
    const result = await response.json();
    if (result.success) {
      if (result.status === 'added') {
        btn.innerText = '✓ Dans Ma Liste';
        btn.className = 'btn in-watchlist';
      } else {
        btn.innerText = '+ Ma Liste';
        btn.className = 'btn btn-white';
        if (window.location.search.includes('filter=watchlist')) {
           window.location.reload();
        }
      }
    } else {
      alert("Erreur: " + result.error);
    }
  } catch(err) {
    console.error(err);
  }
}

// ── Comment ──
async function submitGamificationComment() {
    const input = document.getElementById('comment-input');
    const content = input.value.trim();
    if (!content) return;
    
    try {
        const response = await fetch('ajax_gamification.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ media_id: currentModalMediaId, action: 'comment', content: content })
        });
        const result = await response.json();
        
        if (result.success) {
            input.value = '';
            showToast('+2 Points (Commentaire) !');
            const clist = document.getElementById('comments-list');
            if (clist.querySelector('p')) clist.innerHTML = '';
            const c = result.comment;
            clist.innerHTML = `<div style="margin-bottom:8px; padding-bottom:8px; border-bottom:1px solid rgba(255,255,255,0.05);">
                <strong style="color:#f5c842;">${c.author}</strong> <small style="color:#666;">${c.date}</small><br>
                ${c.content}
             </div>` + clist.innerHTML;
        } else {
            showToast(result.error, true);
        }
    } catch(err) {
        console.error(err);
        showToast('Erreur de connexion.', true);
    }
}

// ── Toast notification ──
function showToast(message, isError) {
    let existing = document.getElementById('dynamic-toast');
    if (existing) existing.remove();
    
    const toast = document.createElement('div');
    toast.id = 'dynamic-toast';
    toast.className = 'toast';
    toast.style.backgroundColor = isError ? '#e74c3c' : '#2ecc71';
    toast.textContent = message;
    document.body.appendChild(toast);
    
    requestAnimationFrame(() => {
        toast.classList.add('show');
    });
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 500);
    }, 3000);
}

// ── Mood-based AI Recommendation ──
const moodLabels = {
    sad:      'Triste',
    happy:    'Heureux',
    stressed: 'Stressé',
    excited:  'Excité',
    curious:  'Curieux',
};

const moodEmojis = {
    sad: '😢', happy: '😄', stressed: '😰', excited: '🔥', curious: '🤔'
};

async function selectMood(mood) {
    // Update button states
    document.querySelectorAll('.mood-btn').forEach(btn => {
        btn.classList.remove('active');
        btn.style.removeProperty('--mood-color');
    });
    const activeBtn = document.getElementById('mood-btn-' + mood);

    // Show loading state
    const statusEl = document.getElementById('mood-status');
    if (statusEl) {
        statusEl.textContent = 'Chargement des recommandations…';
        statusEl.style.color = '#999';
    }

    try {
        const response = await fetch('ajax_mood.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ mood })
        });
        const data = await response.json();

        if (!data.success) {
            if (statusEl) statusEl.textContent = 'Erreur: ' + data.error;
            return;
        }

        // Activate button with mood colour
        if (activeBtn) {
            activeBtn.classList.add('active');
            activeBtn.style.setProperty('--mood-color', data.color);
        }

        // Persist selection
        localStorage.setItem('saffraflix_mood', mood);

        // Update status label
        if (statusEl) {
            statusEl.innerHTML = 'Mode <strong>' + moodLabels[mood] + '</strong> ' + moodEmojis[mood] + ' activé';
            statusEl.style.color = data.color;
        }

        // Update section header
        const sectionEl = document.getElementById('ai-section');
        const labelEl   = document.getElementById('ai-section-label');
        const badgeEl   = document.getElementById('ai-section-badge');
        const reasonEl  = document.getElementById('ai-section-reason');

        if (sectionEl) {
            sectionEl.style.display = 'block';
            sectionEl.style.setProperty('--ai-accent', data.color);
        }
        if (labelEl)  labelEl.textContent = 'Recommandé par SaffraAI · ' + moodEmojis[mood] + ' ' + moodLabels[mood];
        if (badgeEl)  { badgeEl.textContent = 'MOOD'; badgeEl.style.background = data.color; badgeEl.style.color = '#fff'; }
        if (reasonEl) reasonEl.textContent = data.reason.replace(/<[^>]+>/g, '');

        // Rebuild cards
        const grid = document.getElementById('ai-recommendations-grid');
        if (!grid) return;

        if (!data.items || data.items.length === 0) {
            grid.innerHTML = '<p style="color:#666; padding:20px;">Aucun film trouvé pour cette humeur.</p>';
            return;
        }

        const emojis = ['🌑','🚀','👁️','🔥','⚡','🌿','🌊','🌙'];
        const pClasses = ['p1','p2','p3','p4','p5','p6','p7','p8'];

        let finalHtml = '';

        const movies = data.items.filter(m => m.type === 'movie');
        const series = data.items.filter(m => m.type === 'series');

        const renderItems = (items, startIndex) => {
            return items.map((m, idx) => {
                const combinedIdx = startIndex + idx;
                const emoji  = emojis[combinedIdx % emojis.length];
                const pClass = pClasses[combinedIdx % pClasses.length];
                const score  = m.ai_match_score || 85;
                const poster = m.poster_url
                    ? `<img src="${m.poster_url}" alt="${escHtml(m.title)}" style="width:100%;height:100%;object-fit:cover;">`
                    : `<div class="poster-art ${pClass}" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                         <div class="poster-emoji">${emoji}</div>
                         <div class="poster-lines"></div>
                       </div>`;

                const modalDataObj = {
                    id: String(m.id),
                    inWatchlist: false,
                    title: m.title,
                    genre: m.genre,
                    year: String(m.release_year),
                    rating: parseFloat(m.rating || 8.5).toFixed(1),
                    type: m.type ? m.type.charAt(0).toUpperCase() + m.type.slice(1) : '',
                    desc: m.description || '',
                    poster: m.poster_url || '',
                    emoji: emoji,
                    pClass: pClass,
                    director: m.director || '',
                    actors: m.actors || '',
                    age_rating: m.age_rating || 'PG-13'
                };
                const modalDataStr = JSON.stringify(modalDataObj).replace(/"/g, '&quot;').replace(/'/g, '&#39;');

                return `<div class="movie-card" onclick="openModal(${modalDataStr})">
                  <div class="movie-poster">
                    ${poster}
                    <div class="match-badge" style="background:${data.color};color:${data.color === '#f5c842' ? '#000' : '#fff'};">${score}% match</div>
                    <div class="card-overlay">
                      <div class="card-year-type">${m.release_year} · ${m.type || ''}</div>
                      <div class="overlay-btn">▶ Voir les détails</div>
                    </div>
                  </div>
                  <div class="movie-info">
                    <div class="movie-title">${escHtml(m.title)}</div>
                    <div class="movie-meta"><span class="movie-genre-tag">${escHtml(m.genre)}</span><span>· ${m.release_year}</span></div>
                  </div>
                </div>`;
            }).join('');
        };

        if (movies.length > 0) {
            finalHtml += `<div style="grid-column: 1 / -1; margin: 15px 0 5px; color: ${data.color}; font-family: 'Bebas Neue', sans-serif; font-size: 1.4rem; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">Section 1: Films (${movies.length})</div>`;
            finalHtml += renderItems(movies, 0);
        }

        if (series.length > 0) {
            finalHtml += `<div style="grid-column: 1 / -1; margin: 25px 0 5px; color: ${data.color}; font-family: 'Bebas Neue', sans-serif; font-size: 1.4rem; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px;">Section 2: Séries (${series.length})</div>`;
            finalHtml += renderItems(series, movies.length);
        }

        grid.innerHTML = finalHtml;

        // Scroll AI section into view smoothly
        if (sectionEl) sectionEl.scrollIntoView({ behavior: 'smooth', block: 'start' });

    } catch(err) {
        console.error('Mood fetch error:', err);
        if (statusEl) { statusEl.textContent = 'Erreur de connexion.'; statusEl.style.color = '#e74c3c'; }
    }
}

// HTML escape helper
function escHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Restore mood from localStorage on load
document.addEventListener('DOMContentLoaded', () => {
    const saved = localStorage.getItem('saffraflix_mood');
    if (saved) selectMood(saved);
});
