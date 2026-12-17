// BeautyPro - Scripts do Painel Administrativo e Portal Técnico do Profissional
(function () {
  'use strict';

  // Modais
  document.querySelectorAll('[data-modal]').forEach(b => {
    b.addEventListener('click', e => {
      e.preventDefault();
      const target = document.getElementById(b.dataset.modal);
      if (target) target.classList.add('open');
    });
  });
  document.querySelectorAll('.modal').forEach(m => {
    m.addEventListener('click', e => {
      if (e.target === m || e.target.closest('[data-close]')) m.classList.remove('open');
    });
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open'));
  });

  // Abas internas ([data-tabs])
  document.querySelectorAll('[data-tabs]').forEach(wrap => {
    const btns = wrap.querySelectorAll('[data-tab-btn]');
    const panes = wrap.querySelectorAll('[data-tab-pane]');
    btns.forEach(btn => btn.addEventListener('click', e => {
      e.preventDefault();
      const target = btn.dataset.tabBtn;
      btns.forEach(b => b.classList.toggle('active', b === btn));
      panes.forEach(p => { p.hidden = p.dataset.tabPane !== target; });
    }));
  });

  // Notificações flash
  document.querySelectorAll('.flash-wrap .flash').forEach(f => {
    setTimeout(() => f.classList.add('hide'), 5000);
  });

  // Exibição condicional de método de pagamento ao concluir atendimento
  document.querySelectorAll('.status-form').forEach(f => {
    const st = f.querySelector('[name=status]');
    const pay = f.querySelector('.pay');
    if (st && pay) {
      st.addEventListener('change', () => { pay.hidden = st.value !== 'concluido'; });
    }
  });

  // Valor sugerido ao selecionar procedimento em novo agendamento
  const ns = document.getElementById('new-service');
  const np = document.getElementById('new-price');
  if (ns && np) {
    ns.addEventListener('change', () => {
      const p = ns.selectedOptions[0]?.dataset.price;
      np.value = p ? Number(p).toFixed(2).replace('.', ',') : '';
    });
  }

  // Máscara de telefone
  document.querySelectorAll('[data-mask="phone"]').forEach(inp => {
    inp.addEventListener('input', () => {
      let v = inp.value.replace(/\D/g, '').slice(0, 11);
      if (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, '($1) $2-$3');
      else if (v.length > 6) v = v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
      else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
      inp.value = v;
    });
  });

  // Pré-visualização de paleta de cores
  const hexToRgb = h => [1, 3, 5].map(i => parseInt(h.substr(i, 2), 16)).join(', ');
  const applyColor = inp => {
    document.documentElement.style.setProperty(inp.dataset.var, inp.value);
    document.documentElement.style.setProperty(inp.dataset.var + '-rgb', hexToRgb(inp.value));
    const code = inp.parentElement.querySelector('code');
    if (code) code.textContent = inp.value;
  };
  document.querySelectorAll('input[type=color][data-var]').forEach(inp => {
    inp.addEventListener('input', () => applyColor(inp));
  });
  document.querySelectorAll('.swatch').forEach(sw => {
    sw.addEventListener('click', e => {
      e.preventDefault();
      const p = document.querySelector('[name=primary_color]');
      const d = document.querySelector('[name=secondary_color]');
      if (p && d) {
        p.value = sw.dataset.p;
        d.value = sw.dataset.d;
        applyColor(p);
        applyColor(d);
      }
    });
  });

  // Pré-visualização de upload de imagem (suporta segundo alvo simultâneo via data-preview-also)
  document.querySelectorAll('input[type=file][data-preview]').forEach(inp => {
    inp.addEventListener('change', () => {
      const f = inp.files[0];
      if (!f) return;
      const src = URL.createObjectURL(f);
      [inp.dataset.preview, inp.dataset.previewAlso].filter(Boolean).forEach(id => {
        const box = document.getElementById(id);
        if (box) box.innerHTML = `<img src="${src}" alt="">`;
      });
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

  // Assistente em etapas (com validação inteligente em abas ocultas)
  document.querySelectorAll('[data-wizard]').forEach(root => {
    const form = root.tagName === 'FORM' ? root : root.querySelector('form');
    if (form) form.setAttribute('novalidate', 'novalidate');

    const panes = [...root.querySelectorAll('[data-wpane]')];
    const steps = [...root.querySelectorAll('[data-wstep]')];
    const badge = root.querySelector('[data-wlabel]');
    const total = panes.length;

    const go = n => {
      panes.forEach(p => p.classList.toggle('active', +p.dataset.wpane === n));
      steps.forEach(s => {
        s.classList.toggle('active', +s.dataset.wstep === n);
        s.classList.toggle('done', +s.dataset.wstep < n);
      });
      if (badge) badge.textContent = `Etapa ${n} de ${total}`;
    };

    steps.forEach(s => s.addEventListener('click', () => {
      if (s.dataset.free === '1' || s.classList.contains('done')) go(+s.dataset.wstep);
    }));

    root.querySelectorAll('[data-wnext]').forEach(b => b.addEventListener('click', e => {
      e.preventDefault();
      const pane = b.closest('[data-wpane]');
      if (pane) {
        for (const inp of pane.querySelectorAll('input,select,textarea')) {
          if (!inp.checkValidity()) { inp.reportValidity(); return; }
        }
      }
      go(+b.dataset.wnext);
    }));

    root.querySelectorAll('[data-wprev]').forEach(b => b.addEventListener('click', e => {
      e.preventDefault();
      go(+b.dataset.wprev);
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

  // Seleção rápida de valores (categoria / duração)
  document.querySelectorAll('[data-pick-target]').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      const inp = document.getElementById(btn.dataset.pickTarget);
      if (!inp) return;
      inp.value = btn.dataset.pickVal;
      inp.dispatchEvent(new Event('input'));
      btn.parentElement.querySelectorAll('[data-pick-target]').forEach(x => x.classList.toggle('active', x === btn));
    });
  });

  // Predefinições de dias operacionais (com destaque visual do botão ativo)
  document.querySelectorAll('[data-day-preset]').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      const set = new Set(btn.dataset.dayPreset.split(',').filter(Boolean));
      document.querySelectorAll('input[name="work_days[]"]').forEach(cb => {
        cb.checked = set.has(cb.value);
      });
      btn.parentElement.querySelectorAll('[data-day-preset]').forEach(x => x.classList.toggle('active', x === btn));
    });
  });

  // Copiar link de compartilhamento com feedback visual
  document.querySelectorAll('[data-copy-url]').forEach(btn => {
    btn.addEventListener('click', e => {
      e.preventDefault();
      const full = new URL(btn.dataset.copyUrl, window.location.origin).href;
      const done = () => {
        const prev = btn.textContent;
        btn.textContent = 'Link copiado ✓';
        setTimeout(() => { btn.textContent = prev; }, 2000);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(full).then(done).catch(() => {});
      } else {
        const tmp = document.createElement('input');
        tmp.value = full;
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        tmp.remove();
        done();
      }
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
    });
  });
})();
