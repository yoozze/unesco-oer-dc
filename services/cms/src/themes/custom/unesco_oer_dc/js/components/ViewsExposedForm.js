/** @module components/ViewsExposedForm */

import Component from './Component';
import Form from './Form';

class ViewsExposedForm extends Form {
    /**
     * @type {HTMLButtonElement | null} Submit button element.
     */
    submit = null;

    /**
     * @type {HTMLButtonElement | null} Reset button element.
     */
    reset = null;

    /**
     * @type {HTMLDetailsElement | null} Details element.
     */
    details = null;

    /**
     * Whether document-level AJAX listeners are registered.
     *
     * @type {boolean}
     */
    static documentListenersBound = false;

    /**
     * Get component modifier name.
     *
     * @override
     * @returns {string} Component modifier name.
     */
    static get modifier() {
        return 'views-exposed-form';
    }

    /**
     * Session storage key for advanced-search open state.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     * @returns {string} Storage key.
     */
    static storageKey(form) {
        return `unescoViewsExposedAdvancedOpen:${form.id || 'default'}`;
    }

    /**
     * Whether the AJAX request belongs to a views exposed form refresh.
     *
     * @param {Object} settings - jQuery AJAX settings.
     * @returns {boolean}
     */
    static isViewsExposedFormAjax(settings) {
        if (!settings?.url) {
            return false;
        }

        return settings.url.includes('views/ajax') && Boolean(settings.extraData?.view_name);
    }

    /**
     * Resolve the exposed form targeted by a views AJAX request.
     *
     * @param {Object} settings - jQuery AJAX settings.
     * @returns {HTMLFormElement|null}
     */
    static findFormFromAjaxSettings(settings) {
        const viewDomId = settings?.extraData?.view_dom_id;
        if (viewDomId) {
            const view = document.querySelector(`.js-view-dom-id-${viewDomId}`);
            const form = view?.querySelector('form.views-exposed-form');
            if (form) {
                return form;
            }
        }

        return document.querySelector('form.views-exposed-form');
    }

    /**
     * Close open Select2 widgets inside the form.
     *
     * Select2 renders its dropdown on `body`; if the form is replaced by AJAX
     * while a dropdown is open, the menu can be left behind as an orphan.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     */
    static closeSelect2(form) {
        $(form)
            .find('select.select2-widget')
            .each(function closeWidget() {
                const $select = $(this);
                if ($select.data('select2')) {
                    $select.select2('close');
                }
            });
    }

    /**
     * Remove Select2 dropdown nodes that outlived an AJAX refresh.
     */
    static cleanupOrphanedSelect2Dropdowns() {
        $('body > .select2-dropdown').remove();
        $('.select2-container--open').removeClass('select2-container--open');
    }

    /**
     * Sync layout class used when Advanced search is expanded.
     *
     * News listing CSS uses this (with `:has` fallback) for the open-state
     * ~50/50 split against shared flex grow-swap rules.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     */
    static syncAdvancedOpenClass(form) {
        const details = form.querySelector('details');
        form.classList.toggle('is-advanced-open', Boolean(details?.open));
    }

    /**
     * Remember whether BEF "Advanced search" was expanded.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     */
    static persistAdvancedSearchState(form) {
        const details = form.querySelector('details');
        if (!details) {
            return;
        }

        sessionStorage.setItem(this.storageKey(form), details.open ? '1' : '0');
        this.syncAdvancedOpenClass(form);
    }

    /**
     * Restore advanced-search open state after an AJAX refresh.
     *
     * BEF only keeps the secondary details element open while a secondary filter
     * has a value. Once the last filter is cleared, it falls back to
     * `secondary_open: false`, which collapses the panel even if the user had
     * it open a moment ago.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     */
    static restoreAdvancedSearchState(form) {
        const details = form.querySelector('details');
        if (!details) {
            return;
        }

        if (sessionStorage.getItem(this.storageKey(form)) === '1') {
            details.open = true;
        }

        this.syncAdvancedOpenClass(form);
    }

    /**
     * Clear filters for an exposed form via Views AJAX (no full page reload).
     *
     * Native `form.reset()` restores render-time defaults (still filtered), so
     * fields are emptied explicitly before submitting.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     * @param {Event} [event] - Optional originating event.
     */
    static clearExposedForm(form, event = null) {
        event?.preventDefault();
        sessionStorage.setItem(this.storageKey(form), '0');
        this.closeSelect2(form);
        this.clearFormFields(form);

        const details = form.querySelector('details');
        if (details) {
            details.open = false;
            this.syncAdvancedOpenClass(form);
        }

        setTimeout(() => {
            // Sync Select2 UI from cleared <select>s; block BEF autosubmit per field
            // so we only trigger one Views AJAX submit below.
            $(form)
                .find('select.select2-widget')
                .each((_, select) => {
                    const $select = $(select);
                    $select.one('change', e => {
                        e.stopPropagation();
                    });
                    if ($select.data('select2')) {
                        $select.val(null).trigger('change');
                    } else {
                        $select.trigger('change');
                    }
                });

            form.querySelector('button[type="submit"]')?.click();
        }, 0);
    }

    /**
     * Register one-time AJAX hooks for all listing exposed forms.
     */
    static bindDocumentListeners() {
        if (this.documentListenersBound) {
            return;
        }

        this.documentListenersBound = true;

        // Views AJAX replaces the form node; keep Clear working without relying
        // on per-instance listeners that die with the old element.
        $(document).on(
            'click.unescoViewsExposedFormReset',
            'form.c-form--views-exposed-form button[type="reset"]',
            event => {
                const form = event.currentTarget.closest('form');
                if (!form) {
                    return;
                }

                this.clearExposedForm(form, event);
            },
        );

        $(document).on('ajaxSend.unescoViewsExposedForm', (event, xhr, settings) => {
            if (!this.isViewsExposedFormAjax(settings)) {
                return;
            }

            const form = this.findFormFromAjaxSettings(settings);
            if (!form) {
                return;
            }

            this.persistAdvancedSearchState(form);
            this.closeSelect2(form);
        });

        $(document).on('ajaxComplete.unescoViewsExposedForm', (event, xhr, settings) => {
            if (!this.isViewsExposedFormAjax(settings)) {
                return;
            }

            this.cleanupOrphanedSelect2Dropdowns();
            // Re-bind Advanced open state / instance helpers on the new form.
            this.init();
            const form = this.findFormFromAjaxSettings(settings);
            if (form) {
                this.restoreAdvancedSearchState(form);
            }
        });

        // Publisher autocomplete is excluded from BEF keyup autosubmit so the
        // suggestion menu can stay open; submit once a suggestion is chosen.
        $(document).on(
            'autocompleteselect.unescoPublisherFilter',
            'form.c-form--views-exposed-form input[name="field_source_value"]',
            event => {
                const form = event.target.closest('form');
                if (!form) {
                    return;
                }

                window.setTimeout(() => {
                    form.querySelector('[data-bef-auto-submit-click]')?.click() ||
                        form.querySelector('button[type="submit"]')?.click();
                }, 0);
            },
        );
    }

    /**
     * ViewsExposedForm constructor.
     *
     * @param {HtmlElement} element - DOM element to be initialized.
     * @param {Object} [options = {}] - Form options.
     */
    constructor(element, options = {}) {
        super(element, options);

        this.constructor.bindDocumentListeners();

        this.submit = this.element.querySelector('button[type="submit"]');
        this.reset = this.element.querySelector('button[type="reset"]');
        this.details = this.element.querySelector('details');

        this.constructor.restoreAdvancedSearchState(this.element);
        this.constructor.syncAdvancedOpenClass(this.element);

        if (this.details) {
            this.details.addEventListener('toggle', () => {
                this.constructor.persistAdvancedSearchState(this.element);
            });
        }

        this.element.addEventListener('submit', () => {
            this.constructor.persistAdvancedSearchState(this.element);
            this.constructor.closeSelect2(this.element);
        });
    }

    /**
     * Empty exposed filter controls.
     *
     * Native `form.reset()` only restores values from page render, which still
     * include the currently applied filters — so Clear appeared to do nothing.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     */
    static clearFormFields(form) {
        const preserveHidden = new Set([
            'form_build_id',
            'form_id',
            'form_token',
            'view_name',
            'view_display_id',
            'view_args',
            'view_path',
            'view_base_path',
            'view_dom_id',
        ]);

        // BEF link filters use a hidden input; empty string fails Form API
        // validation ("submitted value is not allowed"). Reset to All instead.
        const befLinkDefaults = this.getBefLinkDefaultValues(form);
        for (const name of befLinkDefaults.keys()) {
            preserveHidden.add(name);
        }

        form.querySelectorAll('input, select, textarea').forEach(element => {
            const { name, type, tagName } = element;

            if (type === 'submit' || type === 'button' || type === 'reset' || type === 'image') {
                return;
            }

            if (type === 'hidden') {
                if (!name || preserveHidden.has(name) || name.startsWith('ajax_')) {
                    return;
                }

                element.value = '';
                return;
            }

            if (type === 'checkbox' || type === 'radio') {
                element.checked = false;
                return;
            }

            if (tagName === 'SELECT') {
                if (element.multiple) {
                    Array.from(element.options).forEach(option => {
                        option.selected = false;
                    });
                } else {
                    element.value = '';
                }

                return;
            }

            element.value = '';
        });

        this.resetBefLinkFilters(form, befLinkDefaults);
    }

    /**
     * Map BEF links filter names to their All / first-option default values.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     * @returns {Map<string, string>}
     */
    static getBefLinkDefaultValues(form) {
        const defaults = new Map();

        form.querySelectorAll('.bef-links[data-name]').forEach(wrapper => {
            const name = wrapper.getAttribute('data-name');
            if (!name) {
                return;
            }

            const defaultLink =
                wrapper.querySelector('.bef-link[data-bef-value="All"]') ||
                wrapper.querySelector('.bef-link');
            defaults.set(name, defaultLink?.getAttribute('data-bef-value') ?? '');
        });

        return defaults;
    }

    /**
     * Restore BEF pill filters to All and sync selected state.
     *
     * @param {HTMLFormElement} form - Exposed form element.
     * @param {Map<string, string>} [defaults] - Optional precomputed defaults.
     */
    static resetBefLinkFilters(form, defaults = null) {
        const values = defaults ?? this.getBefLinkDefaultValues(form);

        values.forEach((defaultValue, name) => {
            const hidden = form.querySelector(`input[type="hidden"][name="${name}"]`);
            if (hidden) {
                hidden.value = defaultValue;
            }

            form.querySelectorAll(`input[type="radio"][name="${name}"]`).forEach(radio => {
                radio.checked = radio.value === defaultValue;
            });

            const wrapper = form.querySelector(`.bef-links[data-name="${name}"]`);
            if (!wrapper) {
                return;
            }

            wrapper.querySelectorAll('.bef-link').forEach(link => {
                link.classList.toggle(
                    'bef-link--selected',
                    link.getAttribute('data-bef-value') === defaultValue,
                );
            });
        });
    }
}

export default ViewsExposedForm;
