/**
 * agenix-form-overrides.js
 * Applies per-field label and placeholder overrides for Agenix Form widget.
 * - Reads JSON from data-agenix-overrides on the .agenix-form-wrapper
 * - Targets fields by CF7 name attribute or arbitrary CSS selector
 * - Safely updates label textContent and input placeholder attributes
 * - Works in frontend and Elementor editor preview
 */

(function () {
    'use strict';

    /**
     * Safely parse JSON, return [] on error
     * @param {string} json
     * @returns {Array}
     */
    function safeParse(json) {
        try {
            var parsed = JSON.parse(json);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    /**
     * Find a field inside wrapper by CF7 name or CSS selector
     * @param {Element} wrapper
     * @param {string} selectorOrName
     * @returns {Element|null}
     */
    function findField(wrapper, selectorOrName) {
        if (!selectorOrName) return null;

        // Try by name attribute first (most reliable for CF7)
        try {
            var byName = wrapper.querySelector('[name="' + CSS.escape(selectorOrName) + '"]');
            if (byName) return byName;
        } catch (e) {
            // CSS.escape may not exist in older browsers; fallback below
            try {
                var byNameAlt = wrapper.querySelector('[name="' + selectorOrName + '"]');
                if (byNameAlt) return byNameAlt;
            } catch (ee) {
                // ignore
            }
        }

        // If not found, try as a CSS selector
        try {
            var el = wrapper.querySelector(selectorOrName);
            if (el) return el;
        } catch (err) {
            // invalid selector — ignore
        }

        // Try input[name^="..."] partial match fallback (if user provided partial)
        try {
            var partial = wrapper.querySelector('input[name^="' + selectorOrName + '"]');
            if (partial) return partial;
        } catch (e) {
            // ignore
        }

        return null;
    }

    /**
     * Find associated label for a field element
     * @param {Element} field
     * @param {Element} wrapper
     * @returns {Element|null}
     */
    function findLabelForField(field, wrapper) {
        if (!field) return null;

        // If field has id, try label[for="id"]
        if (field.id) {
            var lbl = wrapper.querySelector('label[for="' + CSS.escape(field.id) + '"]');
            if (lbl) return lbl;
            // fallback without CSS.escape
            lbl = wrapper.querySelector('label[for="' + field.id + '"]');
            if (lbl) return lbl;
        }

        // If field is inside a label (CF7 sometimes wraps), return closest label
        var parentLabel = field.closest('label');
        if (parentLabel && wrapper.contains(parentLabel)) return parentLabel;

        // Try previous sibling label
        var prev = field.previousElementSibling;
        if (prev && prev.tagName && prev.tagName.toLowerCase() === 'label') return prev;

        // Try searching for label within the same .wpcf7-form-control-wrap container
        var wrap = field.closest('.wpcf7-form-control-wrap');
        if (wrap) {
            var lblInside = wrap.querySelector('label');
            if (lblInside) return lblInside;
        }

        // As a last resort, search for a label that contains the field name text (not reliable)
        return null;
    }

    /**
     * Apply a single override item to a wrapper
     * @param {Element} wrapper
     * @param {Object} item
     */
    function applyOverrideItem(wrapper, item) {
        if (!item || !item.field_selector) return;

        var field = findField(wrapper, item.field_selector);
        if (!field) return;

        // Placeholder override
        if (item.override_placeholder) {
            try {
                if ('placeholder' in field) {
                    field.setAttribute('placeholder', item.override_placeholder);
                } else {
                    // For selects or custom controls, set data-placeholder as fallback
                    field.setAttribute('data-placeholder', item.override_placeholder);
                }
            } catch (e) {
                // ignore
            }
        }

        // Label override
        if (item.override_label) {
            var label = findLabelForField(field, wrapper);
            if (label) {
                // Replace text content only (safe)
                label.textContent = item.override_label;
            } else {
                // Insert a label before the field if none found
                try {
                    var newLabel = document.createElement('label');
                    newLabel.textContent = item.override_label;
                    // If field has id, set for attribute
                    if (field.id) newLabel.setAttribute('for', field.id);
                    field.parentNode.insertBefore(newLabel, field);
                } catch (e) {
                    // ignore
                }
            }
        }
    }

    /**
     * Apply overrides for a single wrapper element
     * @param {Element} wrapper
     */
    function applyOverridesToWrapper(wrapper) {
        if (!wrapper) return;
        var raw = wrapper.getAttribute('data-agenix-overrides');
        if (!raw) return;
        var overrides = safeParse(raw);
        if (!overrides.length) return;

        overrides.forEach(function (item) {
            applyOverrideItem(wrapper, item);
        });
    }

    /**
     * Apply overrides to all wrappers on the page
     */
    function applyAllOverrides() {
        var wrappers = document.querySelectorAll('.agenix-form-wrapper[data-agenix-overrides]');
        wrappers.forEach(function (wrap) {
            applyOverridesToWrapper(wrap);
        });
    }

    /**
     * Re-apply overrides for a specific wrapper when CF7 re-renders or Elementor updates
     * @param {Element} wrapper
     */
    function reapplyOnMutations(wrapper) {
        if (!wrapper) return;
        // Observe childList changes to reapply when CF7 replaces form HTML
        try {
            var obs = new MutationObserver(function (mutations) {
                // small debounce
                clearTimeout(wrapper._agenixTimeout);
                wrapper._agenixTimeout = setTimeout(function () {
                    applyOverridesToWrapper(wrapper);
                }, 80);
            });
            obs.observe(wrapper, { childList: true, subtree: true });
            // store observer so it can be disconnected later if needed
            wrapper._agenixObserver = obs;
        } catch (e) {
            // ignore if MutationObserver not available
        }
    }

    /**
     * Initialize: apply overrides and attach observers
     */
    function init() {
        var wrappers = document.querySelectorAll('.agenix-form-wrapper[data-agenix-overrides]');
        wrappers.forEach(function (wrap) {
            applyOverridesToWrapper(wrap);
            reapplyOnMutations(wrap);
        });
    }

    /**
     * Hook into DOM ready and Elementor events
     */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    // Elementor frontend: re-run when frontend initializes (covers editor preview)
    if (window.elementorFrontend) {
        try {
            window.elementorFrontend.hooks.addAction('frontend/element_ready/global', function () {
                // small timeout to allow element markup to settle
                setTimeout(init, 60);
            });
            // Also run on init
            window.elementorFrontend.hooks.addAction('frontend/init', function () {
                setTimeout(init, 60);
            });
        } catch (e) {
            // ignore if hooks not available
        }
    }

    // Elementor editor: re-run when editor loads or preview updates
    if (window.elementor) {
        try {
            window.elementor.on('preview:loaded', function () {
                setTimeout(init, 60);
            });
            window.elementor.on('change', function () {
                setTimeout(init, 60);
            });
        } catch (e) {
            // ignore
        }
    }

    // Contact Form 7: reapply after AJAX form replacement (wpcf7submit and wpcf7mailsent)
    document.addEventListener('wpcf7submit', function (ev) {
        // find nearest wrapper ancestor and reapply
        var target = ev && ev.target ? ev.target : null;
        if (target) {
            var wrap = target.closest('.agenix-form-wrapper');
            if (wrap) {
                setTimeout(function () {
                    applyOverridesToWrapper(wrap);
                }, 60);
            }
        }
    }, false);

    // Also listen for wpcf7mailsent which sometimes triggers DOM updates
    document.addEventListener('wpcf7mailsent', function (ev) {
        var target = ev && ev.target ? ev.target : null;
        if (target) {
            var wrap = target.closest('.agenix-form-wrapper');
            if (wrap) {
                setTimeout(function () {
                    applyOverridesToWrapper(wrap);
                }, 60);
            }
        }
    }, false);

    // Expose a global method for manual reapply if needed
    window.agenixFormOverrides = {
        applyAll: applyAllOverrides,
        applyTo: applyOverridesToWrapper
    };
})();
