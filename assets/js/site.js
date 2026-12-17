// BeautyPro - Scripts do Front-end Público (Pesquisa Inteligente, Assistente em Etapas e Agendamento)
(function () {
  'use strict';

  const normText = s => String(s ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const escHtml = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const SYN_GROUPS = [
    ['unha', 'unhas', 'mao', 'maos', 'pe', 'pes', 'manicure', 'pedicure', 'esmalte', 'esmaltacao', 'gel', 'cuticula', 'cutilagem'],
    ['corte', 'cortar', 'franja', 'pontas', 'bordado', 'visagismo'],
    ['escova', 'secar', 'chapinha', 'babyliss', 'modelar', 'modelada', 'liso', 'penteado', 'styling'],
    ['coloracao', 'tinta', 'pintar', 'cor', 'loiro', 'mecha', 'mechas', 'luzes', 'iluminada', 'raiz', 'colorimetria'],
    ['hidratacao', 'hidratar', 'tratamento', 'nutricao', 'reconstrucao', 'cronograma', 'brilho', 'capilar'],
    ['maquiagem', 'make', 'festa', 'noiva', 'madrinha', 'formatura', 'pele', 'glow', 'producao'],
  ];

  function smartMatchItem(query, text, price, dur) {
    const q = normText(query).trim();
    if (!q) return true;

    const priceMatch = q.match(/(?:ate|menos de|maximo|r\$)\s*(\d{2,4})/);
    if (priceMatch && price > parseFloat(priceMatch[1])) return false;
    if ((q.includes('barato') || q.includes('economico')) && price > 95) return false;
    if ((q.includes('rapido') || q.includes('express')) && dur > 50) return false;

    const stop = new Set(['de', 'da', 'do', 'para', 'com', 'quero', 'fazer', 'ate', 'reais', 'min', 'barato', 'economico', 'rapido', 'express']);
    const tokens = q.split(/\s+/).filter(w => w.length >= 2 && !stop.has(w) && !/^\d+$/.test(w));
    if (!tokens.length) return true;

    const words = normText(text).split(/[^a-z0-9]+/).filter(Boolean);
    const hasWord = needle => words.some(w => w === needle || (needle.length >= 4 && w.startsWith(needle)));

    return tokens.every(tk => {
      if (hasWord(tk)) return true;
      for (const g of SYN_GROUPS) {
        if (g.some(w => w === tk || (tk.length >= 4 && w.startsWith(tk)))) {
          if (g.some(w => hasWord(w))) return true;
        }
      }
      return false;
    });
  }

  // Navegação e menu responsivo
  const nav = document.getElementById('nav');
  if (nav) {
    const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 10);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }
  const navToggle = document.querySelector('.nav-toggle');
  if (navToggle) {
    navToggle.addEventListener('click', () => document.body.classList.toggle('menu-open'));
  }
  document.querySelectorAll('.nav-links a').forEach(a => {
    a.addEventListener('click', () => document.body.classList.remove('menu-open'));
  });

  // Notificações (toasts)
  document.querySelectorAll('.toast').forEach((t, i) => {
    setTimeout(() => t.classList.add('hide'), 4500 + i * 400);
    t.addEventListener('click', () => t.classList.add('hide'));
  });

  // Máscara de telefone
  document.querySelectorAll('[data-mask="phone"]').forEach(inp => {
    inp.addEventListener('input', () => {
      let v = inp.value.replace(/\D/g, '').slice(0, 11);
      if (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, '($1) $2-$3');
      else if (v.length > 6) v = v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
      else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
      else if (v.length) v = v.replace(/^(\d*)/, '($1');
      inp.value = v;
    });
  });

  // Contador de limite de caracteres
  document.querySelectorAll('[data-counter]').forEach(inp => {
    const max = parseInt(inp.getAttribute('maxlength'), 10);
    if (!max) return;
    const badge = document.querySelector(`.char-count[data-for="${inp.id}"]`);
    const sync = () => {
      if (inp.value.length > max) inp.value = inp.value.slice(0, max);
      if (badge) {
        badge.textContent = `${inp.value.length}/${max}`;
        badge.classList.toggle('at-limit', inp.value.length >= max);
      }
    };
    inp.addEventListener('input', sync);
    sync();
  });

  document.querySelectorAll('img').forEach(img => {
    img.addEventListener('error', () => img.classList.add('img-broken'), { once: true });
  });

  // Pré-visualização de foto de perfil (Cliente)
  document.querySelectorAll('input[type=file][data-preview]').forEach(inp => {
    inp.addEventListener('change', () => {
      const f = inp.files[0];
      const box = document.getElementById(inp.dataset.preview);
      if (f && box) box.innerHTML = `<img src="${URL.createObjectURL(f)}" alt="">`;
    });
  });

  // Pré-visualização instantânea do tema de cores
  document.querySelectorAll('[data-theme-preview]').forEach(card => {
    card.addEventListener('click', () => {
      document.querySelectorAll('[data-theme-preview]').forEach(c => c.classList.remove('active'));
      card.classList.add('active');
      const r = document.documentElement.style;
      if (card.dataset.p)    r.setProperty('--primary', card.dataset.p);
      if (card.dataset.prgb) r.setProperty('--primary-rgb', card.dataset.prgb);
      if (card.dataset.d)    r.setProperty('--dark', card.dataset.d);
      if (card.dataset.drgb) r.setProperty('--dark-rgb', card.dataset.drgb);
      if (card.dataset.bg)   r.setProperty('--bg', card.dataset.bg);
      if (card.dataset.soft) r.setProperty('--soft', card.dataset.soft);
      if (card.dataset.line) r.setProperty('--line', card.dataset.line);
    });
  });

  initTabs();
  initWizardForms();
  initSmartSearch();
  initCatalogFilter('#svc-filter-input', '#svc-cat-pills', '#svc-catalog [data-svc-item]', '[data-cat-block]', '#svc-no-match');
  initBooking();

  // ---------------------------------------------------------------- Abas
  function initTabs() {
    document.querySelectorAll('[data-tabs]').forEach(wrap => {
      const btns = wrap.querySelectorAll('[data-tab-btn]');
      const panes = wrap.querySelectorAll('[data-tab-pane]');
      btns.forEach(btn => btn.addEventListener('click', () => {
        const target = btn.dataset.tabBtn;
        btns.forEach(b => b.classList.toggle('active', b === btn));
        panes.forEach(p => { p.hidden = p.dataset.tabPane !== target; });
      }));
    });
  }

  // ---------------------------------------------------------------- Assistente de formulários em etapas
  function initWizardForms() {
    document.querySelectorAll('[data-wizard]').forEach(root => {
      const form = root.tagName === 'FORM' ? root : root.querySelector('form');
      if (form) form.setAttribute('novalidate', 'novalidate');

      const label = document.getElementById('wiz-label') || root.querySelector('[data-wlabel]');
      const panes = [...root.querySelectorAll('[data-wpane]')];
      const steps = [...root.querySelectorAll('[data-wstep]')];
      const total = panes.length;

      const go = step => {
        panes.forEach(p => p.classList.toggle('active', +p.dataset.wpane === step));
        steps.forEach(li => {
          li.classList.toggle('active', +li.dataset.wstep === step);
          li.classList.toggle('done', +li.dataset.wstep < step);
        });
        if (label) label.textContent = `Etapa ${step} de ${total}`;
      };

      steps.forEach(li => li.addEventListener('click', () => {
        if (li.dataset.free === '1' || li.classList.contains('done')) go(+li.dataset.wstep);
      }));

      root.querySelectorAll('[data-wnext]').forEach(btn => btn.addEventListener('click', e => {
        e.preventDefault();
        const curPane = btn.closest('[data-wpane]');
        if (curPane) {
          for (const inp of curPane.querySelectorAll('input,select,textarea')) {
            if (!inp.checkValidity()) { inp.reportValidity(); return; }
          }
        }
        go(+btn.dataset.wnext);
      }));

      root.querySelectorAll('[data-wprev]').forEach(btn => btn.addEventListener('click', e => {
        e.preventDefault();
        go(+btn.dataset.wprev);
      }));

      if (form) {
        form.addEventListener('submit', e => {
          for (const pane of panes) {
            for (const inp of pane.querySelectorAll('input,select,textarea')) {
              if (!inp.checkValidity()) {
                e.preventDefault();
                go(+pane.dataset.wpane);
                setTimeout(() => inp.reportValidity(), 30);
                return;
              }
            }
          }
        });
      }
    });
  }

  // ---------------------------------------------------------------- Pesquisa Inteligente (Autocomplete)
  function initSmartSearch() {
    document.querySelectorAll('[data-smart-search]').forEach(root => {
      const endpoint = root.dataset.smartSearch;
      const showSalon = root.dataset.showSalon === '1';
      const inp = root.querySelector('.ss-input');
      const clearBtn = root.querySelector('.ss-clear');
      const runBtn = root.querySelector('.ss-submit');
      const box = root.querySelector('.ss-results');
      if (!inp || !box) return;

      let timer = null;
      let lastFirstUrl = null;

      const run = q => {
        if (clearBtn) clearBtn.hidden = !q.length;
        if (!q.trim()) { box.hidden = true; lastFirstUrl = null; return; }

        fetch(`${endpoint}?` + new URLSearchParams({ q }))
          .then(r => r.json())
          .then(data => {
            const svcs = data.services || [];
            const pros = data.professionals || [];
            lastFirstUrl = svcs[0]?.book_url || pros[0]?.url || null;

            if (!svcs.length && !pros.length) {
              box.innerHTML = `<div class="ss-empty">Nenhum serviço encontrado para "<strong>${escHtml(q)}</strong>". Tente termos como <em>corte, escova, coloração, manicure, maquiagem</em> ou <em>até 100</em>.</div>`;
              box.hidden = false;
              return;
            }
            let html = '';
            if (svcs.length) {
              html += `<div class="ss-group-title">Serviços disponíveis (${svcs.length})</div>`;
              html += svcs.map(s => `
                <a class="ss-item" href="${escHtml(s.book_url)}">
                  <div class="ss-item-main">
                    <strong>${escHtml(s.name)}</strong>
                    <span>${escHtml(s.category)} · ${s.duration_min} min${showSalon ? ' · ' + escHtml(s.salon_name) : ''}${s.location ? ' · ' + escHtml(s.location) : ''}</span>
                  </div>
                  <div class="ss-item-right">
                    <b>${escHtml(s.price_fmt)}</b>
                    <em class="ss-cta">Agendar →</em>
                  </div>
                </a>`).join('');
            }
            if (pros.length) {
              html += `<div class="ss-group-title">Profissionais</div>`;
              html += pros.map(p => `
                <a class="ss-item" href="${escHtml(p.url)}">
                  <div class="ss-item-main">
                    <strong>${escHtml(p.name)} · ${escHtml(p.role)}</strong>
                    <span>${escHtml(p.specialties || p.salon_name)}${p.location ? ' · ' + escHtml(p.location) : ''}</span>
                  </div>
                  <div class="ss-item-right"><em class="ss-cta">Ver horários →</em></div>
                </a>`).join('');
            }
            box.innerHTML = html;
            box.hidden = false;
          })
          .catch(() => { box.hidden = true; });
      };

      inp.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => run(inp.value), 120);
      });
      inp.addEventListener('focus', () => { if (inp.value.trim()) run(inp.value); });
      inp.addEventListener('keydown', e => {
        if (e.key === 'Enter') {
          e.preventDefault();
          if (lastFirstUrl && !box.hidden) window.location.href = lastFirstUrl;
          else run(inp.value);
        }
      });

      if (runBtn) runBtn.addEventListener('click', () => {
        if (inp.value.trim()) run(inp.value);
        else inp.focus();
      });

      if (clearBtn) clearBtn.addEventListener('click', () => {
        inp.value = '';
        clearBtn.hidden = true;
        box.hidden = true;
        inp.focus();
      });

      root.querySelectorAll('.ss-chips button').forEach(chip => {
        chip.addEventListener('click', e => {
          e.preventDefault();
          inp.value = chip.dataset.q || '';
          run(inp.value);
        });
      });

      document.addEventListener('click', e => {
        if (!root.contains(e.target)) box.hidden = true;
      });
    });
  }

  // ---------------------------------------------------------------- Filtro de catálogo
  function initCatalogFilter(inputSel, pillsSel, itemSel, blockSel, emptySel) {
    const inp = document.querySelector(inputSel);
    const pillsWrap = document.querySelector(pillsSel);
    if (!inp && !pillsWrap) return;

    let activeCat = pillsWrap?.querySelector('.pill.active')?.dataset.cat || '';

    const apply = () => {
      const q = inp ? inp.value : '';
      let visibleCount = 0;
      document.querySelectorAll(itemSel).forEach(el => {
        const catOk = !activeCat || el.dataset.cat === activeCat;
        const price = parseFloat(el.dataset.price || el.dataset.rawPrice || '0');
        const dur = parseInt(el.dataset.dur || el.dataset.duration || '60', 10);
        const qOk = smartMatchItem(q, el.dataset.text || '', price, dur);
        const show = catOk && qOk;
        el.hidden = !show;
        if (show) visibleCount++;
      });
      document.querySelectorAll(blockSel).forEach(blk => {
        const anyVisible = [...blk.querySelectorAll(itemSel)].some(i => !i.hidden);
        blk.hidden = !anyVisible;
      });
      const emptyEl = document.querySelector(emptySel);
      if (emptyEl) emptyEl.hidden = visibleCount > 0;
    };

    if (inp) inp.addEventListener('input', apply);
    if (pillsWrap) {
      pillsWrap.querySelectorAll('.pill').forEach(btn => btn.addEventListener('click', e => {
        e.preventDefault();
        pillsWrap.querySelectorAll('.pill').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        activeCat = btn.dataset.cat || '';
        apply();
      }));
    }
    apply();
  }

  // ---------------------------------------------------------------- Fluxo de Agendamento em 4 Etapas
  function initBooking() {
    const root = document.getElementById('booking');
    if (!root) return;

    initCatalogFilter('#bk-search', '#bk-pills', '#booking .service-opt', '#booking [data-bk-group]', '#bk-empty');

    const state = { service: null, pro: null, date: null, time: null };
    const ignore = root.dataset.ignore || 0;
    const $ = s => root.querySelector(s);
    const stepCounter = document.getElementById('step-counter');
    const crumb = document.getElementById('bk-crumb');
    const api = (action, params) => fetch(`${BP.base}api/${action}?` + new URLSearchParams(params)).then(r => r.json());

    function updateCrumb() {
      if (!crumb) return;
      const parts = [];
      if (state.service) parts.push(`<strong>${escHtml(state.service.name)}</strong> (${escHtml(state.service.price)})`);
      if (state.pro) parts.push(`Profissional: <strong>${escHtml(state.pro.name)}</strong>`);
      if (state.date) parts.push(`Data: <strong>${escHtml(state.date.label)}${state.time ? ' · ' + escHtml(state.time) : ''}</strong>`);
      crumb.innerHTML = parts.join(' <span class="sep">·</span> ');
      crumb.hidden = parts.length === 0;
    }

    function go(step) {
      root.querySelectorAll('.step-panel').forEach(p => p.classList.toggle('active', +p.dataset.panel === step));
      root.querySelectorAll('.steps li').forEach(li => {
        li.classList.toggle('active', +li.dataset.step === step);
        li.classList.toggle('done', +li.dataset.step < step);
      });
      if (stepCounter) stepCounter.textContent = `Etapa ${step} de 4`;
      updateCrumb();
      if (window.innerWidth < 900) root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    root.querySelectorAll('[data-go]').forEach(b => b.addEventListener('click', e => {
      e.preventDefault();
      go(+b.dataset.go);
    }));
    root.querySelectorAll('.steps li').forEach(li => li.addEventListener('click', () => {
      if (li.classList.contains('done')) go(+li.dataset.step);
    }));

    root.querySelectorAll('.service-opt').forEach(btn => {
      btn.addEventListener('click', e => {
        e.preventDefault();
        selectService(btn);
      });
    });

    function selectService(btn) {
      root.querySelectorAll('.service-opt').forEach(b => b.classList.remove('selected'));
      btn.classList.add('selected');
      state.service = {
        id: btn.dataset.id,
        name: btn.dataset.name,
        price: btn.dataset.price,
        duration: btn.dataset.duration,
      };
      state.pro = null;
      state.time = null;
      loadPros();
      go(2);
    }

    function loadPros() {
      const list = $('#pro-list');
      if (!list) return;
      list.innerHTML = '<p class="muted">Carregando profissionais disponíveis…</p>';
      api('profissionais', { service: state.service.id }).then(data => {
        const pros = data.professionals || [];
        if (!pros.length) {
          list.innerHTML = '<p class="muted">Nenhum profissional disponível para este serviço no momento.</p>';
          return;
        }
        const any = `<button type="button" class="option pro-opt" data-id="0" data-name="Sem preferência">
            <div class="avatar any">★</div><strong>Sem preferência</strong><span>Exibe todos os horários livres</span></button>`;
        list.innerHTML = (pros.length > 1 ? any : '') + pros.map(p => `
          <button type="button" class="option pro-opt" data-id="${p.id}" data-name="${escHtml(p.name)}">
            <div class="avatar">${p.photo ? `<img src="${escHtml(p.photo)}" alt="">` : escHtml(p.initials)}</div>
            <strong>${escHtml(p.name)}</strong>
            <span>${escHtml(p.role || '')}</span>
            ${p.location ? `<span class="pro-loc">${escHtml(p.location)}</span>` : ''}
          </button>`).join('');

        list.querySelectorAll('.pro-opt').forEach(b => b.addEventListener('click', e => {
          e.preventDefault();
          list.querySelectorAll('.pro-opt').forEach(x => x.classList.remove('selected'));
          b.classList.add('selected');
          state.pro = { id: b.dataset.id, name: b.dataset.name };
          state.time = null;
          loadDays();
          go(3);
        }));

        const pre = root.dataset.prePro;
        if (pre && pre !== '0') {
          const b = list.querySelector(`.pro-opt[data-id="${pre}"]`);
          root.dataset.prePro = '0';
          if (b) b.click();
        }
      });
    }

    function loadDays() {
      const box = $('#day-list');
      if (!box) return;
      api('dias', { service: state.service.id, professional: state.pro.id }).then(d => {
        const days = d.days || [];
        box.innerHTML = days.map(day => `
          <button type="button" class="day ${day.open ? '' : 'closed'}" data-date="${day.date}" ${day.open ? '' : 'disabled'}
                  data-label="${day.wd}, ${day.day}/${day.month}">
            <span>${day.wd}</span><strong>${day.day}</strong><span>${day.month}</span>
          </button>`).join('');

        box.querySelectorAll('.day:not(.closed)').forEach(b => b.addEventListener('click', e => {
          e.preventDefault();
          box.querySelectorAll('.day').forEach(x => x.classList.remove('selected'));
          b.classList.add('selected');
          state.date = { value: b.dataset.date, label: b.dataset.label };
          state.time = null;
          updateCrumb();
          loadSlots();
        }));

        const first = (state.date && box.querySelector(`.day[data-date="${state.date.value}"]`)) || box.querySelector('.day:not(.closed)');
        if (first) first.click();
      });
    }

    function loadSlots() {
      const box = $('#slot-list');
      if (!box) return;
      box.innerHTML = '<p class="muted">Consultando horários disponíveis…</p>';
      api('horarios', { service: state.service.id, professional: state.pro.id, date: state.date.value, ignore }).then(d => {
        const slots = d.slots || [];
        if (!slots.length) {
          box.innerHTML = '<p class="muted">Sem horários livres nesta data. Escolha outro dia acima.</p>';
          return;
        }
        const groups = [
          ['Manhã', slots.filter(t => t < '12:00')],
          ['Tarde', slots.filter(t => t >= '12:00' && t < '18:00')],
          ['Noite', slots.filter(t => t >= '18:00')],
        ].filter(([, arr]) => arr.length > 0);

        box.innerHTML = groups.map(([title, arr]) => `
          <div class="slot-period">
            <h4>${title}</h4>
            <div class="slots">${arr.map(t => `<button type="button" class="slot" data-time="${t}">${t}</button>`).join('')}</div>
          </div>`).join('');

        box.querySelectorAll('.slot').forEach(b => b.addEventListener('click', e => {
          e.preventDefault();
          box.querySelectorAll('.slot').forEach(x => x.classList.remove('selected'));
          b.classList.add('selected');
          state.time = b.dataset.time;
          showConfirm();
          go(4);
        }));
      });
    }

    function showConfirm() {
      $('#f-service').value = state.service.id;
      $('#f-pro').value = state.pro.id;
      $('#f-date').value = state.date.value;
      $('#f-time').value = state.time;
      $('#confirm-box').innerHTML = `
        <div><span>Serviço</span><strong>${escHtml(state.service.name)}</strong></div>
        <div><span>Duração média</span><strong>${escHtml(state.service.duration)} minutos</strong></div>
        <div><span>Profissional</span><strong>${escHtml(state.pro.name)}</strong></div>
        <div><span>Data e horário</span><strong>${escHtml(state.date.label)} às ${escHtml(state.time)}</strong></div>
        <div><span>Valor</span><strong>${escHtml(state.service.price)}</strong></div>`;
    }

    const form = $('#booking-form');
    if (form) {
      form.addEventListener('submit', e => {
        if (!state.time) { e.preventDefault(); go(3); return; }
        if (e.submitter) {
          e.submitter.disabled = true;
          e.submitter.textContent = 'Processando reserva…';
        }
      });
    }

    const pre = root.dataset.preService;
    if (pre && pre !== '0') {
      const b = root.querySelector(`.service-opt[data-id="${pre}"]`);
      if (b) selectService(b);
    }
  }
})();
