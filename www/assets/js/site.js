document.addEventListener('click', (event) => {
	const confirmButton = event.target.closest('[data-confirm]');
	if (confirmButton && !window.confirm(confirmButton.dataset.confirm)) {
		event.preventDefault();
	}

	const navigationToggle = event.target.closest('.navigation-toggle');
	if (navigationToggle) {
		const navigation = navigationToggle.closest('.site-navigation');
		const isOpen = navigation.classList.toggle('is-open');
		navigationToggle.setAttribute('aria-expanded', String(isOpen));
		navigationToggle.setAttribute('aria-label', isOpen ? 'Zavřít navigaci' : 'Otevřít navigaci');
	}

	if (event.target.closest('.admin-sidebar-toggle')) {
		toggleAdminSidebar();
	}

	if (event.target.closest('.admin-sidebar-backdrop')) {
		closeAdminSidebar(true);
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
		if (!sidebar || !toggle) {
			return;
		}

		const focusable = [toggle, ...sidebar.querySelectorAll('a[href], button:not([disabled])')];
		const currentIndex = focusable.indexOf(document.activeElement);
		const target = event.shiftKey ? focusable[focusable.length - 1] : focusable[0];
		if (
			currentIndex === -1
			|| (event.shiftKey && currentIndex === 0)
			|| (!event.shiftKey && currentIndex === focusable.length - 1)
		) {
			event.preventDefault();
			target.focus();
		}
	}
});

function toggleAdminSidebar() {
	const sidebar = document.querySelector('.admin-sidebar');
	const toggle = document.querySelector('.admin-sidebar-toggle');
	const backdrop = document.querySelector('.admin-sidebar-backdrop');
	if (!sidebar || !toggle || !backdrop) {
		return;
	}

	const isOpen = sidebar.classList.toggle('is-open');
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
	toggle.setAttribute('aria-expanded', 'false');
	toggle.setAttribute('aria-label', 'Otevřít navigaci');
	if (returnFocus) {
		toggle.focus();
	}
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
