(function () {
	'use strict';

	const app = document.getElementById('pac-dec-admin-app-inner');

	if (!app) {
		return;
	}

	const highlightImportantNotes = () => {
		app.querySelectorAll('li:not(.pac-dec-changelog-important)').forEach((item) => {
			const walker = document.createTreeWalker(item, NodeFilter.SHOW_TEXT);
			let textNode = walker.nextNode();

			while (textNode) {
				const match = textNode.nodeValue.match(/^(\s*)IMPORTANT:\s*/);

				if (match) {
					const remainder = textNode.nodeValue.slice(match[0].length);
					const fragment = document.createDocumentFragment();
					const label = document.createElement('strong');

					label.textContent = 'Important:';
					fragment.append(match[1], label, ` ${remainder}`);
					textNode.parentNode.replaceChild(fragment, textNode);
					item.classList.add('pac-dec-changelog-important');
					break;
				}

				textNode = walker.nextNode();
			}
		});
	};

	highlightImportantNotes();

	new MutationObserver(highlightImportantNotes).observe(app, {
		childList: true,
		subtree: true,
	});
})();
