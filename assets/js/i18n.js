(function () {
    'use strict';

    var data = window.rsosesuI18nData || {};
    var catalog = data.catalog || {};
    var displayLocale = String(data.locale || 'de_DE').replace('_', '-');
    var regionNames = null;
    var currencyNames = null;
    if (data.enabled && window.Intl && typeof window.Intl.DisplayNames === 'function') {
        try {
            regionNames = new window.Intl.DisplayNames([displayLocale], { type: 'region' });
            currencyNames = new window.Intl.DisplayNames([displayLocale], { type: 'currency' });
        } catch (error) {
            regionNames = null;
            currencyNames = null;
        }
    }
    var patterns = Array.isArray(data.patterns) ? data.patterns.map(function (item) {
        return { expression: new RegExp(item.source, 'i'), target: item.target };
    }) : [];

    function translate(value) {
        if (typeof value !== 'string' || value === '') {
            return value;
        }
        var leading = (value.match(/^\s*/) || [''])[0];
        var trailing = (value.match(/\s*$/) || [''])[0];
        var clean = value.trim();
        if (!clean) {
            return value;
        }
        var translated = Object.prototype.hasOwnProperty.call(catalog, clean) ? catalog[clean] : null;
        if (translated === null) {
            patterns.some(function (pattern) {
                if (!pattern.expression.test(clean)) {
                    return false;
                }
                translated = clean.replace(pattern.expression, pattern.target);
                return true;
            });
        }
        return translated === null ? value : leading + translated + trailing;
    }

    window.rsosesuI18n = {
        locale: data.locale || 'en_US',
        translate: translate,
        t: function (source) { return translate(source).trim(); }
    };

    if (!data.enabled) {
        return;
    }

    var ignored = { SCRIPT: true, STYLE: true, CODE: true, PRE: true, TEXTAREA: true };

    function translateElement(root) {
        if (!root || root.nodeType !== 1 || ignored[root.tagName] || root.closest('[contenteditable="true"]')) {
            return;
        }
        if (root.tagName === 'OPTION' && root.parentElement && root.parentElement.tagName === 'SELECT') {
            var fieldName = root.parentElement.getAttribute('name') || '';
            var optionValue = String(root.value || '').toUpperCase();
            if (regionNames && /(?:^|\[)country\]?$/.test(fieldName) && /^[A-Z]{2}$/.test(optionValue)) {
                var regionLabel = null;
                try {
                    regionLabel = regionNames.of(optionValue);
                } catch (error) {
                    regionLabel = null;
                }
                if (regionLabel) {
                    root.textContent = regionLabel;
                }
            }
            if (currencyNames && /(?:^|\[)currency\]?$/.test(fieldName) && /^[A-Z]{3}$/.test(optionValue)) {
                var currencyLabel = null;
                try {
                    currencyLabel = currencyNames.of(optionValue);
                } catch (error) {
                    currencyLabel = null;
                }
                if (currencyLabel) {
                    root.textContent = currencyLabel + (root.textContent.indexOf('/') !== -1 ? ' / ' + optionValue : '');
                }
            }
        }
        ['title', 'aria-label', 'placeholder'].forEach(function (attribute) {
            if (!root.hasAttribute(attribute)) {
                return;
            }
            var current = root.getAttribute(attribute);
            var next = translate(current);
            if (next !== current) {
                root.setAttribute(attribute, next);
            }
        });
    }

    function translateTree(root) {
        if (!root) {
            return;
        }
        // textContent and innerHTML updates can add a text node directly to an
        // existing element. A TreeWalker only visits descendants, so handle
        // the text-node root before walking an element subtree.
        if (root.nodeType === 3) {
            var rootParent = root.parentElement;
            if (!rootParent || ignored[rootParent.tagName] || rootParent.closest('[contenteditable="true"]')) {
                return;
            }
            var translatedRoot = translate(root.nodeValue);
            if (translatedRoot !== root.nodeValue) {
                root.nodeValue = translatedRoot;
            }
            return;
        }
        if (root.nodeType === 1) {
            translateElement(root);
        }
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT);
        var node;
        while ((node = walker.nextNode())) {
            if (node.nodeType === 1) {
                translateElement(node);
                continue;
            }
            var parent = node.parentElement;
            if (!parent || ignored[parent.tagName] || parent.closest('[contenteditable="true"]')) {
                continue;
            }
            var next = translate(node.nodeValue);
            if (next !== node.nodeValue) {
                node.nodeValue = next;
            }
        }
    }

    function start() {
        translateTree(document.body);
        new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                if (mutation.type === 'characterData') {
                    var next = translate(mutation.target.nodeValue);
                    if (next !== mutation.target.nodeValue) {
                        mutation.target.nodeValue = next;
                    }
                    return;
                }
                if (mutation.type === 'attributes') {
                    translateElement(mutation.target);
                    return;
                }
                mutation.addedNodes.forEach(translateTree);
            });
        }).observe(document.body, {
            childList: true,
            subtree: true,
            characterData: true,
            attributes: true,
            attributeFilter: ['title', 'aria-label', 'placeholder']
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
}());
