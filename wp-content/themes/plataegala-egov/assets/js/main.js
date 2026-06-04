'use strict';

// GLOBAL variables
const body = document.body; // the bode element :-)
const navbarCollapse = document.getElementById('plataEgalaMainMenu'); // the navbar collapse element
const navbarSearchFormDiv = document.querySelector('.navbar__search-form');
const siteHeader = document.querySelector('#masthead');
const wpmlObj = document.querySelector('.wpml-ls-statics-shortcode_actions');

document.addEventListener('DOMContentLoaded', function () {

	// 0. init top menu
	fixedNavbar();
	const mainMenu = document.querySelector('#plataEgalaMainMenu');

	// the main menu highlights the hover effect
	const topMenuHighlighter = menuHighlighter('#plataEgalaMainMenu', {
		targetSelector: '.highlight',
		activeClass: 'active',
		preventDefault: false,
		relativePosition: true,
	});
	setTimeout( () => {
		topMenuHighlighter.setActive('.active');
	}, 300);

	// 1. init Lazy Load Videos
	initLazyLoadVideos();

	// 2. init parallax effect on elements
	setElementParallax();

	// 3. rotate elements on scroll
	initRotateOnScroll();

	// 4. init animation visibility
	handleAnimationVisibility();

	// 5. changes the text of the collapse button (only for text-based buttons, not icon buttons)
	document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(button => {
		if (button.classList.contains('btn--accordion-toggle')) return; // skip icon buttons
		const targetId = button.getAttribute('data-bs-target');
		const targetElement = document.querySelector(targetId);
		if (!targetElement) return;

		targetElement.addEventListener('shown.bs.collapse', function() {
			const span = button.querySelector('span');
			const btn_active_txt = button.getAttribute('data-btn-active-txt');
			if (span && btn_active_txt) span.textContent = btn_active_txt;
		});

		targetElement.addEventListener('hidden.bs.collapse', function() {
			const span = button.querySelector('span');
			const btn_inactive_txt = button.getAttribute('data-btn-inactive-txt');
			if (span && btn_inactive_txt) span.textContent = btn_inactive_txt;
		});
	});

	// 5b. accordion title click — delegheaza click-ul pe titlu catre butonul +/×
	document.querySelectorAll('.accordion-header').forEach(header => {
		const title = header.querySelector('.accordion-title');
		const toggleBtn = header.querySelector('.btn--accordion-toggle');
		if (title && toggleBtn) {
			title.style.cursor = 'pointer';
			title.addEventListener('click', function() {
				toggleBtn.click();
			});
		}
	});

	// 6. play homepage YouTube video
	const videoPresentation = document.querySelector('#videoPresentation');
	if (videoPresentation) {
		playVideo(videoPresentation);
	}

	// 7. show/hide navabar search form
	const navbarSearchForm = document.querySelector('.navbar__search-form');
	document.querySelector('.search-trigger').addEventListener('click', function() {
		navbarSearchForm.classList.remove('d-none');
		navbarSearchForm.classList.add('d-flex');
	});
	document.querySelector('.close-search').addEventListener('click', function() {
		navbarSearchForm.classList.remove('d-flex');
		navbarSearchForm.classList.add('d-none');
	});

	// 8. wpml from the list display to dropdown
	initMobileDropdown();

	// 9. init navbar items reorganization
	initMobileItemsRearrange();

}); // end of the document ready


/**
 * Hover effects for menu items
 *
 * @param menuSelector
 * @param options
 * @returns {{setActive: function(*): void, clearActive: function(): void, destroy: function(): void}|null}
 */
function menuHighlighter(menuSelector, options = {}) {
	// Configuration with defaults
	const config = {
		targetSelector: options.targetSelector || '.target',
		linkSelector: options.linkSelector || 'a',
		activeClass: options.activeClass || 'active',
		preventDefault: options.preventDefault !== false,
		onActivate: options.onActivate || null,
		hideOnLeave: options.hideOnLeave !== false,
		useParentForActive: options.useParentForActive !== false,
		relativePosition: options.relativePosition !== false // New: use position relative to menu
	};

	// Elements
	const target = document.querySelector(config.targetSelector);
	const menu = document.querySelector(menuSelector);

	if (!target || !menu) {
		console.warn(`menuHighlighter: Menu "${menuSelector}" or target not found`);
		return null;
	}

	const links = menu.querySelectorAll(config.linkSelector);

	if (links.length === 0) {
		console.warn(`menuHighlighter: No links found in "${menuSelector}"`);
		return null;
	}

	let permanentActive = null;

	// Update target position
	function updateTargetPosition(link) {
		const linkRect = link.getBoundingClientRect();
		const menuRect = menu.getBoundingClientRect();

		target.style.width = `${linkRect.width}px`;
		target.style.height = `${linkRect.height}px`;

		if (config.relativePosition) {
			// Position relative to menu container
			target.style.left = `${linkRect.left - menuRect.left}px`;
			target.style.top = `${linkRect.top - menuRect.top}px`;
		} else {
			// Position absolute to page
			target.style.left = `${linkRect.left + window.pageXOffset}px`;
			target.style.top = `${linkRect.top + window.pageYOffset}px`;
		}

		target.style.transform = 'none';
		target.style.opacity = '1';
		target.style.visibility = 'visible';
	}

	// Hide target
	function hideTarget() {
		target.style.opacity = '0';
		target.style.visibility = 'hidden';
	}

	// Remove active class from all links
	function removeActiveClass() {
		links.forEach(link => {
			if (config.useParentForActive && link.parentNode) {
				link.parentNode.classList.remove(config.activeClass);
			} else {
				link.classList.remove(config.activeClass);
			}
		});
	}

	// Add active class to element
	function addActiveClass(link) {
		if (config.useParentForActive && link.parentNode) {
			link.parentNode.classList.add(config.activeClass);
		} else {
			link.classList.add(config.activeClass);
		}
	}

	// Check if element has active class
	function hasActiveClass(link) {
		if (config.useParentForActive && link.parentNode) {
			return link.parentNode.classList.contains(config.activeClass);
		} else {
			return link.classList.contains(config.activeClass);
		}
	}

	// Handle mouse enter
	function handleMouseEnter(event) {
		const link = event.currentTarget;

		removeActiveClass();
		addActiveClass(link);
		updateTargetPosition(link);

		if (config.onActivate) {
			config.onActivate(link);
		}
	}

	// Handle mouse leave from menu
	function handleMenuLeave() {
		if (config.hideOnLeave && !permanentActive) {
			removeActiveClass();
			hideTarget();
		} else if (permanentActive) {
			removeActiveClass();
			addActiveClass(permanentActive);
			updateTargetPosition(permanentActive);
		}
	}

	// Handle click to set permanent active
	function handleClick(event) {
		if (config.preventDefault) {
			event.preventDefault();
		}
		permanentActive = event.currentTarget;
	}

	// Handle resize
	function handleResize() {
		const activeLink = Array.from(links).find(link => hasActiveClass(link));

		if (activeLink && target.style.opacity !== '0') {
			updateTargetPosition(activeLink);
		}
	}

	// Attach event listeners
	links.forEach(link => {
		link.addEventListener('click', handleClick);
		link.addEventListener('mouseenter', handleMouseEnter);
	});

	menu.addEventListener('mouseleave', handleMenuLeave);
	window.addEventListener('resize', handleResize);

	// Initialize: check for pre-existing active item
	const activeLink = Array.from(links).find(link => hasActiveClass(link));

	if (activeLink) {
		permanentActive = activeLink;
		updateTargetPosition(activeLink);
	} else if (config.hideOnLeave) {
		hideTarget();
	}

	// Return API for programmatic control
	return {
		setActive: (selector) => {
			let link;

			// If it's a number, treat as index
			if (typeof selector === 'number') {
				if (selector >= 0 && selector < links.length) {
					link = links[selector];
				}
			}
			// If it's a string, use it as a selector
			else if (typeof selector === 'string') {
				link = menu.querySelector(selector);
			}
			// If it's null/undefined, find existing active
			else if (selector === null || selector === undefined) {
				link = Array.from(links).find(l => hasActiveClass(l));
			}

			if (link) {
				removeActiveClass();
				permanentActive = link;
				addActiveClass(link);
				updateTargetPosition(link);
			}
		},
		clearActive: () => {
			permanentActive = null;
			removeActiveClass();
			hideTarget();
		},
		destroy: () => {
			links.forEach(link => {
				link.removeEventListener('click', handleClick);
				link.removeEventListener('mouseenter', handleMouseEnter);
			});
			menu.removeEventListener('mouseleave', handleMenuLeave);
			window.removeEventListener('resize', handleResize);
		}
	};
}


/**
 * Lazy load videos handler using IntersectionObserver
 *
 * @since 1.0.0
 */
function initLazyLoadVideos() {
	let lazyVideos = [].slice.call(document.querySelectorAll("video.lazy"));

	if ("IntersectionObserver" in window) {
		let lazyVideoObserver = new IntersectionObserver(function(entries, observer) {
			entries.forEach(function(video) {
				if (video.isIntersecting) {
					for (let source in video.target.children) {
						let videoSource = video.target.children[source];
						if (typeof videoSource.tagName === "string" && videoSource.tagName === "SOURCE") {
							videoSource.src = videoSource.dataset.src;
						}
					}

					video.target.load();
					video.target.classList.remove("lazy");
					lazyVideoObserver.unobserve(video.target);
				}
			});
		});

		lazyVideos.forEach(function(lazyVideo) {
			lazyVideoObserver.observe(lazyVideo);
		});
	}
}

/**
 * Start counting numbers
 *
 * @since 1.0.0
 * @param target
 */
function startCounting( target ) {
	const counters = target.querySelectorAll('.count');

	counters.forEach( (counter) => {
		// const countTo = parseInt(counter.getAttribute( 'data-count-to'), 10);
		const countTo = parseFloat(counter.getAttribute('data-count-to'));
		const countDuration = parseInt(counter.getAttribute( 'data-duration'), 10) || 1000;

		const startValue = parseFloat(counter.textContent.replace(',', '.')) || 0;
		const startTime = performance.now();

		function updateCounter(currentTime) {
			const elapsedTime = currentTime - startTime;
			const progress = Math.min(elapsedTime / countDuration, 1);
			const currentCount = progress * (countTo - startValue) + startValue;

			counter.textContent = formatNumber(currentCount);

			if (progress < 1) {
				requestAnimationFrame(updateCounter);
			} else {
				counter.textContent = formatNumber(countTo);
			}
		}

		requestAnimationFrame(updateCounter);
	});
}


// format numbers and add a thousand separator (.)
function formatNumber(number) {
	// Convert to 1 decimal when needed and replace dot with comma
	const formatted = (number % 1 === 0)
		? number.toString()
		: number.toFixed(1);

	return formatted.replace('.', ',');
}

/**
 * Set parallax effect on elements
 *
 * @since 1.0.0
 */
function setElementParallax() {
	const bgParallaxElements    = document.querySelectorAll('.parallax');
	const imgParallaxElements   = document.querySelectorAll('.parallax-img');
	const videoParallaxElements = document.querySelectorAll('.parallax-video');

	if (
		!bgParallaxElements.length &&
		!imgParallaxElements.length &&
		!videoParallaxElements.length
	) return;

	// Dezactivează parallax pe ecrane mici (mobil / tablet)
	const isSmallScreen = window.matchMedia('(max-width: 767px)').matches;
	if (isSmallScreen) {
		bgParallaxElements.forEach(el => {
			el.style.backgroundPosition = 'center center';
		});
		[...imgParallaxElements, ...videoParallaxElements].forEach(el => {
			el.style.transform = 'translateY(0px)';
		});
		return;
	}

	let ticking = false;

	const updateParallax = () => {
		const scrollY = window.scrollY;
		const viewportHeight = window.innerHeight;

		// 1️⃣ DIV-uri cu background
		bgParallaxElements.forEach(el => {
			const rect = el.getBoundingClientRect();
			const elTop = rect.top + scrollY;
			const elHeight = rect.height;
			const speed = parseFloat(el.dataset.speed) || 0.075;

			if ((elTop + elHeight) > scrollY && elTop < (scrollY + viewportHeight)) {
				const offset = (scrollY - elTop) * speed;
				el.style.backgroundPosition = `center ${offset}px`;
			}
		});

		// 2️⃣ IMG + VIDEO (transform)
		[...imgParallaxElements, ...videoParallaxElements].forEach(el => {
			const rect = el.getBoundingClientRect();
			const elTop = rect.top + scrollY;
			const elHeight = rect.height;
			const speed = parseFloat(el.dataset.speed) || 0.15;

			if ((elTop + elHeight) > scrollY && elTop < (scrollY + viewportHeight)) {
				const offset = (scrollY - elTop) * speed;
				el.style.transform = `translateY(${offset}px)`;
				el.style.willChange = 'transform';
			}
		});

		ticking = false;
	};

	const onScrollOrResize = () => {
		if (!ticking) {
			requestAnimationFrame(updateParallax);
			ticking = true;
		}
	};

	// apel inițial
	updateParallax();

	window.addEventListener('scroll', onScrollOrResize, { passive: true });
	window.addEventListener('resize', onScrollOrResize);
}

// rotate elements on scroll
function initRotateOnScroll() {
	const elements = document.querySelectorAll('.rotate-on-scroll');

	const items = Array.from(elements).map(el => ({
		el,
		rotateFrom: parseFloat(el.getAttribute('rotate-from')) || 0,
		rotateTo: parseFloat(el.getAttribute('rotate-to')) || 0
	}));

	function handleScroll() {
		const windowHeight = window.innerHeight;

		items.forEach(item => {
			const { el, rotateFrom, rotateTo } = item;
			const rect = el.getBoundingClientRect();
			const elementHeight = rect.height;

			const isVisible = rect.top < windowHeight && rect.bottom > 0;

			let progress;

			if (isVisible) {
				// 0 = sub viewport, 1 = peste viewport
				progress = Math.max(
					0,
					Math.min(1, (windowHeight - rect.top) / (windowHeight + elementHeight))
				);
			} else if (rect.top >= windowHeight) {
				progress = 0;
			} else {
				progress = 1;
			}

			const rotation = rotateFrom + (rotateTo - rotateFrom) * progress;
			el.style.transform = `rotate(${rotation}deg)`;
		});
	}

	window.addEventListener('scroll', handleScroll, { passive: true });
	handleScroll();
}


function playVideo(videoElement) {
	const videoId = videoElement.dataset.videoId;

	if (!videoId) {
		console.error('No video ID found');
		return;
	}

	let player;
	let isPlaying = false;

	// Load YouTube IFrame API
	if (!window.YT) {
		const tag = document.createElement('script');
		tag.src = 'https://www.youtube.com/iframe_api';
		const firstScriptTag = document.getElementsByTagName('script')[0];
		firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
	}

	// Initialize player when API is ready
	function onYouTubeIframeAPIReady() {
		player = new YT.Player(videoElement, {
			height: '100%',
			width: '100%',
			videoId: videoId,
			playerVars: {
				autoplay: 0,
				rel: 0
			},
			events: {
				onStateChange: onPlayerStateChange
			}
		});
	}

	// Track player state
	function onPlayerStateChange(event) {
		if (event.data === YT.PlayerState.PLAYING) {
			isPlaying = true;
		} else {
			isPlaying = false;
		}
	}

	// Wait for API or initialize if already loaded
	if (window.YT && window.YT.Player) {
		onYouTubeIframeAPIReady();
	} else {
		window.onYouTubeIframeAPIReady = onYouTubeIframeAPIReady;
	}
}


// Add .visible class to elements when they come into view (onscroll) \\
window.addEventListener('scroll', handleAnimationVisibility);
window.addEventListener('resize', handleAnimationVisibility);
function handleAnimationVisibility() {
	document.querySelectorAll('.animate-on-scroll').forEach(function (element) {
		if (isElementInViewport(element) && !element.classList.contains('visible')) {
			setTimeout(() => {
				element.classList.add('visible');
			}, 100);
		}
	});
}
// -------------------------------------------------------------- \\

triggerModalClassOnBOdy();
function triggerModalClassOnBOdy() {

	// Add event listener for when the navbar is about to be shown
	navbarCollapse.addEventListener('show.bs.collapse', function () {
		body.classList.add('modal-open');
		siteHeader.classList.add('modal-open');
		wpmlObj.classList.remove('d-none');
		addBackdrop();
	});

	// Add event listener for when the navbar has been hidden
	navbarCollapse.addEventListener('hidden.bs.collapse', function () {
		body.classList.remove('modal-open');
		siteHeader.classList.remove('modal-open');
		wpmlObj.classList.add('d-none');
		removeBackdrop();
	});
}

// Function to create and append the modal-backdrop div
function addBackdrop() {
	const backdrop = document.createElement('div');
	backdrop.classList.add('modal-backdrop', 'fade', 'show');
	backdrop.setAttribute('id', 'navbar-backdrop');
	body.appendChild(backdrop);
}

// Function to remove the modal-backdrop div
function removeBackdrop() {
	const backdrop = document.getElementById('navbar-backdrop');
	if (backdrop) {
		backdrop.remove();
	}
}
// Add an event listener to the backdrop itself to close the navbar when clicked
document.addEventListener('click', function(event) {
	if (event.target && event.target.id === 'navbar-backdrop') {
		const bsCollapse = new bootstrap.Collapse(navbarCollapse, {
			toggle: false
		});
		bsCollapse.hide();
	}
});


// Check if an element is at least partially in the viewport \\
function isElementInViewport(el) {
	const rect = el.getBoundingClientRect();
	return (
		rect.top < (window.innerHeight || document.documentElement.clientHeight) &&
		rect.bottom > 0
	);
}
// -------------------------------------------------------------- \\

// Add a dropdown button for the wpml list (on mobile only)
function initMobileDropdown() {
	const container = document.querySelector('.wpml-ls-statics-shortcode_actions');
	if (!container) return;

	// Creează butonul doar dacă nu există deja
	if (!container.querySelector('.wpml-mobile-dropdown-btn') && isMobile()) {
		const currentLang = container.querySelector('.wpml-ls-current-language .wpml-ls-link');
		if (!currentLang) return;

		const currentLangText = currentLang.textContent.trim();
		const dropdown = container.querySelector('ul[role="menu"]');

		container.classList.add('dropdown');
		container.classList.add('init');
		dropdown.classList.add('dropdown-menu');

		const button = document.createElement('button');
		// ✅FIX 1: clasa include acum și `wpml-mobile-dropdown-btn`
		// pentru ca querySelector('.wpml-mobile-dropdown-btn') să funcționeze
		button.className = 'wpml-mobile-dropdown-btn btn btn-link dropdown-toggle';
		button.setAttribute('aria-label', 'Select language');
		button.setAttribute('data-bs-toggle', 'dropdown');
		button.setAttribute('aria-expanded', 'false');
		button.innerHTML = `<span>${currentLangText}</span>`;

		container.insertBefore(button, container.firstChild);

		button.addEventListener('click', function(e) {
			e.stopPropagation();
			container.classList.toggle('active');
			button.classList.toggle('active');
		});
	}

	// ✅ FIX 2: listener-ul de click se adăuga la fiecare apel al funcției.
	// Mutat în afara funcției și inițializat o singură dată.
}

// Închide dropdown când dai click în afara lui — inițializat O SINGURĂ DATĂ
document.addEventListener('click', function(e) {
	const container = document.querySelector('.wpml-ls-statics-shortcode_actions');
	if (container && !container.contains(e.target)) {
		container.classList.remove('active');
		const btn = container.querySelector('.wpml-mobile-dropdown-btn');
		if (btn) btn.classList.remove('active');
	}
});

function initMobileItemsRearrange() {
	const navbarNav = document.querySelector('.navbar-nav');

	if( isMobile() ) {
		navbarCollapse.insertBefore(navbarSearchFormDiv, navbarNav);
		navbarSearchFormDiv.classList.remove('d-none', 'position-absolute', 'top-0', 'start-0');
		navbarSearchFormDiv.classList.add('w-100');
		navbarSearchFormDiv.querySelector('.close-search').classList.add('d-none');
		insertAfter( document.querySelector('.navbar__actions'), wpmlObj );
		wpmlObj.classList.add('d-none');
	} else {
		return false;
	}

}

if( isMobile() ) {
	initMobileCollapse();
}
function initMobileCollapse() {
	const footerWidgets = document.querySelectorAll('.site-footer__menu');

	footerWidgets.forEach(widget => {
		const title = widget.querySelector('h3');
		const menuContainer = widget.querySelector('.menu-list');

		if (!title || !menuContainer) return;

		// Adaugă clasa pentru container
		menuContainer.classList.add('footer-menu-content', 'collapse');
		title.classList.add('has-collapse');

		// Adaugă event listener pe titlu
		title.addEventListener('click', function() {
			// Verifică dacă suntem pe mobile
			if (window.innerWidth < 576) {
				this.classList.toggle('active');
				menuContainer.classList.toggle('show');
			}
		});
	});
}

// Re-init on resize
let resizeTimer;
window.addEventListener('resize', function() {
	clearTimeout(resizeTimer);
	resizeTimer = setTimeout(function() {
		const btn = document.querySelector('.wpml-mobile-dropdown-btn');
		if (isMobile() && !btn) {
			initMobileDropdown();
		} else if (!isMobile() && btn) {
			btn.remove();
			document.querySelector('.wpml-ls-statics-shortcode_actions').classList.remove('active');
		}
		window.location.reload();
	}, 250);
});


// Check if is mobile
function isMobile() {
	return window.innerWidth <= 460;
}

window.addEventListener('scroll', fixedNavbar);
function fixedNavbar() {
	const navbarHeight = siteHeader.offsetHeight;
	const scrollTop = window.scrollY;
	if (scrollTop > navbarHeight) {
		siteHeader.classList.add('fixed-top');
		body.style.paddingTop = navbarHeight + 'px';
	} else {
		siteHeader.classList.remove('fixed-top');
		body.style.paddingTop = '0';
	}
}


function insertAfter(referenceNode, newNode) {
	referenceNode.parentNode.insertBefore(newNode, referenceNode.nextSibling);
}
