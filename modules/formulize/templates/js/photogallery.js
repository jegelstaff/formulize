/* Photo Gallery screens: start the viewer, and the thumbnail size switch. */
(function () {
	if (window.Lightbox3 && window.Lightbox3.Lightbox) {
		window.Lightbox3.Lightbox.init({ loop: true });
	}
	document.querySelectorAll('.formulize-photogallery').forEach(function (gallery) {
		var grid = gallery.querySelector('.formulize-photogallery-grid');
		var buttons = gallery.querySelectorAll('[data-size]');
		if (!grid) { return; }
		var storeKey = 'formulizePhotoGallerySize';
		function setSize(size) {
			grid.classList.toggle('formulize-photogallery-large', size === 'large');
			buttons.forEach(function (b) {
				var chosen = b.getAttribute('data-size') === size;
				b.setAttribute('aria-pressed', chosen ? 'true' : 'false');
				b.classList.toggle('fz-btn--primary', chosen);
			});
		}
		buttons.forEach(function (b) {
			b.addEventListener('click', function () {
				var size = b.getAttribute('data-size');
				setSize(size);
				try { localStorage.setItem(storeKey, size); } catch (e) {}
			});
		});
		try { var saved = localStorage.getItem(storeKey); if (saved === 'large' || saved === 'standard') { setSize(saved); } } catch (e) {}
	});
})();
