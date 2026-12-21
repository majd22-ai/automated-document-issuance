/* CSP-safe RTL Monthly Appointments Calendar for operations/appointments. */
(function () {
  'use strict';

  var MONTHS = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
  var WEEKDAYS = ['السبت', 'الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة'];

  function pad(n) {
    return n < 10 ? '0' + n : String(n);
  }

  function todayIso() {
    var d = new Date();
    return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  }

  function mountCalendar(root) {
    var raw = root.getAttribute('data-appointments') || '[]';
    var items = [];
    try {
      items = JSON.parse(raw);
    } catch (e) {
      items = [];
    }

    var byDate = {};
    items.forEach(function (item) {
      if (!item || !item.date) {
        return;
      }
      if (!byDate[item.date]) {
        byDate[item.date] = [];
      }
      byDate[item.date].push(item);
    });

    var now = new Date();
    var cursor = { year: now.getFullYear(), month: now.getMonth() };
    if (items.length > 0 && items[0].date) {
      var parts = items[0].date.split('-');
      if (parts.length === 3) {
        var y = parseInt(parts[0], 10);
        var m = parseInt(parts[1], 10) - 1;
        if (!isNaN(y) && !isNaN(m) && m >= 0 && m <= 11) {
          cursor = { year: y, month: m };
        }
      }
    }

    var selectedDate = null;

    function render() {
      var year = cursor.year;
      var month = cursor.month;
      var firstDay = new Date(year, month, 1);
      var daysInMonth = new Date(year, month + 1, 0).getDate();
      var startOffset = (firstDay.getDay() + 1) % 7; // Saturday = 0
      var todayStr = todayIso();

      root.innerHTML = '';

      var head = document.createElement('div');
      head.className = 'ux-cal-head';

      var prevBtn = document.createElement('button');
      prevBtn.type = 'button';
      prevBtn.className = 'btn btn-outline ux-cal-nav';
      prevBtn.textContent = 'الشهر السابق';
      prevBtn.setAttribute('aria-label', 'الشهر السابق');
      prevBtn.addEventListener('click', function () {
        cursor.month -= 1;
        if (cursor.month < 0) {
          cursor.month = 11;
          cursor.year -= 1;
        }
        render();
      });

      var title = document.createElement('strong');
      title.className = 'ux-cal-title';
      title.textContent = MONTHS[month] + ' ' + year;

      var nextBtn = document.createElement('button');
      nextBtn.type = 'button';
      nextBtn.className = 'btn btn-outline ux-cal-nav';
      nextBtn.textContent = 'الشهر التالي';
      nextBtn.setAttribute('aria-label', 'الشهر التالي');
      nextBtn.addEventListener('click', function () {
        cursor.month += 1;
        if (cursor.month > 11) {
          cursor.month = 0;
          cursor.year += 1;
        }
        render();
      });

      head.appendChild(prevBtn);
      head.appendChild(title);
      head.appendChild(nextBtn);
      root.appendChild(head);

      var weekdaysRow = document.createElement('div');
      weekdaysRow.className = 'ux-cal-weekdays';
      weekdaysRow.setAttribute('aria-hidden', 'true');
      WEEKDAYS.forEach(function (w) {
        var span = document.createElement('span');
        span.textContent = w;
        weekdaysRow.appendChild(span);
      });
      root.appendChild(weekdaysRow);

      var grid = document.createElement('div');
      grid.className = 'ux-cal-grid';

      for (var i = 0; i < startOffset; i++) {
        var empty = document.createElement('span');
        empty.className = 'ux-cal-cell ux-cal-empty';
        empty.setAttribute('aria-hidden', 'true');
        grid.appendChild(empty);
      }

      for (var day = 1; day <= daysInMonth; day++) {
        (function (dNum) {
          var iso = year + '-' + pad(month + 1) + '-' + pad(dNum);
          var dayItems = byDate[iso] || [];
          var isToday = iso === todayStr;
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'ux-cal-cell ux-cal-day';
          btn.setAttribute('data-cal-date', iso);
          if (isToday) {
            btn.classList.add('is-today');
          }
          if (dayItems.length > 0) {
            btn.classList.add('has-appt');
          }
          if (selectedDate === iso) {
            btn.classList.add('is-selected');
          }
          var aria = iso + (isToday ? ' (اليوم)' : '') + (dayItems.length ? ' — ' + dayItems.length + ' موعد' : ' — لا توجد مواعيد');
          btn.setAttribute('aria-label', aria);

          var numSpan = document.createElement('span');
          numSpan.textContent = String(dNum);
          btn.appendChild(numSpan);

          if (dayItems.length > 0) {
            var dot = document.createElement('small');
            dot.className = 'ux-cal-dot';
            dot.setAttribute('aria-hidden', 'true');
            dot.textContent = String(dayItems.length);
            btn.appendChild(dot);
          }

          btn.addEventListener('click', function () {
            selectedDate = iso;
            render();
          });

          grid.appendChild(btn);
        })(day);
      }
      root.appendChild(grid);

      var summary = document.createElement('div');
      summary.className = 'ux-cal-summary';
      summary.setAttribute('role', 'status');
      summary.setAttribute('aria-live', 'polite');
      if (selectedDate) {
        var matched = byDate[selectedDate] || [];
        if (matched.length > 0) {
          summary.textContent = 'مواعيد يوم ' + selectedDate + ': ' + matched.map(function (m) {
            return m.center + ' (' + m.time + ' — ' + m.status + ')';
          }).join(' • ');
        } else {
          summary.textContent = 'لا توجد مواعيد مسجلة في يوم ' + selectedDate + '.';
        }
      } else {
        summary.textContent = items.length > 0
          ? 'انقر على أي يوم مميز في التقويم لاستعراض تفاصيل موعده.'
          : 'لا توجد مواعيد محجوزة حاليًا في هذا الشهر.';
      }
      root.appendChild(summary);
    }

    render();
  }

  function init() {
    document.querySelectorAll('[data-ux-appointments-calendar]').forEach(mountCalendar);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
