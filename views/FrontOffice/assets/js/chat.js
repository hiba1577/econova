/**
 * Vivi — Assistant IA Vivora
 * Floating chat bubble, bottom-right of every FrontOffice page.
 */
(function () {
  'use strict';

  /* ── DOM references ──────────────────────────────────── */
  var bubble   = document.getElementById('vivi-bubble');
  var fenetre  = document.getElementById('vivi-fenetre');
  var messages = document.getElementById('vivi-messages');
  var input    = document.getElementById('vivi-input');
  var sendBtn  = document.getElementById('vivi-send');
  var closeBtn = document.getElementById('vivi-close');
  var clearBtn = document.getElementById('vivi-clear');
  var badge    = document.getElementById('vivi-badge');

  if (!bubble) return;

  var ENDPOINT  = 'assistant-chat.php';
  var ouverte   = false;
  var enAttente = false;

  /* ── Open / close ────────────────────────────────────── */
  function ouvrir() {
    ouverte = true;
    fenetre.hidden = false;
    fenetre.setAttribute('aria-hidden', 'false');
    bubble.setAttribute('aria-expanded', 'true');
    badge.hidden = true;
    input.focus();
    // Show start of last message, not the bottom
    scrollDebutDernier();
  }

  function fermer() {
    ouverte = false;
    fenetre.hidden = true;
    fenetre.setAttribute('aria-hidden', 'true');
    bubble.setAttribute('aria-expanded', 'false');
    bubble.focus();
  }

  bubble.addEventListener('click', function () { ouverte ? fermer() : ouvrir(); });
  bubble.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); ouverte ? fermer() : ouvrir(); }
  });
  closeBtn.addEventListener('click', fermer);

  /* ── Send message ────────────────────────────────────── */
  function envoyer() {
    var texte = input.value.trim();
    if (texte === '' || enAttente) return;

    ajouterMessage('user', texte);
    input.value = '';
    input.setAttribute('disabled', 'true');
    sendBtn.setAttribute('disabled', 'true');
    enAttente = true;

    var indicateur = ajouterIndicateur();

    fetch(ENDPOINT, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify({ message: texte })
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      indicateur.remove();
      var texteReponse = data.erreur ? ('⚠️ ' + data.erreur) : (data.reponse || '…');
      var msgEl = ajouterMessage('assistant', texteReponse);
      // Scroll so the TOP of the new answer is visible
      scrollDebutElement(msgEl);
    })
    .catch(function () {
      indicateur.remove();
      ajouterMessage('assistant', '⚠️ Impossible de joindre l\'assistant. Vérifiez votre connexion.');
    })
    .finally(function () {
      input.removeAttribute('disabled');
      sendBtn.removeAttribute('disabled');
      enAttente = false;
      input.focus();
    });
  }

  sendBtn.addEventListener('click', envoyer);
  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); envoyer(); }
  });

  /* ── Clear conversation ──────────────────────────────── */
  clearBtn.addEventListener('click', function () {
    fetch(ENDPOINT + '?action=effacer', { method: 'POST' });
    messages.innerHTML = '';
    ajouterMessage('assistant', 'Conversation effacée. Comment puis-je vous aider ?');
  });

  /* ── Message rendering ───────────────────────────────── */
  /**
   * Renders a message bubble and returns the DOM element.
   * Supports:
   *   **bold**, *italic*, newlines → <br>
   *   [label](url)  → <a href="url" class="vivi-lien">label</a>
   *   <a href="...">...</a>  → kept as-is (safe, from our own server)
   */
  function ajouterMessage(role, texte) {
    var div = document.createElement('div');
    div.className = 'vivi-msg vivi-msg--' + role;
    div.setAttribute('role', 'listitem');

    var html = rendreMd(texte);

    div.innerHTML = (role === 'assistant'
      ? '<span class="vivi-avatar" aria-hidden="true">🤖</span>'
      : '')
      + '<span class="vivi-bubble-msg">' + html + '</span>';

    messages.appendChild(div);

    if (!ouverte && role === 'assistant') badge.hidden = false;

    return div;
  }

  function rendreMd(texte) {
    // 1. Allow safe <a href> tags from server (our own links)
    //    Extract them, replace with placeholders, then process the rest
    var liens = [];
    var t = texte.replace(/<a\s+href="([^"]*)"(?:[^>]*)>([\s\S]*?)<\/a>/gi, function (_, href, label) {
      var idx = liens.length;
      liens.push({ href: href, label: label });
      return '\x00LIEN' + idx + '\x00';
    });

    // 2. Escape remaining HTML
    t = t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    // 3. Markdown-style [label](url)
    t = t.replace(/\[([^\]]+)\]\(([^)]+)\)/g, function (_, label, url) {
      return '<a href="' + url + '" class="vivi-lien">' + label + '</a>';
    });

    // 4. **bold** and *italic*
    t = t.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    t = t.replace(/\*(.+?)\*/g, '<em>$1</em>');

    // 5. Newlines → <br>
    t = t.replace(/\n/g, '<br>');

    // 6. Restore server-provided <a> links
    t = t.replace(/\x00LIEN(\d+)\x00/g, function (_, idx) {
      var l = liens[parseInt(idx, 10)];
      return '<a href="' + l.href + '" class="vivi-lien">' + l.label + '</a>';
    });

    return t;
  }

  function ajouterIndicateur() {
    var div = document.createElement('div');
    div.className = 'vivi-msg vivi-msg--assistant vivi-msg--loading';
    div.setAttribute('aria-label', 'Vivi réfléchit…');
    div.innerHTML = '<span class="vivi-avatar" aria-hidden="true">🤖</span>'
      + '<span class="vivi-bubble-msg"><span class="vivi-dots">'
      + '<span></span><span></span><span></span></span></span>';
    messages.appendChild(div);
    scrollBas();
    return div;
  }

  /* ── Scroll helpers ──────────────────────────────────── */

  // Scroll so the START of `el` is at the top of the messages area
  function scrollDebutElement(el) {
    if (!el) return;
    // Use requestAnimationFrame so the element is fully laid out
    requestAnimationFrame(function () {
      var offsetTop = el.offsetTop;
      messages.scrollTo({ top: offsetTop, behavior: 'smooth' });
    });
  }

  // Show start of the last assistant message in the list
  function scrollDebutDernier() {
    var items = messages.querySelectorAll('.vivi-msg--assistant');
    if (items.length) {
      scrollDebutElement(items[items.length - 1]);
    } else {
      messages.scrollTop = 0;
    }
  }

  // Jump to absolute bottom (used only while typing indicator is live)
  function scrollBas() {
    messages.scrollTop = messages.scrollHeight;
  }

  /* ── Welcome message ─────────────────────────────────── */
  if (messages.children.length === 0) {
    ajouterMessage(
      'assistant',
      'Bonjour ! Je suis **Vivi**, votre assistante Vivora. 👋\n'
      + 'Je peux vous orienter vers :\n'
      + '[Rendez-vous](rendez-vous.php?c=professionnel) · '
      + '[Faire un don](faire-don.php) · '
      + '[Activités](activites.php) · '
      + '[Événements](evenements.php)\n'
      + 'Comment puis-je vous aider ?'
    );
  }

})();
