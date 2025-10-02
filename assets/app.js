// assets/app.js

// Styles globaux
import './styles/app.scss';

// JS global du template si tu en as
import './js/main.js';

// Bootstrap 5 (bundle = +Popper)
import 'bootstrap/dist/js/bootstrap.bundle';

// jQuery & plugins jQuery (si nécessaires sur tout le site)
import $ from 'jquery';
window.$ = $;
window.jQuery = $;

import 'jquery.easing';
import 'owl.carousel';

// WOW.js (animations au scroll)
import WOW from 'wowjs';

$(document).ready(function () {
  new WOW.WOW().init();

  // Exemple carrousel (désactive si pas présent)
  $('.owl-carousel').owlCarousel({
    items: 1,
    loop: true,
    autoplay: true,
    autoplayTimeout: 3000,
    animateOut: 'fadeOut'
  });
});
