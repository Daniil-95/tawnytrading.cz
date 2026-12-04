document.addEventListener('click', (event) => {
	const confirmButton = event.target.closest('[data-confirm]');
	if (confirmButton && !window.confirm(confirmButton.dataset.confirm)) {
		event.preventDefault();
	}

	const navigationToggle = event.target.closest('.navigation-toggle');
	if (navigationToggle) {
		const navigation = navigationToggle.closest('.site-navigation');
		const isOpen = navigation.classList.toggle('is-open');
		navigationToggle.classList.toggle('is-open', isOpen);
		navigation.querySelector('nav').inert = !isOpen;
		navigationToggle.setAttribute('aria-expanded', String(isOpen));
		navigationToggle.setAttribute('aria-label', isOpen ? 'Zavřít navigaci' : 'Otevřít navigaci');
		document.body.classList.toggle('site-navigation-open', isOpen);
		setPublicPageInert(isOpen);
		if (isOpen) {
			const firstLink = navigation.querySelector('nav a');
			if (firstLink) {
				firstLink.focus();
			}
		} else {
			navigationToggle.focus();
		}
	}

	if (event.target.closest('.site-navigation-backdrop')) {
		closeNavigation(true);
	}

	if (event.target.closest('.admin-sidebar-toggle')) {
		toggleAdminSidebar();
	}

	if (event.target.closest('.admin-sidebar-backdrop')) {
		closeAdminSidebar(true);
	}

	const carouselControl = event.target.closest('.work-carousel__button[data-carousel-direction]');
	if (carouselControl) {
		const carousel = carouselControl.closest('[data-work-carousel]');
		const currentIndex = Number(carousel.dataset.carouselIndex || 0);
		updateWorkCarousel(carousel, currentIndex + Number(carouselControl.dataset.carouselDirection));
	}

	const passwordToggle = event.target.closest('.password-toggle');
	if (passwordToggle) {
		const passwordInput = document.getElementById(passwordToggle.getAttribute('aria-controls'));
		const isVisible = passwordInput.type === 'password';
		passwordInput.type = isVisible ? 'text' : 'password';
		passwordToggle.classList.toggle('is-visible', isVisible);
		passwordToggle.setAttribute('aria-pressed', String(isVisible));
		passwordToggle.setAttribute('aria-label', isVisible ? 'Skrýt heslo' : 'Zobrazit heslo');
	}

	const navigationLink = event.target.closest('.site-navigation nav a');
	if (navigationLink) {
		closeNavigation();
	}

	if (event.target.closest('.admin-sidebar a')) {
		closeAdminSidebar();
	}
});

document.addEventListener('keydown', (event) => {
	if (event.key === 'Escape') {
		closeNavigation(true);
		closeAdminSidebar(true);
	}

	if (event.key === 'Tab') {
		const sidebar = document.querySelector('.admin-sidebar.is-open');
		const toggle = document.querySelector('.admin-sidebar-toggle');
		if (sidebar && toggle) {
			trapFocus(event, [toggle, ...sidebar.querySelectorAll('a[href], button:not([disabled])')]);
		}

		const navigation = document.querySelector('.site-navigation.is-open');
		const navigationToggle = navigation && navigation.querySelector('.navigation-toggle');
		if (navigation && navigationToggle) {
			trapFocus(event, [navigationToggle, ...navigation.querySelectorAll('nav a[href], nav button:not([disabled])')]);
		}
	}
});

function trapFocus(event, focusable) {
	if (focusable.length === 0) {
		return;
	}

	const currentIndex = focusable.indexOf(document.activeElement);
	if (
		currentIndex === -1
		|| (event.shiftKey && currentIndex === 0)
		|| (!event.shiftKey && currentIndex === focusable.length - 1)
	) {
		event.preventDefault();
		const target = event.shiftKey ? focusable[focusable.length - 1] : focusable[0];
		target.focus();
	}
}

function setPublicPageInert(isInert) {
	document.querySelectorAll('.skip-link, .site-header .brand, .site-header .header-phone, main#main, .site-footer')
		.forEach((element) => {
			element.inert = isInert;
		});
}

function toggleAdminSidebar() {
	const sidebar = document.querySelector('.admin-sidebar');
	const toggle = document.querySelector('.admin-sidebar-toggle');
	const backdrop = document.querySelector('.admin-sidebar-backdrop');
	if (!sidebar || !toggle || !backdrop) {
		return;
	}

	const isOpen = sidebar.classList.toggle('is-open');
	sidebar.inert = !isOpen;
	backdrop.classList.toggle('is-visible', isOpen);
	document.body.classList.toggle('admin-sidebar-open', isOpen);
	const adminMain = document.querySelector('.admin-main');
	if (adminMain) {
		adminMain.inert = isOpen;
	}
	toggle.classList.toggle('is-open', isOpen);
	toggle.setAttribute('aria-expanded', String(isOpen));
	toggle.setAttribute('aria-label', isOpen ? 'Zavřít navigaci administrace' : 'Otevřít navigaci administrace');
	if (isOpen) {
		const firstLink = sidebar.querySelector('.admin-sidebar-nav a');
		if (firstLink) {
			firstLink.focus();
		}
	} else {
		toggle.focus();
	}
}

function closeAdminSidebar(returnFocus = false) {
	const sidebar = document.querySelector('.admin-sidebar.is-open');
	if (!sidebar) {
		return;
	}

	sidebar.classList.remove('is-open');
	sidebar.inert = window.matchMedia('(max-width: 900px)').matches;
	const backdrop = document.querySelector('.admin-sidebar-backdrop');
	if (backdrop) {
		backdrop.classList.remove('is-visible');
	}
	document.body.classList.remove('admin-sidebar-open');
	const adminMain = document.querySelector('.admin-main');
	if (adminMain) {
		adminMain.inert = false;
	}
	const toggle = document.querySelector('.admin-sidebar-toggle');
	if (toggle) {
		toggle.classList.remove('is-open');
		toggle.setAttribute('aria-expanded', 'false');
		toggle.setAttribute('aria-label', 'Otevřít navigaci administrace');
	}
	if (returnFocus && toggle) {
		toggle.focus();
	}
}

function closeNavigation(returnFocus = false) {
	const navigation = document.querySelector('.site-navigation.is-open');
	if (!navigation) {
		return;
	}

	navigation.classList.remove('is-open');
	const toggle = navigation.querySelector('.navigation-toggle');
	navigation.querySelector('nav').inert = window.matchMedia('(max-width: 900px)').matches;
	toggle.classList.remove('is-open');
	toggle.setAttribute('aria-expanded', 'false');
	toggle.setAttribute('aria-label', 'Otevřít navigaci');
	document.body.classList.remove('site-navigation-open');
	setPublicPageInert(false);
	if (returnFocus) {
		toggle.focus();
	}
}

function initializeAnimatedDetails() {
	document.querySelectorAll('.service-details, .reference-more').forEach((details) => {
		const summary = details.querySelector('summary');
		const panel = details.querySelector('.service-details__panel, .reference-more__panel');
		if (!summary || !panel) {
			return;
		}

		summary.addEventListener('click', (event) => {
			event.preventDefault();
			if (details.dataset.animating === 'true') {
				return;
			}

			if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
				details.open = !details.open;
				panel.style.height = '';
				return;
			}

			details.dataset.animating = 'true';
			if (!details.open) {
				details.open = true;
				panel.style.height = '0px';
				panel.getBoundingClientRect();
				requestAnimationFrame(() => {
					panel.style.height = `${panel.scrollHeight}px`;
				});
			} else {
				panel.style.height = `${panel.scrollHeight}px`;
				panel.getBoundingClientRect();
				requestAnimationFrame(() => {
					panel.style.height = '0px';
				});
			}
		});

		panel.addEventListener('transitionend', (event) => {
			if (event.propertyName !== 'height' || details.dataset.animating !== 'true') {
				return;
			}

			if (details.open && panel.style.height !== '0px') {
				panel.style.height = 'auto';
			} else if (details.open) {
				details.open = false;
				panel.style.height = '';
			}
			delete details.dataset.animating;
		});
	});
}

function updateWorkCarousel(carousel, index, animate = true) {
	const track = carousel.querySelector('[data-carousel-track]');
	const viewport = carousel.querySelector('.work-carousel__viewport');
	const slides = Array.from(track.querySelectorAll('.work-carousel__slide:not([data-carousel-clone])'));
	if (slides.length === 0) {
		return;
	}

	const currentIndex = Number(carousel.dataset.carouselIndex || 0);
	const nextIndex = ((index % slides.length) + slides.length) % slides.length;
	let position = slides.length > 1 ? nextIndex + 1 : nextIndex;
	if (slides.length > 1 && index < 0 && currentIndex === 0) {
		position = 0;
	} else if (slides.length > 1 && index >= slides.length && currentIndex === slides.length - 1) {
		position = slides.length + 1;
	}

	const trackTransition = track.style.transition;
	if (!animate) {
		track.style.transition = 'none';
	}
	carousel.dataset.carouselIndex = String(nextIndex);
	carousel.dataset.carouselPosition = String(position);
	const activeSlide = track.children[position];
	const offset = activeSlide.offsetLeft - (viewport.clientWidth - activeSlide.offsetWidth) / 2;
	track.style.transform = `translate3d(-${offset}px, 0, 0)`;
	carousel.querySelectorAll('[data-carousel-direction]').forEach((button) => {
		button.disabled = slides.length < 2;
	});

	if (!animate) {
		track.getBoundingClientRect();
		track.style.transition = trackTransition;
	}
}

function initializeWorkCarouselGestures(carousel) {
	const viewport = carousel.querySelector('.work-carousel__viewport');
	const track = carousel.querySelector('[data-carousel-track]');
	let activePointerId = null;
	let startX = 0;
	let startY = 0;
	let startTranslationX = 0;
	let previousTransition = '';
	let isDragging = false;
	let suppressClick = false;

	viewport.addEventListener('pointerdown', (event) => {
		if (!event.isPrimary || event.button !== 0 || event.target.closest('.work-carousel__button')) {
			return;
		}

		activePointerId = event.pointerId;
		startX = event.clientX;
		startY = event.clientY;
		isDragging = false;
	});

	viewport.addEventListener('pointermove', (event) => {
		if (event.pointerId !== activePointerId) {
			return;
		}

		const deltaX = event.clientX - startX;
		const deltaY = event.clientY - startY;
		if (!isDragging) {
			if (Math.abs(deltaX) < 8 || Math.abs(deltaX) <= Math.abs(deltaY)) {
				return;
			}

			const transform = window.getComputedStyle(track).transform;
			startTranslationX = transform === 'none' ? 0 : new DOMMatrixReadOnly(transform).m41;
			previousTransition = track.style.transition;
			track.style.transition = 'none';
			isDragging = true;
			viewport.classList.add('is-dragging');
			track.getBoundingClientRect();
			viewport.setPointerCapture(event.pointerId);
		}

		event.preventDefault();
		track.style.transform = `translate3d(${startTranslationX + deltaX}px, 0, 0)`;
	}, { passive: false });

	const finishDrag = (event, shouldAdvance) => {
		if (event.pointerId !== activePointerId) {
			return;
		}

		if (isDragging) {
			const deltaX = event.clientX - startX;
			event.preventDefault();
			suppressClick = true;
			window.setTimeout(() => {
				suppressClick = false;
			}, 0);
			viewport.classList.remove('is-dragging');
			track.getBoundingClientRect();
			track.style.transition = previousTransition;

			const currentIndex = Number(carousel.dataset.carouselIndex || 0);
			if (shouldAdvance && Math.abs(deltaX) > Math.max(40, viewport.clientWidth * 0.1)) {
				updateWorkCarousel(carousel, currentIndex + (deltaX < 0 ? 1 : -1));
			} else {
				updateWorkCarousel(carousel, currentIndex);
			}
		}

		activePointerId = null;
		isDragging = false;
	};

	viewport.addEventListener('pointerup', (event) => finishDrag(event, true));
	viewport.addEventListener('pointercancel', (event) => finishDrag(event, false));
	viewport.addEventListener('click', (event) => {
		if (!suppressClick) {
			return;
		}

		event.preventDefault();
		event.stopImmediatePropagation();
		suppressClick = false;
	}, true);
}

function initializeWorkCarouselAutoplay(carousel, slideCount) {
	let timer = null;
	let isHovered = false;
	const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');

	const pause = () => {
		if (timer !== null) {
			window.clearTimeout(timer);
			timer = null;
		}
	};

	const resume = () => {
		pause();
		if (
			slideCount < 2
			|| motionPreference.matches
			|| document.hidden
			|| isHovered
			|| carousel.contains(document.activeElement)
		) {
			return;
		}

		timer = window.setTimeout(() => {
			updateWorkCarousel(carousel, Number(carousel.dataset.carouselIndex || 0) + 1);
			resume();
		}, 5000);
	};

	carousel.addEventListener('pointerenter', () => {
		isHovered = true;
		pause();
	});
	carousel.addEventListener('pointerleave', () => {
		isHovered = false;
		resume();
	});
	carousel.addEventListener('focusin', pause);
	carousel.addEventListener('focusout', () => window.setTimeout(resume, 0));
	document.addEventListener('visibilitychange', resume);
	motionPreference.addEventListener('change', resume);
	resume();

	return { pause, resume };
}

function initializeWorkCarouselLightbox(carousel, autoplay) {
	const gallery = carousel.querySelector('[data-carousel-gallery]');
	import('../vendor/photoswipe/photoswipe-lightbox.esm.min.js').then(({ default: PhotoSwipeLightbox }) => {
		const lightbox = new PhotoSwipeLightbox({
			gallery,
			children: 'a',
			pswpModule: () => import('../vendor/photoswipe/photoswipe.esm.min.js'),
		});
		lightbox.on('beforeOpen', autoplay.pause);
		lightbox.on('close', autoplay.resume);
		lightbox.init();
	});
}

function initializeWorkCarousels() {
	document.querySelectorAll('[data-work-carousel]').forEach((carousel) => {
		const track = carousel.querySelector('[data-carousel-track]');
		const slides = Array.from(track.querySelectorAll('.work-carousel__slide'));
		if (slides.length > 1) {
			const firstClone = slides[0].cloneNode(true);
			const lastClone = slides[slides.length - 1].cloneNode(true);
			[firstClone, lastClone].forEach((clone) => {
				clone.dataset.carouselClone = 'true';
				clone.setAttribute('aria-hidden', 'true');
				clone.setAttribute('inert', '');
				clone.querySelectorAll('a').forEach((link) => link.replaceWith(...link.childNodes));
			});
			track.append(firstClone);
			track.prepend(lastClone);
		}

		track.addEventListener('transitionend', (event) => {
			if (event.target !== track || event.propertyName !== 'transform') {
				return;
			}

			const position = Number(carousel.dataset.carouselPosition);
			if (position === 0) {
				updateWorkCarousel(carousel, slides.length - 1, false);
			} else if (position === slides.length + 1) {
				updateWorkCarousel(carousel, 0, false);
			}
		});
		updateWorkCarousel(carousel, 0, false);
		initializeWorkCarouselGestures(carousel);
		const autoplay = initializeWorkCarouselAutoplay(carousel, slides.length);
		initializeWorkCarouselLightbox(carousel, autoplay);
	});
}

function updateWorkCarousels() {
	document.querySelectorAll('[data-work-carousel]').forEach((carousel) => {
		updateWorkCarousel(carousel, Number(carousel.dataset.carouselIndex || 0), false);
	});
}

function updateAdminSidebarCurrentLink() {
	const links = document.querySelectorAll('.admin-sidebar-nav .admin-sidebar-link[href]');
	if (links.length === 0) {
		return;
	}

	const normalizePath = (path) => path.replace(/\/+$/, '') || '/';
	const currentPath = normalizePath(window.location.pathname);
	const currentHash = window.location.hash;
	const currentSection = new URLSearchParams(window.location.search).get('section');
	let activeLink = null;

	links.forEach((link) => {
		const target = new URL(link.href, window.location.href);
		const targetSection = target.searchParams.get('section');
		if (
			normalizePath(target.pathname) === currentPath
			&& target.hash === currentHash
			&& targetSection === currentSection
		) {
			activeLink = link;
		}
	});

	if (!activeLink) {
		links.forEach((link) => {
			const target = new URL(link.href, window.location.href);
			if (activeLink === null && normalizePath(target.pathname) === currentPath) {
				activeLink = link;
			}
		});
	}

	links.forEach((link) => {
		const isActive = link === activeLink;
		link.classList.toggle('is-active', isActive);
		if (isActive) {
			link.setAttribute('aria-current', 'page');
		} else {
			link.removeAttribute('aria-current');
		}
	});
}

updateAdminSidebarCurrentLink();
window.addEventListener('hashchange', updateAdminSidebarCurrentLink);
window.addEventListener('resize', () => {
	updateWorkCarousels();
	if (window.matchMedia('(min-width: 901px)').matches) {
		closeNavigation();
		const publicNavigation = document.querySelector('.site-navigation nav');
		if (publicNavigation) {
			publicNavigation.inert = false;
		}
		closeAdminSidebar();
		const adminSidebar = document.querySelector('.admin-sidebar');
		if (adminSidebar) {
			adminSidebar.inert = false;
		}
	}
});

initializeAnimatedDetails();
initializeWorkCarousels();
