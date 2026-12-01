/**
 * VocLab RDF import report download.
 *
 * Generates a UTF-8 plain-text file from the persistent
 * import report prepared by the PHP presentation module.
 */

(function () {

	'use strict';

	/**
	 * Downloads the provided text as a UTF-8 file.
	 */
	function downloadTextFile(content, filename) {

		const blob = new Blob(
			[content],
			{
				type: 'text/plain;charset=utf-8'
			}
		);

		const url = URL.createObjectURL(blob);

		const link = document.createElement('a');

		link.href = url;
		link.download = filename;

		document.body.appendChild(link);

		link.click();

		link.remove();

		// Release the temporary object URL after the download starts.
		window.setTimeout(function () {

			URL.revokeObjectURL(url);

		}, 1000);
	}


	/**
	 * Initializes the report download button.
	 */
	function initializeImportReport() {

		const button = document.getElementById(
			'download-import-report'
		);

		const reportData = document.getElementById(
			'import-report-data'
		);

		if (!button || !reportData) {
			return;
		}

		let content;

		try {

			content = JSON.parse(
				reportData.textContent
			);

		} catch (error) {

			console.error(
				'Unable to read the import report.',
				error
			);

			button.disabled = true;

			return;
		}

		if (typeof content !== 'string') {

			button.disabled = true;

			return;
		}

		button.addEventListener('click', function () {

			const filename =
				button.dataset.filename ||
				'voclab_import_report.txt';

			downloadTextFile(
				content,
				filename
			);

		});
	}


	if (document.readyState === 'loading') {

		document.addEventListener(
			'DOMContentLoaded',
			initializeImportReport
		);

	} else {

		initializeImportReport();
	}

})();