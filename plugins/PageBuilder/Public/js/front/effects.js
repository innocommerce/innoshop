/**
 * PageBuilder 前台效果引擎 —— 批次 1：进场揭示（data-pb-reveal）。
 * 批次 2：countup 数字滚动（data-pb-countup）+ mask 逐词包盒（reveal="mask"）。
 * hover 微交互（data-pb-hover）与 wipe / parallax 是纯 CSS，见 Public/css/front/effects.css。
 *
 * 契约：docs/theme-adaptation.md 效果档位章。红线：
 * - 初始隐藏只在 html.pb-fx 标记类下生效，标记类由本脚本挂上
 *   （无 JS / reduced-motion 时内容一个不少）；
 * - prefers-reduced-motion：不挂标记类、不观察、不动画，CSS 同步降级；
 * - 可重入（契约六）：window.PBEffects.init(root) 幂等 + 监听
 *   pb:section-updated —— 设计模式局部刷新后新内容照样进场。
 */
(function () {
  'use strict';

  var STAGGER_MS = 120;
  var WORD_STAGGER_MS = 40;
  var COUNTUP_DURATION_MS = 2000;
  var COUNTUP_THRESHOLD = 0.3;

  /* 进场放行阈值：正常目标按 15% 可见比例放行（旧规则，时序不变）；
   * 目标高于约 6.7 倍视口高时，15% 的**面积**阈值永远达不到 —— 内容会永久
   * 停在 opacity:0（彻底消失）。所以：
   * ① 观察器补几档更小的比例阈值（超高目标靠它们拿回调）；
   * ② 放行条件按绝对可见高度兜底：min(15% 高度, 120px)。 */
  var REVEAL_THRESHOLD = 0.15;
  var REVEAL_MIN_VISIBLE = 120;

  var reduced = window.matchMedia
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---- 进场揭示（批次 1）+ mask 包词（批次 2）---- */

  function wrapMaskWords(el) {
    // 只包纯文本元素；带子元素的结构拆词会破坏标记，降级为普通淡入。
    if (el.dataset.pbMaskDone || el.children.length > 0) {
      return;
    }

    var words = (el.textContent || '').trim().split(/\s+/);
    if (words.length < 2) {
      return;
    }

    var fragment = document.createDocumentFragment();
    words.forEach(function (word, index) {
      var box  = document.createElement('span');
      var inner = document.createElement('span');

      box.className = 'pb-mw';
      inner.textContent = word;
      // 词间错峰挂内层 span（词盒本身无过渡，不与 hover 过渡冲突）。
      inner.style.transitionDelay = (index * WORD_STAGGER_MS) + 'ms';

      box.appendChild(inner);
      fragment.appendChild(box);
      fragment.appendChild(document.createTextNode(' '));
    });

    el.replaceChildren(fragment);
    el.dataset.pbMaskDone = '1';
  }

  function initReveal(root) {
    var scope = root || document;
    var nodes = scope.querySelectorAll('[data-pb-reveal]');

    if (!nodes.length) {
      return;
    }

    // 标记类：CSS 的初始隐藏规则只认它（无 JS = 永不隐藏）。
    document.documentElement.classList.add('pb-fx');

    if (!('IntersectionObserver' in window)) {
      nodes.forEach(function (el) {
        el.classList.add('pb-in');
      });

      return;
    }

    // 同组错峰：同一父元素下的兄弟按出现顺序依次入场（web-effects 034）。
    var groups = new Map();

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) {
          return;
        }

        var el = entry.target;

        // 放行判定：可见高度达标即进场。正常目标 = 15% 比例（旧时序不变）；
        // 超高目标 = 绝对可见高度兜底（120px），否则永远等不到。
        var visible = entry.intersectionRect.height;
        var need    = Math.min(entry.boundingClientRect.height * REVEAL_THRESHOLD, REVEAL_MIN_VISIBLE);

        if (visible < need) {
          return;
        }

        observer.unobserve(el);

        var parent = el.parentElement;
        var index  = groups.get(parent) || 0;
        groups.set(parent, index + 1);

        window.setTimeout(function () {
          el.classList.add('pb-in');
        }, index * STAGGER_MS);
      });
    }, {
      // 0.15 保留旧时序；更小的档位让超高目标也能拿到回调（兜底放行）。
      threshold: [0, 0.0005, 0.001, 0.005, 0.01, 0.05, 0.1, 0.15]
    });

    nodes.forEach(function (el) {
      // 幂等：重复 init（设计模式局部刷新）不重复观察 / 重复包词。
      if (el.dataset.pbFxReady) {
        return;
      }

      if ((el.getAttribute('data-pb-reveal') || '') === 'mask') {
        wrapMaskWords(el);
      }

      el.dataset.pbFxReady = '1';
      observer.observe(el);
    });
  }

  /* ---- countup 数字滚动（批次 2，web-effects 008 移植）----
   * HTML 先写终值（SEO / 无 JS 可见）；进视口 30% 后 0 → 终值，
   * 2s easeOutCubic，只播一次，结束回写原文案（保前缀后缀与分隔符）。 */

  function formatCount(value, decimals, useCommas) {
    var text = value.toFixed(decimals);

    if (useCommas) {
      var parts     = text.split('.');
      parts[0]      = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
      text          = parts.join('.');
    }

    return text;
  }

  /* 数字元素里可能带子标记（单位 / 标签 / <b>）：只改写**文本节点**，
   * 不动元素结构 —— 写 el.textContent 会把子节点整个删掉，收尾也救不回来。 */
  function countupTextNode(el) {
    var doc = el.ownerDocument;

    if (!doc || typeof doc.createTreeWalker !== 'function') {
      return null;
    }

    var showText = (window.NodeFilter && window.NodeFilter.SHOW_TEXT) || 4;
    var walker   = doc.createTreeWalker(el, showText);
    var node;

    while ((node = walker.nextNode())) {
      if (node.nodeValue && /\d/.test(node.nodeValue)) {
        return node;
      }
    }

    return null;
  }

  function playCountup(el) {
    if (el.dataset.pbCountDone) {
      return;
    }

    el.dataset.pbCountDone = '1';

    // 元素里没有带数字的文本节点（纯图标 / 空元素）→ 不动内容。
    var node = countupTextNode(el);

    if (!node) {
      return;
    }

    var original  = node.nodeValue;
    var raw       = original.trim();
    var target    = parseFloat(raw.replace(/[^0-9.]/g, ''));
    var hasTarget = isFinite(target) && raw !== '';

    if (!hasTarget) {
      return;
    }

    var decimals  = ((raw.split('.')[1] || '').replace(/[^0-9]/g, '')).length;
    var useCommas = /,\d{3}/.test(raw);
    var start     = 0;

    var tick = function (ts) {
      if (!start) {
        start = ts;
      }

      var progress = Math.min((ts - start) / COUNTUP_DURATION_MS, 1);
      var eased    = 1 - Math.pow(1 - progress, 3);

      node.nodeValue = formatCount(target * eased, decimals, useCommas);

      if (progress < 1) {
        window.requestAnimationFrame(tick);
      } else {
        node.nodeValue = original;
      }
    };

    window.requestAnimationFrame(tick);
  }

  function initCountup(root) {
    if (reduced) {
      return;
    }

    var scope = root || document;
    var nodes = scope.querySelectorAll('[data-pb-countup]');

    if (!nodes.length) {
      return;
    }

    if (!('IntersectionObserver' in window) || !window.requestAnimationFrame) {
      return;
    }

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) {
          return;
        }

        observer.unobserve(entry.target);
        playCountup(entry.target);
      });
    }, { threshold: COUNTUP_THRESHOLD });

    nodes.forEach(function (el) {
      if (el.dataset.pbCountReady) {
        return;
      }

      el.dataset.pbCountReady = '1';
      observer.observe(el);
    });
  }

  function init(root) {
    if (reduced) {
      return;
    }

    initReveal(root);
    initCountup(root);
  }

  // 设计模式：主题 JS 在局部刷新后派发 pb:section-updated
  // （theme-adaptation.md §6 契约六），新渲染的区块照样进场。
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

  window.PBEffects = { init: init };
})();
