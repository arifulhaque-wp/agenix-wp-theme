// Agenix theme JS - minimal
(function(){
  'use strict';

  var btn = document.querySelector('.menu-toggle');
  var nav = document.getElementById('site-navigation');
  if ( btn && nav ) {
    btn.addEventListener('click', function(){
      var expanded = this.getAttribute('aria-expanded') === 'true' || false;
      this.setAttribute('aria-expanded', !expanded);
      nav.style.display = expanded ? 'none' : 'block';
    });
  }


  // Elements
  var menuToggle = document.querySelector('.menu-toggle');
  var primaryMenu = document.getElementById('primary-menu');

  // Toggle mobile menu
  if ( menuToggle && primaryMenu ) {
    menuToggle.addEventListener('click', function(){
      var expanded = this.getAttribute('aria-expanded') === 'true';
      this.setAttribute('aria-expanded', !expanded);
      primaryMenu.classList.toggle('open');
    });
  }

  // Submenu toggles (for walker-inserted buttons)
  var submenuButtons = document.querySelectorAll('.submenu-toggle');
  submenuButtons.forEach(function(btn){
    btn.addEventListener('click', function(e){
      e.preventDefault();
      var li = btn.closest('li');
      var submenu = li.querySelector('.sub-menu');
      var expanded = btn.getAttribute('aria-expanded') === 'true';
      btn.setAttribute('aria-expanded', !expanded);
      if ( li.classList.contains('open') ) {
        li.classList.remove('open');
        if ( submenu ) submenu.setAttribute('aria-hidden', 'true');
      } else {
        li.classList.add('open');
        if ( submenu ) submenu.setAttribute('aria-hidden', 'false');
      }
    });
  });

  // Close menus on Escape and support arrow navigation for desktop
  document.addEventListener('keydown', function(e){
    if ( e.key === 'Escape' ) {
      // Close mobile menu
      if ( primaryMenu && primaryMenu.classList.contains('open') ) {
        primaryMenu.classList.remove('open');
        if ( menuToggle ) menuToggle.setAttribute('aria-expanded', 'false');
      }
      // Close any open submenu
      document.querySelectorAll('#primary-menu li.open').forEach(function(li){
        li.classList.remove('open');
        var btn = li.querySelector('.submenu-toggle');
        if ( btn ) btn.setAttribute('aria-expanded', 'false');
        var submenu = li.querySelector('.sub-menu');
        if ( submenu ) submenu.setAttribute('aria-hidden', 'true');
      });
    }

    // Arrow key navigation for desktop (optional basic support)
    if ( ['ArrowDown','ArrowUp'].indexOf(e.key) !== -1 ) {
      var active = document.activeElement;
      if ( active && active.closest && active.closest('#primary-menu') ) {
        e.preventDefault();
        var items = Array.prototype.slice.call( active.closest('#primary-menu').querySelectorAll('a, button.submenu-toggle') );
        var idx = items.indexOf(active);
        if ( idx !== -1 ) {
          var next = (e.key === 'ArrowDown') ? items[idx+1] || items[0] : items[idx-1] || items[items.length-1];
          next.focus();
        }
      }
    }
  });

  // Close mobile menu when clicking outside
  document.addEventListener('click', function(e){
    if ( primaryMenu && primaryMenu.classList.contains('open') ) {
      var isClickInside = primaryMenu.contains(e.target) || (menuToggle && menuToggle.contains(e.target));
      if ( ! isClickInside ) {
        primaryMenu.classList.remove('open');
        if ( menuToggle ) menuToggle.setAttribute('aria-expanded', 'false');
      }
    }
  });


})();
