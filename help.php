<?php
/**
 * Help & User Manual. Each role sees only its own manual.
 *   help.php               all topics and common questions
 *   help.php?topic=slug    one guide, step by step
 *   help.php?q=words       search
 */
require 'includes/init.php';
require 'includes/help/components.php';
$user   = require_role('admin', 'caretaker', 'tenant');
$manual = help_manual($user['role']);
$topics = $manual['topics'];

$search = is_string($_GET['q'] ?? null) ? trim(mb_substr($_GET['q'], 0, 60)) : '';
$slug   = is_string($_GET['topic'] ?? null) ? $_GET['topic'] : '';
if ($slug !== '' && !isset($topics[$slug])) {
    flash('warning', 'That topic is not part of your manual.');
    redirect('help.php');
}
$topic = $topics[$slug] ?? null;

// Group the topics: $categories[category name][slug] = topic
$categories = [];
foreach ($topics as $key => $item) {
    $categories[$item['category']][$key] = $item;
}
$slugs    = array_keys($topics);
$position = array_search($slug, $slugs, true);

$pageTitle   = 'Help & User Manual';
$activePage  = 'help.php';
$pageScripts = ['assets/js/help.js'];
require 'includes/header.php';
?>
<div class="help-bar">
    <form method="get" class="help-search" role="search">
        <input class="form-control" type="search" name="q" value="<?= e($search) ?>" maxlength="60"
               placeholder="Search the manual, such as: password" aria-label="Search the manual">
        <button class="btn btn-primary"><i data-lucide="search"></i>Search</button>
    </form>
    <div class="dropdown">
        <button class="btn btn-outline-primary" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <i data-lucide="list"></i>All topics</button>
        <div class="dropdown-menu dropdown-menu-end help-topics-menu">
            <?php foreach ($categories as $category => $items): ?>
                <h3 class="dropdown-header"><?= e($category) ?></h3>
                <?php foreach ($items as $key => $item): ?>
                    <a class="dropdown-item <?= $key === $slug ? 'active' : '' ?>" href="help.php?topic=<?= $key ?>"><?= e($item['title']) ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
    </div>
    <a class="btn btn-outline-primary help-pdf" href="help_pdf.php"><i data-lucide="download"></i>Download PDF</a>
</div>

<?php if ($search !== ''): $results = help_search($manual, $search); ?>
    <section class="panel">
        <h2 class="mb-1">Search results</h2>
        <p class="muted"><?= count($results) ?> result(s) for “<?= e($search) ?>”. <a href="help.php">Back to all topics</a></p>
        <?php foreach ($results as [$title, $where, $link]): ?>
            <a class="help-result-link" href="<?= e($link) ?>"><strong><?= e($title) ?></strong><span class="muted"><?= e($where) ?></span></a>
        <?php endforeach; ?>
        <?php if (!$results): ?><p class="mb-0">Try a shorter word, or choose a topic from <strong>All topics</strong>.</p><?php endif; ?>
    </section>

<?php elseif ($topic): ?>
    <p class="mb-2"><a href="help.php">Help &amp; User Manual</a> <span class="muted">/ <?= e($topic['category']) ?></span></p>
    <section class="panel help-intro">
        <h2><?= e($topic['title']) ?></h2>
        <p><?= help_text($topic['summary']) ?></p>
        <?php if (count($topic['steps']) > 1): ?>
            <nav aria-label="Steps in this topic">
                <?php foreach ($topic['steps'] as $i => $step): ?>
                    <a href="#step-<?= $i + 1 ?>"><b><?= $i + 1 ?></b><?= e($step['title']) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </section>

    <?php foreach ($topic['steps'] as $i => $step) {
        help_show_step($i + 1, $step, $user['role']);
    } ?>

    <nav class="help-pager" aria-label="Previous and next topic">
        <?php if ($position > 0): $previous = $slugs[$position - 1]; ?>
            <a href="help.php?topic=<?= $previous ?>"><small class="muted">Previous</small><span><i data-lucide="arrow-left"></i><?= e($topics[$previous]['title']) ?></span></a>
        <?php endif; ?>
        <?php if ($position < count($slugs) - 1): $next = $slugs[$position + 1]; ?>
            <a class="next" href="help.php?topic=<?= $next ?>"><small class="muted">Next</small><span><?= e($topics[$next]['title']) ?><i data-lucide="arrow-right"></i></span></a>
        <?php endif; ?>
    </nav>

    <!-- Image viewer -->
    <div class="modal fade" id="imageViewer" tabindex="-1" aria-labelledby="viewerTitle" aria-hidden="true">
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="viewerTitle"></h2>
                    <div class="actions ms-auto flex-nowrap">
                        <button type="button" class="btn btn-light" data-zoom="out" aria-label="Zoom out"><i data-lucide="zoom-out"></i></button>
                        <button type="button" class="btn btn-light" data-zoom="in" aria-label="Zoom in"><i data-lucide="zoom-in"></i></button>
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
                    </div>
                </div>
                <div class="modal-body help-viewer"><img alt=""></div>
            </div>
        </div>
    </div>

<?php else: ?>
    <p class="muted"><?= ROLE_NAMES[$user['role']] ?> manual. Choose a topic to see each step with pictures.</p>
    <div class="help-categories">
        <?php foreach ($categories as $category => $items): ?>
            <section class="panel mb-0">
                <h2><?= e($category) ?></h2>
                <?php foreach ($items as $key => $item): ?>
                    <a href="help.php?topic=<?= $key ?>"><i data-lucide="<?= $item['icon'] ?>"></i><?= e($item['title']) ?></a>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
    <h2 class="mt-4 mb-3">Frequently asked questions</h2>
    <?php help_faqs($manual['faqs'], $topics); ?>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
