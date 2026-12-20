<?php
/**
 * Writes the manual as a print page (HTML), using the same topics that the
 * website shows. make-pdf.js opens the page and saves it as a PDF.
 *
 *   php manual.php admin                     one manual
 *   php manual.php admin caretaker tenant    the complete manual
 *
 * Each <section class="block"> stays on one page. layout.js puts them on A4 pages.
 */
$project = dirname(__DIR__, 2);
require "$project/includes/functions.php";
require "$project/includes/help/components.php";

const ROLE_TITLES = ['admin' => 'Administrator User Manual', 'caretaker' => 'Caretaker User Manual', 'tenant' => 'Tenant User Manual'];
const ROLE_ABOUT = [
    'admin'     => 'administrators, who manage tenants, rooms, payments, receipts, reports, and user accounts.',
    'caretaker' => 'caretakers, who assist with tenants, beds, payments, receipts, reminders, and reports.',
    'tenant'    => 'tenants, who check their own bills, payments, receipts, and Dormitory ID.',
];

$roles    = array_values(array_intersect(array_slice($argv, 1), array_keys(ROLE_TITLES)));
$complete = count($roles) > 1;
$title    = $complete ? 'Complete User Manual' : ROLE_TITLES[$roles[0]];

$fileUrl = fn(string $path): string => 'file:///' . str_replace([' ', '\\'], ['%20', '/'], $path);
$logo    = $fileUrl("$project/assets/img/logo.png");

/** The print picture if there is one, or else the picture of the website. */
function print_picture(string $image, string $role, string $alt): string
{
    global $project, $fileUrl;
    $file = HELP_FOLDERS[$role] . '/' . help_image_file($image, $role);
    foreach (["docs/manuals/images/$file", "assets/help/$file"] as $path) {
        if (is_file("$project/$path")) {
            [$width, $height] = getimagesize("$project/$path");
            return sprintf('<img src="%s" data-width="%d" data-height="%d" alt="Screenshot: %s">',
                $fileUrl("$project/$path"), $width / 2, $height / 2, e($alt));
        }
    }
    fwrite(STDERR, "Missing picture: $file\n");
    exit(1);
}

function print_step(int $number, array $step, string $role): string
{
    $picture = $step['image'] ? print_picture($step['image'], $role, $step['title']) : '';
    $html = "<h4>Step $number: " . e($step['title']) . '</h4><p>' . help_text($step['text']) . '</p>';
    // A narrow picture, such as a small window, has its explanations beside it
    $narrow = preg_match('/data-width="(\d+)"/', $picture, $match) && $match[1] < 620;
    $html  .= $narrow ? '<div class="side">' : '';
    if ($picture) {
        $html .= "<figure>$picture</figure>";
    }
    if ($step['notes']) {
        $html .= '<ol class="notes">';
        foreach ($step['notes'] as $i => $note) {
            $html .= '<li><b>' . ($i + 1) . '</b><span>' . help_text($note) . '</span></li>';
        }
        $html .= '</ol>';
    }
    $html .= $narrow ? '</div>' : '';
    if ($step['result']) {
        $html .= '<p class="box result"><strong>What happens next:</strong> ' . help_text($step['result']) . '</p>';
    }
    if ($step['tip']) {
        $html .= '<p class="box"><strong>Good to know:</strong> ' . help_text($step['tip']) . '</p>';
    }
    return $html;
}

/** A heading that also appears in the table of contents and the PDF bookmarks. */
function print_heading(int $level, string $text, string $id, string $class = ''): string
{
    return "<h$level id=\"$id\" class=\"$class\" data-toc=\"$level\">" . e($text) . "</h$level>";
}

/** All topics and questions of one role. $level is 1 alone, or 2 inside the complete manual. */
function print_manual(string $role, int $level): void
{
    $manual   = help_manual($role);
    $category = '';
    foreach ($manual['topics'] as $slug => $topic) {
        $start = '';
        if ($topic['category'] !== $category) {
            $category = $topic['category'];
            $start    = print_heading($level, $category, "$role-" . preg_replace('/\W+/', '-', strtolower($category)), 'category');
        }
        $start .= print_heading($level + 1, $topic['title'], "$role-$slug") . '<p>' . help_text($topic['summary']) . '</p>';
        foreach ($topic['steps'] as $i => $step) {
            echo '<section class="block">', $i === 0 ? $start : '', print_step($i + 1, $step, $role), "</section>\n";
        }
    }
    foreach ($manual['faqs'] as $i => [$question, $answer, $slug]) {
        echo '<section class="block">', $i === 0 ? print_heading($level, 'Frequently Asked Questions', "$role-faqs", 'category') : '',
            '<h4>', e($question), '</h4><p class="answer">', help_text($answer),
            " <a class=\"see\" href=\"#$role-$slug\">See: ", e($manual['topics'][$slug]['title']), ", page <span data-page=\"$role-$slug\">00</span></a></p></section>\n";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>DormiBase <?= e($title) ?></title>
    <link rel="stylesheet" href="<?= $fileUrl(__DIR__ . '/print.css') ?>">
</head>
<body data-logo="<?= $logo ?>" data-title="<?= e($title) ?>">

<div id="cover">
    <img src="<?= $logo ?>" alt="DormiBase logo">

    <p class="cover-about">A Web-Based Dormitory Management System</p>
    <p class="cover-place">De La Misericordia Residences</p>
    <p class="cover-title"><?= e($title) ?></p>
    <?php if ($complete): ?><p class="cover-roles">Administrator, Caretaker, and Tenant</p><?php endif; ?>

</div>

<div id="source">
<?php if ($complete): ?>
    <section class="block">
        <?= print_heading(1, 'Introduction to DormiBase', 'introduction', 'category') ?>
        <p>DormiBase is the web-based dormitory management system of De La Misericordia Residences. It keeps the records of tenants, rooms, beds, rental bills, payments, and receipts in one MySQL database, so the office no longer needs to search through separate logbooks.</p>
        <p>The dormitory started with 66 rooms on four floors. Each room has several beds, and each bed is rented to one tenant. A bed ID such as A02-B1 means Room A02, Bed 1.</p>
    </section>
    <section class="block">
        <?= print_heading(2, 'Who uses DormiBase', 'who-uses-dormibase') ?>
        <p>DormiBase has three user roles. Each role sees only the pages and records that it needs.</p>
        <table>
            <tr><th>Role</th><th>What the role can do</th></tr>
            <tr><td>Administrator</td><td>Manages tenants, rooms, beds, payments, receipts, reminders, and reports. Only administrators can correct payments and bills, add or remove rooms and beds, and manage user accounts.</td></tr>
            <tr><td>Caretaker</td><td>Registers, transfers, and moves out tenants, records payments, uploads receipts, sends reminders, and views reports.</td></tr>
            <tr><td>Tenant</td><td>Views their own bills, payments, receipts, and reminders, changes their profile picture and password, and downloads their Dormitory ID.</td></tr>
        </table>
    </section>
    <section class="block">
        <?= print_heading(2, 'What DormiBase does not do', 'limits') ?>
        <p>DormiBase records payments that the office has already received. It does not collect money online and does not issue official receipts. The paper cash invoice remains the official proof of payment.</p>
    </section>
<?php endif; ?>
    <section class="block">
        <?= print_heading($complete ? 2 : 1, 'How to Use This Manual', 'how-to-use', $complete ? '' : 'category') ?>
        <?php if ($complete): ?>
            <p>This manual has three parts, one for each role. Go to the part of your role, then choose a topic. Tenants, for example, only need Part III.</p>
        <?php else: ?>
            <p>This manual is for <?= e(ROLE_ABOUT[$roles[0]]) ?> Use the table of contents to find the task that you want to do, then follow its steps in order.</p>
        <?php endif; ?>
        <p>Each step has a screenshot of the actual DormiBase page. The green numbers in the screenshot match the numbered explanations below it. Words in <strong>bold</strong> are the names of buttons, fields, and pages, written as they appear on the screen.</p>
        <p>All names, contact details, and amounts in the screenshots are fictional samples. The same guides are in DormiBase under <strong>Help &amp; User Manual</strong>.</p>
    </section>

<?php
foreach ($roles as $i => $role) {
    if ($complete) {
        $part = 'Part ' . ['I', 'II', 'III'][$i]; ?>
    <section class="divider" data-part="<?= e("$part — " . ROLE_TITLES[$role]) ?>">
        <h1 id="part-<?= $role ?>" data-toc="1"><?= $part ?> — <?= e(ROLE_TITLES[$role]) ?></h1>
        <p>This part is for <?= e(ROLE_ABOUT[$role]) ?></p>
    </section>
<?php }
    print_manual($role, $complete ? 2 : 1);
} ?>
</div>
<script src="<?= $fileUrl(__DIR__ . '/layout.js') ?>"></script>
</body>
</html>
