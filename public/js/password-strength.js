/* Live accessible password strength meter (CSP-safe external script). */
(function () {
  'use strict';

  var LEVELS = [
    { label: 'أدخل كلمة المرور', level: '0' },
    { label: 'ضعيفة', level: '1' },
    { label: 'متوسطة', level: '2' },
    { label: 'جيدة', level: '3' },
    { label: 'قوية', level: '4' }
  ];

  var RULES = [
    { key: 'len', text: '8 خانات فأكثر', test: function (v) { return v.length >= 8; } },
    { key: 'letter', text: 'حروف', test: function (v) { return /[A-Za-z\u0600-\u06FF]/.test(v); } },
    { key: 'digit', text: 'أرقام', test: function (v) { return /[0-9]/.test(v); } },
    { key: 'symbol', text: 'رمز خاص', test: function (v) { return /[^A-Za-z0-9\u0600-\u06FF\s]/.test(v); } }
  ];

  function attachMeter(input) {
    if (!input || input.dataset.pwMeterAttached === '1') {
      return;
    }
    if (input.name === 'password_confirmation' || input.id === 'password_confirmation') {
      return;
    }
    input.dataset.pwMeterAttached = '1';

    var container = document.createElement('div');
    container.className = 'ux-pw-meter';
    container.setAttribute('data-level', '0');

    var head = document.createElement('div');
    head.className = 'ux-pw-meter__head';

    var title = document.createElement('span');
    title.textContent = 'قوة كلمة المرور:';

    var status = document.createElement('span');
    status.className = 'ux-pw-meter__label';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    status.textContent = LEVELS[0].label;

    head.appendChild(title);
    head.appendChild(status);

    var bar = document.createElement('div');
    bar.className = 'ux-pw-meter__bar';
    bar.setAttribute('aria-hidden', 'true');
    for (var i = 0; i < 4; i++) {
      var seg = document.createElement('span');
      seg.className = 'ux-pw-meter__seg';
      bar.appendChild(seg);
    }

    var list = document.createElement('ul');
    list.className = 'ux-pw-meter__list';
    var items = {};
    RULES.forEach(function (rule) {
      var li = document.createElement('li');
      li.className = 'ux-pw-meter__item';
      li.textContent = rule.text;
      items[rule.key] = li;
      list.appendChild(li);
    });

    container.appendChild(head);
    container.appendChild(bar);
    container.appendChild(list);

    var anchor = input.closest('.password-field-wrap') || input;
    anchor.insertAdjacentElement('afterend', container);

    function evaluate() {
      var value = input.value || '';
      var score = 0;
      RULES.forEach(function (rule) {
        var met = value.length > 0 && rule.test(value);
        items[rule.key].classList.toggle('is-met', met);
        if (met) {
          score += 1;
        }
      });
      var info = value.length === 0 ? LEVELS[0] : LEVELS[Math.max(1, score)];
      container.setAttribute('data-level', info.level);
      status.textContent = info.label;
    }

    input.addEventListener('input', evaluate);
    evaluate();
  }

  function init() {
    var selectors = [
      'input[type="password"][autocomplete="new-password"]',
      '#registration-form #password',
      '#linked-password',
      '#new-password'
    ];
    var inputs = document.querySelectorAll(selectors.join(','));
    inputs.forEach(attachMeter);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
