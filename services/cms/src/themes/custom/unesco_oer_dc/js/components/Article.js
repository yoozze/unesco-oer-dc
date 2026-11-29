/** @module components/Article */

import convertToSlug from '../utils/convertToSlug';
import getStickyHeaderOffset from '../utils/getStickyHeaderOffset';
import Component from './Component';

const HEADINGS_SELECTOR = 'h2, h3';

/**
 * Mark a heading (or an ancestor) with this class to keep it out of the
 * "On this page" navigation.
 */
const NAV_EXCLUDE_SELECTOR = '.js-article-nav-exclude';

/** Extra space below the sticky header when deciding the active section. */
const ACTIVE_SECTION_GAP = 32;

/** Extra space below the sticky header when scrolling to a section. */
const SCROLL_SECTION_GAP = 24;

class Article extends Component {
    /**
     * @type {HTMLElement | null} Article title element.
     */
    title = null;

    /**
     * @type {HTMLElement | null} Article body element.
     */
    body = null;

    /**
     * @type {HTMLElement | null} Article body content element.
     */
    bodyContent = null;

    /**
     * @type {HTMLElement | null} Article main element.
     */
    main = null;

    /**
     * @type {HTMLElement | null} Article sidebar element.
     */
    sidebar = null;

    /**
     * @type {HTMLElement | null} Article navigation element.
     */
    nav = null;

    /**
     * @type {NodeListOf<Element>} List of article headings.
     */
    headings = [];

    /**
     * Get component block name.
     *
     * @override
     * @returns {string} Component block name.
     */
    static get block() {
        return 'c-article';
    }

    /**
     * Article constructor.
     *
     * @param {HtmlElement} element - DOM element to be initialized.
     * @param {Object} options - Article options.
     */
    constructor(element, options = {}) {
        super(element, options);

        this.title = this.element.querySelector(`.${Article.bem('title')}`);
        this.body = this.element.querySelector(`.${Article.bem('body')}`);
        this.bodyContent = this.body?.querySelector(`.${Article.bem('content')}`) || null;
        this.main = this.bodyContent?.querySelector(`.${Article.bem('main')}`) || null;
        this.sidebar = this.body?.querySelector(`.${Article.bem('sidebar')}`) || null;
        this.headings = [...(this.main?.querySelectorAll(HEADINGS_SELECTOR) || [])].filter(
            heading => !heading.closest(NAV_EXCLUDE_SELECTOR),
        );

        if (this.sidebar !== null && this.headings.length > 0 && this.options.articleNavTitle) {
            this.nav = this.createArticleNav();
            this.observeContentHeadings();
        }

        if (this.nav !== null) {
            this.nav.addEventListener('click', this.hadleNavLinkClick.bind(this));
        }
    }

    /**
     * Create article navigation.
     */
    createArticleNav() {
        const articleNav = document.createElement('nav');
        articleNav.classList.add('c-article__nav');
        // articleNav.setAttribute('aria-label', 'Article navigation');

        const articleNavTitle = document.createElement('p');
        articleNavTitle.classList.add('c-article__nav-title');
        articleNavTitle.textContent = this.options.articleNavTitle;
        articleNav.appendChild(articleNavTitle);

        const articleNavList = document.createElement('ul');
        articleNavList.classList.add('c-article__nav-list');
        articleNav.appendChild(articleNavList);

        /** @type {Set<string>} */
        const headingSlugs = new Set();

        const headings = [this.title, ...this.headings];
        headings.forEach(heading => {
            let id = convertToSlug(heading.textContent);
            let i = 1;
            while (headingSlugs.has(id)) {
                id = `${id}-${i}`;
                i++;
            }

            headingSlugs.add(id);
            heading.setAttribute('id', id);

            const articleNavListItem = document.createElement('li');
            articleNavListItem.classList.add('c-article__nav-item');

            const articleNavListItemLink = document.createElement('a');
            const level = heading.tagName.toLowerCase();
            articleNavListItemLink.classList.add(
                'c-article__nav-link',
                `c-article__nav-link--${level}`,
            );
            articleNavListItemLink.setAttribute('href', `#${id}`);
            articleNavListItemLink.textContent = heading.textContent;

            articleNavListItem.appendChild(articleNavListItemLink);
            articleNavList.appendChild(articleNavListItem);
        });

        this.sidebar.appendChild(articleNav);
        return articleNav;
    }

    /**
     * Document-relative top offset for an element.
     *
     * @param {HTMLElement} element
     * @returns {number}
     */
    getDocumentOffsetTop(element) {
        return element.getBoundingClientRect().top + window.pageYOffset;
    }

    /**
     * Sticky header height used for scroll-spy and in-page scroll targets.
     *
     * @returns {number}
     */
    getHeaderOffset() {
        return getStickyHeaderOffset();
    }

    /**
     * Observe content headings and keep a single nav item active.
     */
    observeContentHeadings() {
        if (!window.IntersectionObserver) {
            return;
        }

        const links = this.nav.querySelectorAll('a');
        if (links.length < 1) {
            return;
        }

        const navItems = {};
        links.forEach(link => {
            navItems[link.getAttribute('href').slice(1)] = link;
        });

        const headings = [this.title, ...this.headings].filter(Boolean);

        const updateActiveHeading = () => {
            const contentOffset = this.getHeaderOffset() + ACTIVE_SECTION_GAP;
            const offsetY = contentOffset + window.pageYOffset;
            let activeId = headings[0]?.id;

            for (const heading of headings) {
                if (this.getDocumentOffsetTop(heading) <= offsetY) {
                    activeId = heading.id;
                } else {
                    break;
                }
            }

            Object.values(navItems).forEach(link => {
                link.classList.remove('is-active');
            });

            if (activeId && navItems[activeId]) {
                navItems[activeId].classList.add('is-active');
            }
        };

        // rootMargin is approximate; the active item is resolved from the live
        // header height inside updateActiveHeading().
        const observer = new IntersectionObserver(updateActiveHeading, {
            root: null,
            rootMargin: `-${this.getHeaderOffset() + ACTIVE_SECTION_GAP}px 0px 0px 0px`,
            threshold: [0, 1],
        });

        headings.forEach(heading => {
            observer.observe(heading);
        });

        updateActiveHeading();
    }

    /**
     * Handle nav link click event.
     * @param {PointerEvent} event
     * @returns
     */
    hadleNavLinkClick(event) {
        if (event.target.tagName !== 'A') {
            return;
        }

        event.preventDefault();
        window.history.pushState({}, '', event.target.href);
        const hash = event.target.getAttribute('href');
        const linkTarget = document.getElementById(hash.slice(1));
        $('html, body').animate(
            {
                scrollTop: $(linkTarget).offset().top - this.getHeaderOffset() - SCROLL_SECTION_GAP,
            },
            500,
        );
    }
}

export default Article;
