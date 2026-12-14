(function(){
  function makeVisible(el){
    el.classList.add('svf-visible');
  }

  function parseDurationSeconds(value){
    if (!value) {
      return 0;
    }
    var s = value.toString().trim();
    if (!s) {
      return 0;
    }
    var n;
    if (s.indexOf('ms') > -1) {
      n = parseFloat(s);
      return isFinite(n) ? n / 1000 : 0;
    }
    if (s.indexOf('s') > -1) {
      n = parseFloat(s);
      return isFinite(n) ? n : 0;
    }
    n = parseFloat(s);
    return isFinite(n) ? n : 0;
  }

  function initTickers(){
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      return;
    }

    var containers = document.querySelectorAll('.svf-mode-ticker');
    if (!containers.length) {
      return;
    }

    var instances = [];
    var visibilityHooked = false;
    function hookVisibilityChange(){
      if (visibilityHooked) {
        return;
      }
      visibilityHooked = true;
      if (!document || !document.addEventListener) {
        return;
      }
      document.addEventListener('visibilitychange', function(){
        instances.forEach(function(inst){
          if (inst && inst.update) {
            inst.update();
          }
        });
      });
    }

    containers.forEach(function(container){
      if (container.dataset && container.dataset.svfTickerInit === '1') {
        return;
      }
      var track = container.querySelector('.svf-ticker__track');
      var group = container.querySelector('.svf-ticker__group');
      if (!track || !group) {
        return;
      }

      var isLeft = container.classList.contains('svf-ticker-dir-left');
      var isRight = container.classList.contains('svf-ticker-dir-right');
      var isUp = container.classList.contains('svf-ticker-dir-up');
      var isDown = container.classList.contains('svf-ticker-dir-down');
      var isVertical = isUp || isDown;
      if (!(isLeft || isRight || isUp || isDown)) {
        return;
      }

      var durationSec = 0;
      var cssDuration = '';
      if (window.getComputedStyle) {
        cssDuration = window.getComputedStyle(container).getPropertyValue('--svf-ticker-duration');
        durationSec = parseDurationSeconds(cssDuration);
      }
      if (!durationSec || durationSec <= 0) {
        durationSec = 20;
      }

      var distance = 0;
      function measure(){
        var rect = group.getBoundingClientRect();
        distance = isVertical ? rect.height : rect.width;
        if (!distance || distance <= 0) {
          distance = isVertical ? group.scrollHeight : group.scrollWidth;
        }
      }

      function measureViewport(){
        var rect = container.getBoundingClientRect();
        var view = isVertical ? rect.height : rect.width;
        if (!view || view <= 0) {
          view = isVertical ? container.clientHeight : container.clientWidth;
        }
        return view;
      }

      function countGroups(){
        var n = 0;
        for (var i = 0; i < track.children.length; i++) {
          var child = track.children[i];
          if (child && child.classList && child.classList.contains('svf-ticker__group')) {
            n++;
          }
        }
        return n;
      }

      function ensureCoverage(){
        measure();
        if (!distance || distance <= 0) {
          return;
        }
        var view = measureViewport();
        if (!view || view <= 0) {
          return;
        }

        var needed = Math.ceil(view / distance) + 2;
        if (needed < 2) {
          needed = 2;
        }

        var have = countGroups();
        while (have < needed) {
          var clone = group.cloneNode(true);
          clone.setAttribute('aria-hidden', 'true');
          track.appendChild(clone);
          have++;
        }
      }

      ensureCoverage();
      if (!distance || distance <= 0) {
        return;
      }

      var speed = distance / durationSec;
      var offset = 0;
      var last = performance.now();
      var rafId = 0;
      var running = false;
      var inView = true;

      container.classList.add('svf-ticker-js');
      track.style.animation = 'none';

      if (container.dataset) {
        container.dataset.svfTickerInit = '1';
      }

      function step(now){
        if (!running) {
          return;
        }
        var dt = (now - last) / 1000;
        last = now;
        if (!dt || dt < 0) {
          dt = 0;
        }

        offset += speed * dt;
        if (offset >= distance) {
          offset = offset % distance;
        }

        var x = 0;
        var y = 0;
        if (isVertical) {
          if (isUp) {
            y = -offset;
          } else {
            y = -(distance - offset);
          }
        } else {
          if (isLeft) {
            x = -offset;
          } else {
            x = -(distance - offset);
          }
        }

        track.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0)';
        rafId = requestAnimationFrame(step);
      }

      function stop(){
        if (!running) {
          return;
        }
        running = false;
        if (rafId) {
          cancelAnimationFrame(rafId);
          rafId = 0;
        }
      }

      function start(){
        if (running) {
          return;
        }
        if (!inView) {
          return;
        }
        if (document && document.hidden) {
          return;
        }
        ensureCoverage();
        if (!distance || distance <= 0) {
          return;
        }
        speed = distance / durationSec;
        last = performance.now();
        running = true;
        rafId = requestAnimationFrame(step);
      }

      function update(){
        if ((document && document.hidden) || !inView) {
          stop();
          return;
        }
        start();
      }

      if ('IntersectionObserver' in window) {
        inView = false;
        var viewObs = new IntersectionObserver(function(entries){
          entries.forEach(function(entry){
            if (!entry || entry.target !== container) {
              return;
            }
            inView = !!entry.isIntersecting;
            update();
          });
        }, {threshold: 0.05});
        viewObs.observe(container);
      }

      instances.push({update: update});
      hookVisibilityChange();
      update();

      if (window.addEventListener) {
        window.addEventListener('resize', function(){
          var prev = distance;
          ensureCoverage();
          if (distance && distance > 0 && Math.abs(distance - prev) > 0.5) {
            speed = distance / durationSec;
            offset = offset % distance;
          }
        });
      }

      var imgs = group.querySelectorAll('img');
      if (imgs && imgs.length) {
        imgs.forEach(function(img){
          img.addEventListener('load', function(){
            var prev = distance;
            ensureCoverage();
            if (distance && distance > 0 && Math.abs(distance - prev) > 0.5) {
              speed = distance / durationSec;
              offset = offset % distance;
            }
          });
        });
      }
    });
  }

  function init(){
    initTickers();
    var containers = document.querySelectorAll('.svf-has-anim');
    if (!containers.length) {
      return;
    }

    containers.forEach(function(container){
      if (container.classList.contains('svf-trigger-on_load')) {
        makeVisible(container);
        return;
      }

      if (!('IntersectionObserver' in window)) {
        makeVisible(container);
        return;
      }

      var obs = new IntersectionObserver(function(entries){
        entries.forEach(function(entry){
          if (entry.isIntersecting) {
            makeVisible(container);
            obs.disconnect();
          }
        });
      }, {threshold: 0.15});

      obs.observe(container);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
