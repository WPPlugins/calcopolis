(function () {
	function loadForm(el) {
		var hash = el.getAttribute('data-cp-hash');
		var src = el.getAttribute('data-cp-src');
		if (!hash || !src) {
			return;
		}
		if (window['cpLoaded_' + hash]) {
			return;
		}
		window['cpLoaded_' + hash] = 1;
		var s = document.createElement('script');
		s.src = src;
		s.async = true;
		el.parentNode.insertBefore(s, el.nextSibling);
	}

	function observe(el) {
		var hash = el.getAttribute('data-cp-hash');
		var target =
			document.getElementById('cp-loading-' + hash) || el;

		if (!('IntersectionObserver' in window)) {
			loadForm(el);
			return;
		}

		var observer = new IntersectionObserver(
			function (entries) {
				for (var i = 0; i < entries.length; i++) {
					if (entries[i].isIntersecting) {
						observer.disconnect();
						loadForm(el);
						break;
					}
				}
			},
			{ rootMargin: '200px' }
		);
		observer.observe(target);
	}

	function init() {
		var markers = document.querySelectorAll('[data-cp-lazy="1"]');
		for (var i = 0; i < markers.length; i++) {
			observe(markers[i]);
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
