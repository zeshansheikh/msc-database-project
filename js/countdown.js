// Display-only auction countdowns. Closing stays on the server.
(function () {
  function formatRemaining(ms) {
    if (ms <= 0) return 'Ended';
    var totalSec = Math.floor(ms / 1000);
    var days = Math.floor(totalSec / 86400);
    var hours = Math.floor((totalSec % 86400) / 3600);
    var mins = Math.floor((totalSec % 3600) / 60);
    var secs = totalSec % 60;
    if (days > 0) return days + 'd ' + hours + 'h ' + mins + 'm';
    if (hours > 0) return hours + 'h ' + mins + 'm ' + secs + 's';
    if (mins > 0) return mins + 'm ' + secs + 's';
    return secs + 's';
  }

  function markSoon(el, soon) {
    var host = el.closest('.listing-countdown') || el;
    if (soon) host.classList.add('is-soon');
    else host.classList.remove('is-soon');
  }

  function tick() {
    var nodes = document.querySelectorAll('[data-countdown-end]');
    nodes.forEach(function (el) {
      var endMs = Date.parse(el.getAttribute('data-countdown-end'));
      if (isNaN(endMs)) return;

      var left = endMs - Date.now();
      var suffix = el.getAttribute('data-countdown-suffix') || '';

      if (left <= 0) {
        el.textContent = 'Ended';
        el.removeAttribute('data-countdown-end');
        markSoon(el, false);
        var host = el.closest('.listing-countdown') || el;
        host.classList.add('is-ended');
        if (el.getAttribute('data-countdown-reload') === '1') {
          window.setTimeout(function () {
            window.location.reload();
          }, 1500);
        }
        return;
      }

      el.textContent = formatRemaining(left) + suffix;
      markSoon(el, left < 60 * 60 * 1000);
    });
  }

  tick();
  window.setInterval(tick, 1000);
})();
