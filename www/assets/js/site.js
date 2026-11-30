document.addEventListener('click', (event) => {
	const confirmButton = event.target.closest('[data-confirm]');
	if (confirmButton && !window.confirm(confirmButton.dataset.confirm)) {
		event.preventDefault();
	}

	const navigationLink = event.target.closest('.site-navigation nav a');
	if (navigationLink) {
		document.querySelector('.site-navigation')?.removeAttribute('open');
	}
});

document.addEventListener('keydown', (event) => {
	if (event.key === 'Escape') {
		document.querySelector('.site-navigation[open]')?.removeAttribute('open');
	}
});
