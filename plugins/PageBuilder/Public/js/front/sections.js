/**
 * PageBuilder 成品区块包交互（批次 3）。目前仅 pb-compare-slider 需要 JS
 * （前后对比分割线拖拽），其余区块均为纯 CSS（见 sections.css）。
 *
 * 契约：docs/theme-adaptation.md §10.7。红线：
 * - 可重入（契约六）：监听 pb:section-updated，dataset 守卫防重复绑定；
 * - Pointer Events + setPointerCapture（出容器不丢事件）；
 * - touch-action: pan-y（CSS）——横向拖拽可用，纵向滚动不被吞；
 * - 纯展示型交互，无动画依赖，reduced-motion 无需特判。
 */
(function () {
  'use strict';

  function initCompare(root) {
    var scope = root || document;
    var nodes = scope.querySelectorAll('.pb-compare-slider .pb-cmp');

    nodes.forEach(function (cmp) {
      if (cmp.dataset.pbCmpReady) {
        return;
      }

      cmp.dataset.pbCmpReady = '1';

      var dragging = false;

      // 拖拽/点击：把指针 x 换算成容器宽度百分比，写进 --pb-cmp-pos
      // （CSS 端 clip-path 与分割线都吃这一个变量）。
      function setFromClientX(clientX) {
        var rect     = cmp.getBoundingClientRect();
        var ratio    = rect.width > 0 ? (clientX - rect.left) / rect.width : 0.5;
        ratio        = Math.min(Math.max(ratio, 0), 1);
        cmp.style.setProperty('--pb-cmp-pos', (ratio * 100).toFixed(2) + '%');
      }

      cmp.addEventListener('pointerdown', function (e) {
        dragging = true;
        if (cmp.setPointerCapture) {
          cmp.setPointerCapture(e.pointerId);
        }
        setFromClientX(e.clientX);
      });

      cmp.addEventListener('pointermove', function (e) {
        if (dragging) {
          setFromClientX(e.clientX);
        }
      });

      ['pointerup', 'pointercancel'].forEach(function (type) {
        cmp.addEventListener(type, function () {
          dragging = false;
        });
      });

      // 键盘可达：左右箭头微调分割线
      cmp.addEventListener('keydown', function (e) {
        var current = parseFloat(cmp.style.getPropertyValue('--pb-cmp-pos')) || 50;

        if (e.key === 'ArrowLeft') {
          cmp.style.setProperty('--pb-cmp-pos', Math.max(current - 4, 0) + '%');
          e.preventDefault();
        } else if (e.key === 'ArrowRight') {
          cmp.style.setProperty('--pb-cmp-pos', Math.min(current + 4, 100) + '%');
          e.preventDefault();
        }
      });
    });
  }

  function initOriginMap(root) {
    var scope = root || document;
    var nodes = scope.querySelectorAll('[data-pb-map]');

    nodes.forEach(function (map) {
      if (map.dataset.pbMapReady) {
        return;
      }

      map.dataset.pbMapReady = '1';

      // 航线描线与脉冲全在 CSS 里，这里只负责「滚进视口才开播、只播一次」。
      // threshold .4：地图大半进视口才播，刚露头就播用户看不到描线过程。
      if (!('IntersectionObserver' in window)) {
        map.classList.add('is-in');
        return;
      }

      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) {
            return;
          }

          map.classList.add('is-in');
          observer.disconnect();
        });
      }, { threshold: 0.4 });

      observer.observe(map);
    });
  }

  function init(root) {
    initCompare(root);
    initOriginMap(root);
  }

  // 设计模式：局部刷新后新实例照样可用（契约六）。
  document.addEventListener('pb:section-updated', function () {
    init();
  });

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
      init();
    });
  } else {
    init();
  }

  window.PBSections = { init: init };
})();
