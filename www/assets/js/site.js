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
	}

	const navigationLink = event.target.closest('.site-navigation nav a');
	if (navigationLink) {
		closeNavigation();
	}
});

document.addEventListener('keydown', (event) => {
	if (event.key === 'Escape') {
		closeNavigation(true);
	}
});

function closeNavigation(returnFocus = false) {
	const navigation = document.querySelector('.site-navigation.is-open');
	if (!navigation) {
		return;
	}

	navigation.classList.remove('is-open');
	const toggle = navigation.querySelector('.navigation-toggle');
	toggle.setAttribute('aria-expanded', 'false');
	if (returnFocus) {
		toggle.focus();
	}
}
