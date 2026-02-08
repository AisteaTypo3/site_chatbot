(function () {
  function initChatbot(el) {
    const api = el.getAttribute('data-api');
    const csrf = el.getAttribute('data-csrf');
    const title = el.getAttribute('data-title') || 'Chat';
    const assistantName = el.getAttribute('data-assistant-name') || title;
    const assistantStatus = el.getAttribute('data-assistant-status') || 'Online';
    const greeting = el.getAttribute('data-greeting') || '';
    const form = el.querySelector('.sitechatbot__form');
    const input = el.querySelector('.sitechatbot__input');
    const messages = el.querySelector('.sitechatbot__messages');
    const button = el.querySelector('.sitechatbot__button');
    const panel = el.querySelector('.sitechatbot__panel');
    const launcher = el.querySelector('.sitechatbot__launcher');
    const closeBtn = el.querySelector('.sitechatbot__close');
    const resetBtn = el.querySelector('.sitechatbot__reset');
    const chips = el.querySelectorAll('.sitechatbot__chip');
    const storageKey = 'sitechatbot_history';
    const titleEl = el.querySelector('.sitechatbot__title');
    const statusText = el.querySelector('.sitechatbot__status-text');
    const avatarEl = el.querySelector('.sitechatbot__avatar');

    function escapeHtml(value) {
      return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function sanitizeHtml(raw) {
      const allowed = new Set(['UL', 'OL', 'LI', 'BR', 'P', 'STRONG', 'EM']);
      const container = document.createElement('div');
      container.innerHTML = raw;
      const walker = document.createTreeWalker(container, NodeFilter.SHOW_ELEMENT, null, false);
      const nodes = [];
      while (walker.nextNode()) nodes.push(walker.currentNode);
      nodes.forEach(function (node) {
        if (!allowed.has(node.nodeName)) {
          const text = document.createTextNode(node.textContent || '');
          node.parentNode && node.parentNode.replaceChild(text, node);
          return;
        }
        const attrs = Array.from(node.attributes || []);
        attrs.forEach(function (attr) {
          node.removeAttribute(attr.name);
        });
      });
      return container.innerHTML;
    }

    function addMessage(text, type, html) {
      const div = document.createElement('div');
      div.className = 'sitechatbot__message ' + (type ? 'sitechatbot__message--' + type : '');
      const bubble = document.createElement('div');
      bubble.className = 'sitechatbot__bubble';
      if (html) {
        bubble.innerHTML = html;
      } else {
        bubble.textContent = text;
      }
      div.appendChild(bubble);
      messages.appendChild(div);
      messages.scrollTop = messages.scrollHeight;
      persistHistory();
    }

    function addTyping() {
      const div = document.createElement('div');
      div.className = 'sitechatbot__message sitechatbot__message--assistant sitechatbot__typing';
      const bubble = document.createElement('div');
      bubble.className = 'sitechatbot__bubble sitechatbot__bubble--typing';
      bubble.innerHTML = '<span></span><span></span><span></span>';
      div.appendChild(bubble);
      messages.appendChild(div);
      messages.scrollTop = messages.scrollHeight;
      return div;
    }

    function persistHistory() {
      const items = [];
      messages.querySelectorAll('.sitechatbot__message').forEach(function (msg) {
        const role = msg.classList.contains('sitechatbot__message--user') ? 'user' : 'assistant';
        const bubble = msg.querySelector('.sitechatbot__bubble');
        if (!bubble) return;
        const text = bubble.textContent || '';
        if (text.trim() === '…') return;
        const hasLinks = bubble.querySelector('a') || bubble.querySelector('ul');
        if (hasLinks) {
          items.push({ role: role, html: bubble.innerHTML });
        } else {
          items.push({ role: role, text: text });
        }
      });
      try {
        localStorage.setItem(storageKey, JSON.stringify(items));
      } catch (e) {}
    }

    function loadHistory() {
      try {
        const raw = localStorage.getItem(storageKey);
        if (!raw) return false;
        const items = JSON.parse(raw);
        if (!Array.isArray(items) || items.length === 0) return false;
        items.forEach(function (item) {
          if (item.html) {
            addMessage('', item.role, item.html);
          } else {
            addMessage(item.text, item.role);
          }
        });
        return true;
      } catch (e) {
        return false;
      }
    }

    function togglePanel(open) {
      const isOpen = open !== undefined ? open : panel.getAttribute('aria-hidden') === 'true';
      panel.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
      launcher.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      if (isOpen) {
        el.classList.add('is-open');
      } else {
        el.classList.remove('is-open');
      }
    }

    launcher.addEventListener('click', function () {
      togglePanel();
      if (panel.getAttribute('aria-hidden') === 'false') {
        input.focus();
      }
    });

    closeBtn.addEventListener('click', function () {
      togglePanel(false);
    });

    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        messages.innerHTML = '';
        try {
          localStorage.removeItem(storageKey);
        } catch (e) {}
        if (greeting) {
          addMessage(greeting, 'assistant');
        }
      });
    }

    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        input.value = chip.getAttribute('data-q') || '';
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
      });
    });

    if (!loadHistory() && greeting) {
      addMessage(greeting, 'assistant');
    }
    if (titleEl) {
      titleEl.textContent = assistantName;
    }
    if (statusText) {
      statusText.textContent = assistantStatus;
    }
    if (avatarEl && assistantName) {
      avatarEl.textContent = assistantName.trim().charAt(0).toUpperCase();
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      const question = input.value.trim();
      if (!question) {
        return;
      }
      addMessage(question, 'user');
      input.value = '';
      button.disabled = true;
      const typing = addTyping();

      fetch(api, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          question: question,
          csrfToken: csrf
        })
      })
        .then(function (res) {
          return res.json();
        })
        .then(function (data) {
          typing.remove();
          if (data.error) {
            addMessage('Fehler: ' + data.error, 'assistant');
            return;
          }
          if (data.sources && Array.isArray(data.sources) && data.sources.length > 0) {
            const rawAnswer = String(data.answer || 'Keine Antwort.');
            const cleanedAnswer = rawAnswer
              .replace(/Quellen:\s*([\s\S]*)$/i, '')
              .replace(/Quellen\s*$/i, '')
              .trim();
            const hasHtml = /<\/(ul|ol|li|p|br|strong|em)\b/i.test(cleanedAnswer);
            const answer = hasHtml
              ? sanitizeHtml(cleanedAnswer || 'Keine Antwort.')
              : escapeHtml(cleanedAnswer || 'Keine Antwort.');
            const items = data.sources
              .map(function (s) {
                const title = escapeHtml(s.title || s.url || 'Quelle');
                const url = escapeHtml(s.url || '#');
                let host = '';
                try {
                  host = new URL(url).hostname;
                } catch (e) {}
                const favicon = host ? 'https://www.google.com/s2/favicons?sz=64&domain=' + host : '';
                const icon = favicon
                  ? '<img class="sitechatbot__source-icon" src="' + favicon + '" alt="" loading="lazy" />'
                  : '';
                return '<a class="sitechatbot__source-chip" href="' + url + '" target="_blank" rel="noopener">' + icon + '<span>' + title + '</span></a>';
              })
              .join('');
            const debug = data.debug && data.debug.mode
              ? '<div class="sitechatbot__debug">Debug: ' +
                  escapeHtml(String(data.debug.mode)) +
                  ' (' + escapeHtml(String(data.debug.reason || '')) + ')' +
                  ' score=' + escapeHtml(String(data.debug.score ?? '')) +
                '</div>'
              : '';
            const html =
              '<div>' + answer + '</div>' +
              '<div style="margin-top:8px;font-weight:600;font-size:12px;color:#6e6e73">Quellen</div>' +
              '<div class="sitechatbot__sources">' + items + '</div>' +
              debug;
            addMessage('', 'assistant', html);
          } else {
            let text = data.answer || 'Keine Antwort.';
            if (data.debug && data.debug.mode) {
              text += '\n\n[Debug] ' + data.debug.mode + ' (' + (data.debug.reason || '') + ') score=' + (data.debug.score ?? '');
            }
            addMessage(text, 'assistant');
          }
        })
        .catch(function () {
          typing.remove();
          addMessage('Fehler beim Abruf der Antwort.', 'assistant');
        })
        .finally(function () {
          button.disabled = false;
        });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const widgets = document.querySelectorAll('.sitechatbot');
    widgets.forEach(initChatbot);
  });
})();
