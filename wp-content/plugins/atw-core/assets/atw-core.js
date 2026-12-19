/* "Copy citation" button: shown only when the Clipboard API is available. */
document.querySelectorAll('[data-atw-copy]').forEach(function (button) {
	if (!navigator.clipboard) {
		return;
	}
	var text = button.parentElement.querySelector('.atw-cite__text');
	var label = button.textContent;
	// A polite live region tells screen-reader users whether the copy worked.
	var status = document.createElement('span');
	status.className = 'screen-reader-text';
	status.setAttribute('role', 'status');
	button.after(status);
	button.hidden = false;

	function show(message) {
		button.textContent = message;
		status.textContent = message;
		setTimeout(function () {
			button.textContent = label;
			status.textContent = '';
		}, 2000);
	}

	button.addEventListener('click', function () {
		navigator.clipboard.writeText(text.textContent.trim()).then(
			function () { show('Copied'); },
			function () { show('Copy failed. Select the text to copy it.'); }
		);
	});
});
