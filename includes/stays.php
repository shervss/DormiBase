<?php
/** Move-in logic, shared by "Add tenant" and "Assign bed". */

/** Read and check the bed assignment fields. Returns [stay details, error message]. */
function read_stay_form(): array
{
    $stay = [
        'bed_id'        => post_text('bed_id', 10),
        'start_date'    => post_text('start_date', 10),
        'monthly_rent'  => post_money('monthly_rent'),
        'due_day'       => post_int('due_day'),
        'billing_start' => post_text('billing_start', 7) . '-01',
    ];

    $error = null;
    if (!is_valid_date($stay['start_date']) || $stay['start_date'] > date('Y-m-d')) {
        $error = 'Enter a valid move-in date that is not in the future.';
    } elseif ($stay['monthly_rent'] === null) {
        $error = 'Enter a valid monthly rent.';
    } elseif ($stay['due_day'] < 1 || $stay['due_day'] > 31) {
        $error = 'The due day must be from 1 to 31.';
    } elseif (!is_valid_date($stay['billing_start']) || $stay['billing_start'] < substr($stay['start_date'], 0, 7) . '-01') {
        $error = 'The first month to bill cannot be before the move-in month.';
    } elseif ($stay['billing_start'] > date('Y-m-01', strtotime('first day of next month'))) {
        $error = 'The first month to bill can be next month at the latest.';
    } elseif (!fetch_value("SELECT 1 FROM v_beds WHERE bed_id = ? AND status = 'Available'", [$stay['bed_id']])) {
        $error = 'Choose a bed that is available.';
    } elseif (fetch_value('SELECT 1 FROM bed_assignments WHERE bed_id = ? AND end_date > ? LIMIT 1', [$stay['bed_id'], $stay['start_date']])) {
        $error = 'Another tenant was still using that bed on the move-in date.';
    }
    return [$stay, $error];
}

/** Save the move-in. */
function start_stay(int $tenantId, array $stay): void
{
    query(
        'INSERT INTO bed_assignments (tenant_id, bed_id, start_date, moved_in_on, monthly_rent, due_day, billing_start)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$tenantId, $stay['bed_id'], $stay['start_date'], $stay['start_date'], $stay['monthly_rent'], $stay['due_day'], $stay['billing_start']]
    );
}

/** Drop-down of available beds, grouped by floor. */
function bed_select(string $selected = ''): string
{
    $html  = '<select class="form-select" name="bed_id" data-bed-rate aria-label="Bed" required><option value="">Choose a bed</option>';
    $floor = '';
    foreach (available_beds() as $bed) {
        if ($bed['floor_name'] !== $floor) {
            $html .= ($floor !== '' ? '</optgroup>' : '') . '<optgroup label="' . e($bed['floor_name']) . '">';
            $floor = $bed['floor_name'];
        }
        $html .= '<option data-rate="' . $bed['monthly_rate'] . '"' . ($bed['bed_id'] === $selected ? ' selected' : '') . '>'
               . e($bed['bed_id']) . '</option>';
    }
    return $html . ($floor !== '' ? '</optgroup>' : '') . '</select>';
}

/** The bed assignment fields of the form. */
function stay_fields(): string
{
    $bed  = post_text('bed_id', 10) ?: (is_string($_GET['bed'] ?? null) ? $_GET['bed'] : '');
    $rate = $bed ? fetch_value('SELECT monthly_rate FROM v_beds WHERE bed_id = ?', [$bed]) : '';
    ob_start(); ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Bed</label><?= bed_select($bed) ?></div>
        <div class="col-md-6"><label class="form-label" for="monthly_rent">Monthly rent (₱)</label>
            <input class="form-control" id="monthly_rent" name="monthly_rent" type="number" min="0" step="0.01"
                   value="<?= e(post_text('monthly_rent') ?: $rate) ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="start_date">Move-in date</label>
            <input class="form-control" id="start_date" name="start_date" type="date" max="<?= date('Y-m-d') ?>"
                   value="<?= e(post_text('start_date') ?: date('Y-m-d')) ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="due_day">Rent due every (day)</label>
            <input class="form-control" id="due_day" name="due_day" type="number" min="1" max="31"
                   value="<?= e(post_text('due_day') ?: date('j')) ?>" required></div>
        <div class="col-md-4"><label class="form-label" for="billing_start">First month to bill</label>
            <input class="form-control" id="billing_start" name="billing_start" type="month"
                   value="<?= e(post_text('billing_start') ?: date('Y-m')) ?>" required></div>
        <div class="col-12 form-text mt-2">For long-time tenants from the logbook, enter their real move-in date
            but keep the first month to bill as the current month.</div>
    </div>
    <?php
    return ob_get_clean();
}
