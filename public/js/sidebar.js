(function () {
  'use strict';
  var items = document.querySelectorAll('.sidebar .nav-item');
  var toggles = document.querySelectorAll('.sidebar [data-nav-toggle]');
  if (toggles.length) {
    toggles.forEach(function (toggle) {
      var targetId = toggle.getAttribute('data-nav-toggle');
      if (!targetId) {
        return;
      }
      var target = document.getElementById(targetId);
      if (!target) {
        return;
      }
      toggle.addEventListener('click', function () {
        var isOpen = target.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      });
    });
  }
  if (!items.length) {
    return;
  }
  function clearTimer(menu) {
    if (menu && menu._hideTimer) {
      clearTimeout(menu._hideTimer);
      menu._hideTimer = null;
    }
  }
  function scheduleHide(menu) {
    if (!menu) { return; }
    clearTimer(menu);
    menu._hideTimer = setTimeout(function () {
      menu.classList.remove('is-open');
    }, 4000);
  }
  function openMenu(menu) {
    if (!menu) { return; }
    clearTimer(menu);
    menu.classList.add('is-open');
  }
  items.forEach(function (item) {
    if (!item || item.classList.contains('nav-item--submenu')) {
      return;
    }
    var next = item.nextElementSibling;
    if (!next || !next.classList.contains('nav-item--submenu')) {
      return;
    }
    item.addEventListener('mouseenter', function () {
      openMenu(next);
    });
    item.addEventListener('mouseleave', function () {
      scheduleHide(next);
    });
    item.addEventListener('focusin', function () {
      openMenu(next);
    });
    item.addEventListener('focusout', function () {
      scheduleHide(next);
    });
    next.addEventListener('mouseenter', function () {
      openMenu(next);
    });
    next.addEventListener('mouseleave', function () {
      scheduleHide(next);
    });
    next.addEventListener('focusin', function () {
      openMenu(next);
    });
    next.addEventListener('focusout', function () {
      scheduleHide(next);
    });
  });
})();
