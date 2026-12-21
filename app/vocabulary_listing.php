<?php

/**
 * Vocabulary listing renderer.
 *
 * Provides a reusable table component for the public catalogue,
 * administrator dashboard and regular user dashboard.
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/vocabularies.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/urls.php';


/**
 * Renders a vocabulary listing with optional management actions,
 * client-side filtering and sortable columns.
 */
function render_vocabulary_listing(
	array $vocabularies,
	string $heading,
	string $mode = 'public',
	?array $user = null,
	string $empty_message = 'no_vocabularies'
): void
{
	$is_managed = $mode !== 'public';

	// Define the columns according to the listing mode.
	$columns = match ($mode) {

		'admin' => [
			'id',
			'alias',
			'title',
			'description',
			'owner',
			'languages',
			'date'
		],

		'user' => [
			'id',
			'alias',
			'title',
			'description',
			'languages',
			'date'
		],

		default => [
			'title',
			'description',
			'languages'
		]
	};

	// Define the searchable fields.
	$search_columns = match ($mode) {

		'admin' => [
			'alias',
			'title',
			'description',
			'owner'
		],

		'user' => [
			'alias',
			'title',
			'description'
		],

		default => [
			'title',
			'description'
		]
	};

	$search_placeholder = match ($mode) {

		'admin' => 'search_admin_vocabularies',

		'user' => 'search_managed_vocabularies',

		default => 'search_public_vocabularies'
	};

	$total = count($vocabularies);

	?>

	<section class="mb-5 vocabulary-listing">

		<h2 class="mb-3">
			<?= e($heading) ?>
		</h2>

		<?php if ($total === 0): ?>

			<div class="alert alert-info">
				<?= e($empty_message) ?>
			</div>

		<?php else: ?>

			<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

				<input
					type="search"
					class="form-control vocabulary-listing-search"
					placeholder="<?= e($search_placeholder) ?>"
					aria-label="<?= e($search_placeholder) ?>"
					autocomplete="off"
				>

				<small class="text-muted">
					<?= e('vocabulary_listing_count') ?>:
					<span class="vocabulary-listing-count">
						<?= $total ?>
					</span>
					/
					<?= $total ?>
				</small>

			</div>

			<div class="table-responsive">

				<table class="table table-striped table-hover align-middle responsive-table vocabulary-listing-table">

					<thead>
						<tr>

							<?php foreach ($columns as $column): ?>

								<th
									scope="col"
									data-column="<?= $column ?>"
									<?php if ($is_managed): ?>
										aria-sort="<?= $column === 'title' ? 'ascending' : 'none' ?>"
									<?php endif; ?>
								>

                                <?php if ($is_managed): ?>

                                    <button
                                        type="button"
                                        class="btn btn-sm <?= $column === 'title' ? 'btn-secondary' : 'btn-outline-secondary' ?> vocabulary-listing-sort"
                                    >
                                        <?= e($column) ?>
                                        <span class="vocabulary-sort-indicator" aria-hidden="true"><?= $column === 'title' ? '▲' : '↕' ?></span>
                                    </button>

                                <?php else: ?>

                                    <?= e($column) ?>

                                <?php endif; ?>

								</th>

							<?php endforeach; ?>

							<?php if ($is_managed): ?>

								<th scope="col">
									<?= e('actions') ?>
								</th>

							<?php endif; ?>

						</tr>
					</thead>

					<tbody>

						<?php foreach ($vocabularies as $vocabulary): ?>

							<?php

								$id = (int) $vocabulary['id'];

								$title = $vocabulary['title'] ?? '';

								$owner_name = $vocabulary['owner_full_name'] ?? '';

								$owner_username = $vocabulary['owner_username'] ?? '';

								$values = [
									'id' => (string) $id,
									'alias' => $vocabulary['alias'] ?? '',
									'title' => $title,
									'description' => $vocabulary['description'] ?? '',
									'owner' => trim($owner_name . ' ' . $owner_username),
									'languages' => $vocabulary['available_languages'] ?? '',
									'date' => $vocabulary['created_at'] ?? ''
								];

								$search_values = [];

								foreach ($search_columns as $column) {

									$search_values[] = $values[$column];
								}

								$search_text = implode("\n", $search_values);

							?>

							<tr data-search="<?= htmlspecialchars($search_text, ENT_QUOTES, 'UTF-8') ?>">

								<?php foreach ($columns as $column): ?>

									<td
										data-label="<?= e($column) ?>"
										data-sort-value="<?= htmlspecialchars($values[$column], ENT_QUOTES, 'UTF-8') ?>"
									>

										<?php if ($column === 'title'): ?>

											<a
												href="<?= vocabulary_browse_url_html(
													$id,
													$vocabulary['alias'] ?? null
												) ?>"
												class="fw-semibold"
											>
												<?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
											</a>

										<?php elseif ($column === 'owner'): ?>

											<?php if (!empty($vocabulary['owner_id'])): ?>

												<?= htmlspecialchars($owner_name ?: $owner_username, ENT_QUOTES, 'UTF-8') ?>

												<?php if ($owner_name !== ''): ?>

													<br>

													<small class="text-muted">
														<?= htmlspecialchars($owner_username, ENT_QUOTES, 'UTF-8') ?>
													</small>

												<?php endif; ?>

											<?php else: ?>

												<em><?= e('no_associated_user') ?></em>

											<?php endif; ?>

										<?php else: ?>

											<?= htmlspecialchars($values[$column], ENT_QUOTES, 'UTF-8') ?>

										<?php endif; ?>

									</td>

								<?php endforeach; ?>

								<?php if ($is_managed && $user !== null): ?>

									<td data-label="<?= e('actions') ?>">

										<?php render_vocabulary_listing_actions($vocabulary, $user); ?>

									</td>

								<?php endif; ?>

							</tr>

						<?php endforeach; ?>

					</tbody>

				</table>

			</div>

			<div class="alert alert-info vocabulary-listing-no-results" hidden>
				<?= e('no_matching_vocabularies') ?>
			</div>

		<?php endif; ?>

	</section>

	<?php
}


/**
 * Renders management actions according to user permissions.
 */
function render_vocabulary_listing_actions(
    array $vocabulary,
    array $user
): void
{
    $id = (int) $vocabulary['id'];

    $alias = $vocabulary['alias'];

    $is_valid = ($vocabulary['validation_status'] ?? '') === 'valid';

    // The managed listing contains only vocabularies that
    // administrators, owners or collaborators can edit.
    $can_edit = true;

    $can_manage = $user['role'] === 'admin'
        || (int) ($vocabulary['created_by'] ?? 0) === (int) $user['id'];

    ?>

    <div class="d-flex flex-wrap gap-1">

        <a
            href="<?= vocabulary_browse_url_html($id, $alias) ?>"
            class="btn btn-sm <?= $is_valid ? 'btn-primary' : 'btn-warning' ?>"
        >
            <?= e($is_valid ? 'view' : 'review') ?>
        </a>

        <?php if ($can_edit): ?>

            <a
                href="<?= vocabulary_management_url_html(
                    'edit',
                    $id,
                    $alias
                ) ?>"
                class="btn btn-sm btn-primary"
            >
                <?= e('edit') ?>
            </a>

        <?php endif; ?>

        <?php if ($can_manage): ?>

            <a
                href="<?= vocabulary_management_url_html(
                    'permissions',
                    $id,
                    $alias
                ) ?>"
                class="btn btn-sm btn-primary"
            >
                <?= e('permissions') ?>
            </a>

            <form
                method="post"
                action="<?= vocabulary_management_url_html(
                    'delete',
                    $id,
                    $alias
                ) ?>"
                class="d-inline"
                onsubmit="return confirm(<?= htmlspecialchars(
                    json_encode(t('confirm_delete_vocabulary')),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>);"
            >

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="id"
                    value="<?= $id ?>"
                >

                <button
                    type="submit"
                    class="btn btn-sm btn-danger"
                >
                    <?= e('delete') ?>
                </button>

            </form>

        <?php endif; ?>

    </div>

    <?php
}