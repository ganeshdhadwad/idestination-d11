/**
 * @file
 * iDestination Theme - Custom JavaScript behaviors.
 *
 * Splash theme behaviors adapted for Drupal 11.
 */

(function (Drupal, drupalSettings, once) {
  'use strict';

  /**
   * Main theme behavior.
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.idestinationTheme = {
    attach: function (context, settings) {

      // Sticky header with Splash-style scroll transition.
      once('sticky-header', '#section-header', context).forEach(function (header) {
        window.addEventListener('scroll', function () {
          if (window.scrollY > 50) {
            header.classList.add('header--scrolled');
          } else {
            header.classList.remove('header--scrolled');
          }
        });
      });

      // Search toggle (Splash pattern).
      once('search-toggle', '.search-toggle', context).forEach(function (toggle) {
        var searchRegion = toggle.closest('.header-search');
        if (!searchRegion) return;

        var overlay = searchRegion.querySelector('.search-overlay');
        if (!overlay) return;

        toggle.addEventListener('click', function (e) {
          e.preventDefault();
          overlay.style.display = 'block';
          var input = overlay.querySelector('input[type=text], input[type=search]');
          if (input) {
            input.focus();
          }
        });

        var closeBtn = overlay.querySelector('.search-close');
        if (closeBtn) {
          closeBtn.addEventListener('click', function (e) {
            e.preventDefault();
            overlay.style.display = 'none';
          });
        }
      });

      // Smooth scroll for anchor links.
      once('smooth-scroll', 'a[href^="#"]:not([href="#"])', context).forEach(function (link) {
        link.addEventListener('click', function (e) {
          var target = document.querySelector(this.getAttribute('href'));
          if (target) {
            e.preventDefault();
            target.scrollIntoView({
              behavior: 'smooth',
              block: 'start'
            });
          }
        });
      });

      // Back to top button.
      once('back-to-top', 'body', context).forEach(function () {
        var btn = document.createElement('button');
        btn.className = 'back-to-top';
        btn.innerHTML = '<i class="fas fa-chevron-up"></i>';
        btn.setAttribute('aria-label', Drupal.t('Back to top'));
        btn.style.display = 'none';
        document.body.appendChild(btn);

        window.addEventListener('scroll', function () {
          btn.style.display = window.scrollY > 300 ? 'block' : 'none';
        });

        btn.addEventListener('click', function () {
          window.scrollTo({ top: 0, behavior: 'smooth' });
        });
      });

      // Homepage banner slider using tiny-slider (jQuery 4 compatible).
      once('homepage-slider', '#section-slider .view-content', context).forEach(function (el) {
        if (typeof tns === 'function') {
          tns({
            container: el,
            items: 1,
            slideBy: 1,
            autoplay: true,
            autoplayTimeout: 5000,
            autoplayButtonOutput: false,
            controls: false,
            nav: true,
            navPosition: 'bottom',
            speed: 600,
            mode: 'gallery',
            animateIn: 'fadeIn',
            animateOut: 'fadeOut'
          });
        }
      });

      // Portfolio filter tabs (D7 isotope-style filtering).
      once('portfolio-filter', '.portfolio-filter-tabs', context).forEach(function (tabs) {
        tabs.addEventListener('click', function (e) {
          if (!e.target.classList.contains('filter-tab')) return;
          e.preventDefault();

          // Update active tab
          tabs.querySelectorAll('.filter-tab').forEach(function (t) {
            t.classList.remove('active');
          });
          e.target.classList.add('active');

          var filter = e.target.getAttribute('data-filter');

          // Query items fresh each click (handles BigPipe lazy loading)
          var view = tabs.closest('.view-talent-grid') || tabs.closest('.view') || document;
          var items = view.querySelectorAll('[data-category]');

          // If no items found in view, search the whole page
          if (items.length === 0) {
            items = document.querySelectorAll('[data-category]');
          }

          items.forEach(function (item) {
            if (filter === 'all' || item.getAttribute('data-category') === filter) {
              item.style.display = '';
            } else {
              item.style.display = 'none';
            }
          });
        });
      });

      // Login form: add placeholders and help text (Splash style).
      once('login-form', '.user-login-form', context).forEach(function (form) {
        var nameInput = form.querySelector('#edit-name');
        var passInput = form.querySelector('#edit-pass');
        if (nameInput) {
          nameInput.setAttribute('placeholder', Drupal.t('Username or e-mail address'));
          // Add help text if not already present.
          var nameItem = nameInput.closest('.form-item');
          if (nameItem && !nameItem.querySelector('.description')) {
            var helpText = document.createElement('div');
            helpText.className = 'description';
            helpText.textContent = Drupal.t('You may login with either your assigned username or your e-mail address.');
            nameItem.appendChild(helpText);
          }
        }
        if (passInput) {
          passInput.setAttribute('placeholder', Drupal.t('Password'));
          var passItem = passInput.closest('.form-item');
          if (passItem && !passItem.querySelector('.description')) {
            var helpText2 = document.createElement('div');
            helpText2.className = 'description';
            helpText2.textContent = Drupal.t('The password field is case sensitive.');
            passItem.appendChild(helpText2);
          }
        }
      });

      // Counter animation (Splash pattern).
      once('stat-counter', '.stat-count', context).forEach(function (el) {
        var target = parseInt(el.textContent, 10);
        el.textContent = '0';
        var current = 0;

        function countUp() {
          current++;
          el.textContent = current;
          if (current < target) {
            setTimeout(countUp, 50);
          } else {
            el.textContent = target;
          }
        }

        countUp();
      });

    }
  };

  /**
   * Event gallery behavior.
   *
   * @type {Drupal~behavior}
   */
  Drupal.behaviors.idestinationEventGallery = {
    attach: function (context) {

      // Initialize lightbox-style gallery for event images.
      once('event-gallery', '.event-gallery-item a', context).forEach(function (link) {
        link.addEventListener('click', function (e) {
          // If a lightbox library is available, it will handle this.
          // Otherwise, open in new tab as fallback.
          if (typeof bootstrap === 'undefined' || !bootstrap.Modal) {
            e.preventDefault();
            window.open(this.href, '_blank');
          }
        });
      });
    }
  };

})(Drupal, drupalSettings, once);
