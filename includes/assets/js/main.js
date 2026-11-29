/* GREY946 Digital Solutions - main.js */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    document.documentElement.classList.add('js-reveal-ready');

    /* Mobile navigation toggle */
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('primary-nav');
    if (toggle && nav) {
      toggle.addEventListener('click', function () {
        var open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      nav.addEventListener('click', function (e) {
        if (e.target.closest('a') && nav.classList.contains('open')) {
          nav.classList.remove('open');
          toggle.setAttribute('aria-expanded', 'false');
        }
      });
    }

    /* Scroll reveal */
    var revealEls = document.querySelectorAll('.reveal');
    if (revealEls.length) {
      if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('visible');
              io.unobserve(entry.target);
            }
          });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        revealEls.forEach(function (el) { io.observe(el); });
        setTimeout(function () {
          revealEls.forEach(function (el) { el.classList.add('visible'); });
        }, 2500);
      } else {
        revealEls.forEach(function (el) { el.classList.add('visible'); });
      }
    }

    /* Auto-dismiss success alerts */
    document.querySelectorAll('.alert-success').forEach(function (alert) {
      setTimeout(function () {
        alert.style.transition = 'opacity .5s ease';
        alert.style.opacity = '0';
        setTimeout(function () { alert.remove(); }, 500);
      }, 6000);
    });

    /* Theme toggle (dark/light) persisted in localStorage */
    (function () {
      var toggle = document.getElementById('admin-theme-toggle');
      var sun = document.getElementById('theme-sun');
      var moon = document.getElementById('theme-moon');
      var root = document.documentElement;
      if (!toggle) { return; }

      function applyTheme(theme) {
        if (theme === 'light') {
          root.setAttribute('data-theme', 'light');
          if (sun) sun.style.display = 'block';
          if (moon) moon.style.display = 'none';
        } else {
          root.removeAttribute('data-theme');
          if (sun) sun.style.display = 'none';
          if (moon) moon.style.display = 'block';
        }
      }

      var saved = localStorage.getItem('grey946_theme');
      if (saved === 'light') { applyTheme('light'); }

      toggle.addEventListener('click', function () {
        var isLight = root.hasAttribute('data-theme');
        var next = isLight ? 'dark' : 'light';
        localStorage.setItem('grey946_theme', next);
        applyTheme(next);
      });
    })();

    /* Admin dashboard search: filters table rows by visible text */
    (function () {
      var input = document.getElementById('admin-search');
      if (!input) { return; }
      input.addEventListener('input', function () {
        var term = input.value.toLowerCase();
        document.querySelectorAll('.data-table tbody tr').forEach(function (row) {
          var text = row.textContent.toLowerCase();
          row.style.display = text.indexOf(term) >= 0 ? '' : 'none';
        });
      });
    })();
  });
})();
