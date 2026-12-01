(function () {
	document.addEventListener('click', function (event) {
		var btn = event.target.closest('[data-calcopolis-confirm]');
		if (!btn) {
			return;
		}
		var message = btn.getAttribute('data-calcopolis-confirm') || 'Are you sure?';
		if (!window.confirm(message)) {
			event.preventDefault();
		}
	});
})();
