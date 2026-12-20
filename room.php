<?php
/** One room and its beds. Caretakers can view it; only admins can change it. */
require 'includes/init.php';
require_role('admin', 'caretaker');

$roomId = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$room   = fetch_one('SELECT r.*, f.floor_name FROM rooms r JOIN floors f ON f.floor_code = r.floor_code WHERE room_id = ?', [$roomId]);
if (!$room) {
    flash('danger', 'Room not found.');
    redirect('rooms.php');
}
$roomId = $room['room_id'];

if (form_submitted() && is_admin()) {
    $action = post_text('action');
    $bedId  = post_text('bed_id', 10);

    if ($action === 'change_rate') {
        $rate = post_money('monthly_rate');
        if ($rate === null) {
            flash('danger', 'Enter a valid rent.');
        } else {
            query('UPDATE rooms SET monthly_rate = ? WHERE room_id = ?', [$rate, $roomId]);
            flash('success', 'Default rent updated. It applies to new tenants of this room.');
        }

    } elseif ($action === 'add_bed') {
        $number = (int) fetch_value('SELECT COALESCE(MAX(bed_number), 0) + 1 FROM beds WHERE room_id = ?', [$roomId]);
        query('INSERT INTO beds (bed_id, room_id, bed_number) VALUES (?, ?, ?)', [make_bed_id($roomId, $number), $roomId, $number]);
        flash('success', 'Bed ' . make_bed_id($roomId, $number) . ' added.');

    } elseif ($action === 'delete_room') {
        try {
            db()->beginTransaction();
            query('DELETE FROM beds WHERE room_id = ?', [$roomId]);
            query('DELETE FROM rooms WHERE room_id = ?', [$roomId]);
            db()->commit();
            flash('success', "Room $roomId removed.");
            redirect('rooms.php');
        } catch (PDOException $exception) {
            db()->rollBack();
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            // The foreign keys protect rooms that appear in past records
            flash('danger', 'This room has tenant records, so it cannot be removed. Set its empty beds to maintenance instead.');
        }

    } elseif ($action === 'toggle_maintenance') {
        $bed = fetch_one("SELECT * FROM v_beds WHERE bed_id = ? AND room_id = ? AND status <> 'Occupied'", [$bedId, $roomId]);
        if ($bed) {
            query('UPDATE beds SET under_maintenance = 1 - under_maintenance WHERE bed_id = ?', [$bedId]);
            flash('success', $bedId . ($bed['under_maintenance'] ? ' is available again.' : ' is now under maintenance.'));
        } else {
            flash('danger', 'An occupied bed cannot be placed under maintenance.');
        }

    } elseif ($action === 'delete_bed') {
        if (count(fetch_all('SELECT bed_id FROM beds WHERE room_id = ?', [$roomId])) < 2) {
            flash('danger', 'A room must keep at least one bed.');
            redirect('room.php?id=' . $roomId);
        }
        try {
            query('DELETE FROM beds WHERE bed_id = ? AND room_id = ?', [$bedId, $roomId]);
            flash('success', 'Bed ' . $bedId . ' removed.');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            // The foreign keys protect beds that appear in past records
            flash('danger', 'This bed has tenant records, so it cannot be removed. Mark it as under maintenance instead.');
        }
    }
    redirect('room.php?id=' . $roomId);
}

$beds    = fetch_all('SELECT * FROM v_beds WHERE room_id = ? ORDER BY bed_number', [$roomId]);
$history = fetch_all(
    "SELECT a.*, CONCAT(t.first_name, ' ', t.last_name) AS tenant_name
     FROM bed_assignments a JOIN beds b ON b.bed_id = a.bed_id JOIN tenants t ON t.tenant_id = a.tenant_id
     WHERE b.room_id = ? ORDER BY a.start_date DESC, a.assignment_id DESC",
    [$roomId]
);

$pageTitle  = 'Room ' . $roomId;
$activePage = 'rooms.php';
require 'includes/header.php';
?>
<a class="btn btn-light mb-3" href="rooms.php"><i data-lucide="arrow-left"></i>All rooms</a>

<section class="panel">
    <div class="panel-head">
        <div><h2><?= e($room['floor_name']) ?></h2>
            <span class="muted">Default rent: <?= peso($room['monthly_rate']) ?> per bed each month</span></div>
        <?php if (is_admin()): ?>
            <form method="post" class="d-flex gap-2">
                <?= csrf_field() ?><input type="hidden" name="action" value="change_rate">
                <input class="form-control" style="width: 125px" name="monthly_rate" type="number" min="0" step="0.01"
                       value="<?= $room['monthly_rate'] ?>" aria-label="Default rent" required>
                <button class="btn btn-outline-primary text-nowrap">Update rent</button>
            </form>
            <form method="post">
                <?= csrf_field() ?><input type="hidden" name="action" value="add_bed">
                <button class="btn btn-primary"><i data-lucide="plus"></i>Add bed</button>
            </form>
            <form method="post" data-confirm="Remove room <?= e($roomId) ?> and all of its beds?">
                <?= csrf_field() ?><input type="hidden" name="action" value="delete_room">
                <button class="btn btn-light">Remove room</button>
            </form>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Bed ID</th><th>Status</th><th>Tenant</th><th>Since</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($beds as $bed): ?>
                <tr>
                    <td class="nowrap"><strong><?= e($bed['bed_id']) ?></strong></td>
                    <td><?= status_badge($bed['status']) ?></td>
                    <td><?php if ($bed['tenant_id']): ?><a href="tenant.php?id=<?= $bed['tenant_id'] ?>"><?= e($bed['tenant_name']) ?></a><?php else: ?>—<?php endif; ?></td>
                    <td class="nowrap"><?= show_date($bed['start_date']) ?></td>
                    <td><div class="actions">
                        <?php if ($bed['status'] === 'Available'): ?>
                            <a class="btn btn-sm btn-outline-primary" href="tenant_form.php?bed=<?= e($bed['bed_id']) ?>">Add tenant</a>
                        <?php endif; ?>
                        <?php if (is_admin() && $bed['status'] !== 'Occupied'): ?>
                            <form method="post">
                                <?= csrf_field() ?><input type="hidden" name="action" value="toggle_maintenance">
                                <input type="hidden" name="bed_id" value="<?= e($bed['bed_id']) ?>">
                                <button class="btn btn-sm btn-light"><?= $bed['under_maintenance'] ? 'Mark available' : 'Set maintenance' ?></button>
                            </form>
                            <form method="post" data-confirm="Remove bed <?= e($bed['bed_id']) ?>?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete_bed">
                                <input type="hidden" name="bed_id" value="<?= e($bed['bed_id']) ?>">
                                <button class="btn btn-sm btn-light">Remove</button>
                            </form>
                        <?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2 class="mb-3">Room logbook</h2>
    <table class="table data-table" data-empty="No one has stayed in this room yet.">
        <thead><tr><th>Tenant</th><th>Bed</th><th>Move-in</th><th>Move-out</th></tr></thead>
        <tbody>
        <?php foreach ($history as $stay): ?>
            <tr>
                <td><a href="tenant.php?id=<?= $stay['tenant_id'] ?>"><?= e($stay['tenant_name']) ?></a></td>
                <td class="nowrap"><?= e($stay['bed_id']) ?></td>
                <td class="nowrap" data-order="<?= $stay['start_date'] ?>"><?= show_date($stay['start_date']) ?></td>
                <td class="nowrap" data-order="<?= $stay['end_date'] ?>"><?= $stay['end_date'] ? show_date($stay['end_date']) : 'Present' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require 'includes/footer.php'; ?>
