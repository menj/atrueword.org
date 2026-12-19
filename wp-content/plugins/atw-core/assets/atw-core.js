/* "Copy citation" button: shown only when the Clipboard API is available. */
document.querySelectorAll('[data-atw-copy]').forEach(function (button) {
	if (!navigator.clipboard) {
		return;
	}
	var text = button.parentElement.querySelector('.atw-cite__text');
	button.hidden = false;
	button.addEventListener('click', function () {
		navigator.clipboard.writeText(text.textContent.trim()).then(function () {
			var label = button.textContent;
			button.textContent = 'Copied';
			setTimeout(function () { button.textContent = label; }, 2000);
		});
	});
});
