<?php

/**
 * RDF import report presentation utilities.
 *
 * Provides common functions for decoding, translating,
 * displaying and exporting persistent RDF import reports.
 */

require_once __DIR__ . '/i18n.php';


/**
 * Decodes a persistent RDF import report.
 */
function import_report_decode(?string $json): ?array
{
	if ($json === null || trim($json) === '') {
		return null;
	}

	$report = json_decode($json, true);

	if (
		!is_array($report) ||
		!isset($report['filename']) ||
		!isset($report['format']) ||
		!isset($report['imported_at']) ||
		!isset($report['validation_status']) ||
		!isset($report['stats']) ||
		!is_array($report['stats']) ||
		!isset($report['warnings']) ||
		!is_array($report['warnings'])
	) {
		return null;
	}

	return $report;
}


/**
 * Returns a human-readable RDF format name.
 */
function import_report_format_label(string $format): string
{
	return match ($format) {
		'turtle' => 'Turtle',
		'ntriples' => 'N-Triples',
		'rdfxml' => 'RDF/XML',
		default => $format
	};
}


/**
 * Formats the original import timestamp.
 *
 * UTC is explicitly displayed to avoid ambiguity.
 */
function import_report_format_date(string $value): string
{
	if ($value === '') {
		return '';
	}

	try {

		$date = new DateTimeImmutable($value);

		$date = $date->setTimezone(
			new DateTimeZone('UTC')
		);

		return $date->format('Y-m-d H:i:s') . ' UTC';

	} catch (Throwable $exception) {

		return $value;
	}
}


/**
 * Prepares translated import metadata.
 */
function import_report_metadata(array $report): array
{
	$status = $report['validation_status'] ?? 'pending';

	return [
		t('rdf_import_filename') =>
			$report['filename'] ?? '',

		t('rdf_import_report_format') =>
			import_report_format_label(
				$report['format'] ?? ''
			),

		t('rdf_import_report_date') =>
			import_report_format_date(
				$report['imported_at'] ?? ''
			),

		t('rdf_import_report_validation') =>
			t('status_' . $status)
	];
}


/**
 * Prepares translated import statistics.
 */
function import_report_statistics(array $report): array
{
	$stats = $report['stats'] ?? [];

	$result = [];

	foreach ($stats as $key => $value) {

		$result[] = [
			'label' => t('rdf_import_' . $key),
			'value' => is_scalar($value)
				? (string) $value
				: json_encode(
					$value,
					JSON_UNESCAPED_UNICODE |
					JSON_UNESCAPED_SLASHES |
					JSON_INVALID_UTF8_SUBSTITUTE
				)
		];
	}

	return $result;
}


/**
 * Translates the original import warnings.
 */
function import_report_warnings(array $report): array
{
	$result = [];

	foreach ($report['warnings'] ?? [] as $warning) {

		if (!isset($warning['key'])) {
			continue;
		}

		$result[] = t_params(
			$warning['key'],
			$warning['params'] ?? []
		);
	}

	return $result;
}


/**
 * Escapes report values for HTML output.
 */
function import_report_escape($value): string
{
	return htmlspecialchars(
		(string) $value,
		ENT_QUOTES | ENT_SUBSTITUTE,
		'UTF-8'
	);
}


/**
 * Renders the common HTML representation of an import report.
 */
function render_import_report(array $report): void
{
	$metadata = import_report_metadata($report);
	$statistics = import_report_statistics($report);
	$warnings = import_report_warnings($report);

	?>

	<h3 class="h6">
		<?= e('rdf_import_report_metadata') ?>
	</h3>

	<div class="table-responsive mb-3">
		<table class="table table-sm align-middle mb-0">
			<tbody>

				<?php foreach ($metadata as $label => $value): ?>

					<tr>
						<th scope="row" class="w-50">
							<?= import_report_escape($label) ?>
						</th>

						<td>
							<?= import_report_escape($value) ?>
						</td>
					</tr>

				<?php endforeach; ?>

			</tbody>
		</table>
	</div>

	<h3 class="h6">
		<?= e('rdf_import_summary') ?>
	</h3>

	<div class="table-responsive mb-3">
		<table class="table table-sm table-striped mb-0">
			<tbody>

				<?php foreach ($statistics as $statistic): ?>

					<tr>
						<th scope="row">
							<?= import_report_escape(
								$statistic['label']
							) ?>
						</th>

						<td class="text-end">
							<?= import_report_escape(
								$statistic['value']
							) ?>
						</td>
					</tr>

				<?php endforeach; ?>

			</tbody>
		</table>
	</div>

	<h3 class="h6">
		<?= e('rdf_import_warnings') ?>
	</h3>

	<?php if (empty($warnings)): ?>

		<p class="mb-3">
			<?= e('rdf_import_report_no_warnings') ?>
		</p>

	<?php else: ?>

		<ul class="mb-3">

			<?php foreach ($warnings as $warning): ?>

				<li>
					<?= import_report_escape($warning) ?>
				</li>

			<?php endforeach; ?>

		</ul>

	<?php endif; ?>

	<p class="small text-muted mb-0">
		<?= e('rdf_import_report_note') ?>
	</p>

	<?php
}


/**
 * Builds a plain-text representation of an import report.
 */
function import_report_build_text(
	array $report,
	string $vocabulary_title = ''
): string
{
	$separator = str_repeat('=', 60);
	$section_separator = str_repeat('-', 60);

	$lines = [
		'VocLab - ' . t('rdf_import_report'),
		$separator,
		''
	];

	if ($vocabulary_title !== '') {

		$lines[] = t('title') . ': ' . $vocabulary_title;
		$lines[] = '';
	}

	$lines[] = t('rdf_import_report_metadata');
	$lines[] = $section_separator;

	foreach (import_report_metadata($report) as $label => $value) {

		$lines[] = $label . ': ' . $value;
	}

	$lines[] = '';
	$lines[] = t('rdf_import_summary');
	$lines[] = $section_separator;

	foreach (import_report_statistics($report) as $statistic) {

		$lines[] = $statistic['label']
			. ': '
			. $statistic['value'];
	}

	$lines[] = '';
	$lines[] = t('rdf_import_warnings');
	$lines[] = $section_separator;

	$warnings = import_report_warnings($report);

	if (empty($warnings)) {

		$lines[] = t('rdf_import_report_no_warnings');

	} else {

		foreach ($warnings as $index => $warning) {

			$lines[] = ($index + 1)
				. '. '
				. $warning;
		}
	}

	$lines[] = '';
	$lines[] = $separator;
	$lines[] = t('rdf_import_report_note');
	$lines[] = '';

	return implode("\r\n", $lines);
}


/**
 * Builds a safe filename for the TXT report.
 */
function import_report_download_filename(
	array $report,
	string $prefix
): string
{
	$prefix = preg_replace(
		'/[^a-zA-Z0-9_-]/',
		'_',
		$prefix
	);

	if ($prefix === '') {
		$prefix = 'voclab';
	}

	$filename = $prefix . '_import_report';

	if (!empty($report['imported_at'])) {

		try {

			$date = new DateTimeImmutable(
				$report['imported_at']
			);

			$date = $date->setTimezone(
				new DateTimeZone('UTC')
			);

			$filename .= '_'
				. $date->format('Ymd_His')
				. '_UTC';

		} catch (Throwable $exception) {

			// Keep the filename without the timestamp.
		}
	}

	return $filename . '.txt';
}