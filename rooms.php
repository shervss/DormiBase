<?php
/** All rooms by floor, with the status of every bed. */
require 'includes/init.php';
require_role('admin', 'caretaker');

// Add a room (admin only). The next room number on the floor is used.
if (form_submitted() && is_admin()) {
    $floor    = post_text('floor_code', 1);
    $bedCount = post_int('bed_count');
    $rate     = post_money('monthly_rate');
    $last     = (int) fetch_value('SELECT MAX(CAST(SUBSTRING(room_id, 2) AS UNSIGNED)) FROM rooms WHERE floor_code = ?', [$floor]);
    $roomId   = $floor . sprintf('%02d', $last + 1);

    if (!fetch_value('SELECT 1 FROM floors WHERE floor_code = ?', [$floor]) || $rate === null || $bedCount < 1 || $bedCount > 12) {
        flash('danger', 'Choose a floor, 1 to 12 beds, and a valid rent.');
    } else {
        db()->beginTransaction();
        query('INSERT INTO rooms (room_id, floor_code, monthly_rate) VALUES (?, ?, ?)', [$roomId, $floor, $rate]);
        for ($number = 1; $number <= $bedCount; $number++) {
            query('INSERT INTO beds (bed_id, room_id, bed_number) VALUES (?, ?, ?)', [make_bed_id($roomId, $number), $roomId, $number]);
        }
        db()->commit();
        flash('success', "Room $roomId added. Number of beds: $bedCount.");
    }
    redirect('rooms.php');
}

$floors        = fetch_all('SELECT * FROM floors ORDER BY floor_code');
$onlyAvailable = ($_GET['show'] ?? '') === 'available';

// Group the beds: $rooms[floor code][room ID] = list of beds
$rooms = [];
foreach (fetch_all('SELECT * FROM v_beds ORDER BY room_id, bed_number') as $bed) {
    $rooms[$bed['floor_code']][$bed['room_id']][] = $bed;
}

/** How many beds in a list are available. */
function count_available(array $beds): int
{
    return count(array_filter($beds, fn($bed) => $bed['status'] === 'Available'));
}

$pageTitle  = 'Rooms & Beds';
$activePage = 'rooms.php';
require 'includes/header.php';
?>
<div class="d-flex flex-wrap align-items-center gap-3 mb-4">
    <ul class="nav nav-pills">
        <li class="nav-item"><a class="nav-link <?= $onlyAvailable ? '' : 'active' ?>" href="rooms.php">All rooms</a></li>
        <li class="nav-item"><a class="nav-link <?= $onlyAvailable ? 'active' : '' ?>" href="rooms.php?show=available">With available beds</a></li>
    </ul>
    <span class="key"><span class="bed-dot"></span>Available</span>
    <span class="key"><span class="bed-dot occupied"></span>Occupied</span>
    <span class="key"><span class="bed-dot maintenance"></span>Maintenance</span>
    <?php if (is_admin()): ?>
        <button class="btn btn-primary ms-auto" data-bs-toggle="modal" data-bs-target="#roomModal"><i data-lucide="plus"></i>Add room</button>
    <?php endif; ?>
</div>

<?php foreach ($floors as $floor):
    $floorRooms = $rooms[$floor['floor_code']] ?? [];
    $floorTotal = array_sum(array_map('count_available', $floorRooms)); ?>
    <div class="panel-head mt-4 mb-2">
        <h2><?= e($floor['floor_name']) ?></h2>
        <span class="muted"><?= count($floorRooms) ?> rooms, <?= $floorTotal ?> available beds</span>
    </div>
    <div class="room-grid">
        <?php foreach ($floorRooms as $roomId => $beds):
            $available = count_available($beds);
            if ($onlyAvailable && $available === 0) continue; ?>
            <a class="room-card" href="room.php?id=<?= e($roomId) ?>">
                <header>
                    <strong><?= e($roomId) ?></strong>
                    <small class="muted"><?= $available ? $available . ' available' : 'None available' ?></small>
                </header>
                <div class="bed-dots">
                    <?php foreach ($beds as $bed): ?>
                        <span class="bed-dot <?= strtolower($bed['status']) ?>"
                              title="<?= e($bed['bed_id'] . ': ' . ($bed['tenant_name'] ?? $bed['status'])) ?>">B<?= $bed['bed_number'] ?></span>
                    <?php endforeach; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>

<?php if (is_admin()): ?>
<div class="modal fade" id="roomModal" tabindex="-1" aria-labelledby="roomTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" method="post">
            <div class="modal-header"><h2 id="roomTitle">Add room</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <label class="form-label" for="floor">Floor</label>
                <select class="form-select mb-3" id="floor" name="floor_code">
                    <?php foreach ($floors as $floor): ?>
                        <option value="<?= e($floor['floor_code']) ?>"><?= e($floor['floor_name']) ?> (<?= e($floor['floor_code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
                <div class="row g-3">
                    <div class="col-6"><label class="form-label" for="bedCount">Number of beds</label>
                        <input class="form-control" id="bedCount" name="bed_count" type="number" min="1" max="12" value="4" required></div>
                    <div class="col-6"><label class="form-label" for="roomRate">Monthly rent per bed (₱)</label>
                        <input class="form-control" id="roomRate" name="monthly_rate" type="number" min="0" step="0.01" value="5000.00" required></div>
                </div>
                <div class="form-text">The next room number on that floor is assigned automatically.</div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add room</button></div>
        </form>
    </div>
</div>
<?php endif;
require 'includes/footer.php';
