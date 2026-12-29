(function () {
    'use strict';

    var DELIMITERS = [
        { left: '$$', right: '$$', display: true },
        { left: '\\[', right: '\\]', display: true },
        { left: '$',  right: '$',  display: false },
        { left: '\\(', right: '\\)', display: false }
    ];

    var OPTIONS = {
        delimiters: DELIMITERS,
        throwOnError: false,
        ignoredTags: ['script', 'noscript', 'style', 'textarea', 'pre', 'code', 'option'],
        ignoredClasses: ['katex', 'katex-display']
    };

    var queue = [];
    var scheduled = false;

    function insideKatex(node) {
        var n = node;
        while (n && n.nodeType === 1) {
            if (n.classList && (n.classList.contains('katex') || n.classList.contains('katex-display'))) {
                return true;
            }
            n = n.parentNode;
        }
        return false;
    }

    function renderNode(node) {
        if (!node) return;
        if (node.nodeType === 3) node = node.parentNode;
        if (!node || node.nodeType !== 1) return;
        if (!node.closest || !node.closest('.wqe')) return;
        if (insideKatex(node)) return;
        if (typeof window.renderMathInElement !== 'function') return;

        try {
            window.renderMathInElement(node, OPTIONS);
        } catch (e) {
            if (window.console) console.error('WQE KaTeX render failed', e);
        }
    }

    function flush() {
        scheduled = false;
        var list = queue;
        queue = [];
        for (var i = 0; i < list.length; i++) renderNode(list[i]);
    }

    function schedule(node) {
        if (!node) return;
        queue.push(node);
        if (scheduled) return;
        scheduled = true;
        if (window.requestAnimationFrame) {
            window.requestAnimationFrame(flush);
        } else {
            window.setTimeout(flush, 16);
        }
    }

    function renderAll(root) {
        var scope = root || document;
        if (!scope.querySelectorAll) return;
        var items = scope.querySelectorAll('.wqe');
        for (var i = 0; i < items.length; i++) renderNode(items[i]);
    }

    function observe() {
        if (typeof MutationObserver !== 'function') return;

        var obs = new MutationObserver(function (mutations) {
            for (var i = 0; i < mutations.length; i++) {
                var added = mutations[i].addedNodes;
                for (var j = 0; j < added.length; j++) {
                    var node = added[j];
                    if (node.nodeType === 3) {
                        schedule(node.parentNode);
                    } else if (node.nodeType === 1) {
                        schedule(node);
                    }
                }
            }
        });

        obs.observe(document.body, { childList: true, subtree: true });
    }

    function boot() {
        renderAll(document);
        observe();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    // Ручной вызов из других скриптов, если понадобится:
    // window.wqeRenderMath(document.querySelector('.wqe-feedback'))
    window.wqeRenderMath = function (el) { renderNode(el || document.querySelector('.wqe')); };
})();
