<?php
/**
 * Building blocks of the Help & User Manual. The topics are written in
 * staff_topics.php and tenant_topics.php, and help.php shows them.
 *
 * One topic:  slug => [title, category, icon, summary, steps]
 * One step:   [title, text, image, notes (one for each number in the image), result, tip]
 */

const HELP_FOLDERS = ['admin' => 'administrator', 'caretaker' => 'caretaker', 'tenant' => 'tenant'];

/** The manual of one role. Other roles' topics are never loaded. */
function help_manual(string $role): array
{
    if ($role === 'tenant') {
        require_once __DIR__ . '/tenant_topics.php';
        return ['topics' => tenant_topics(), 'faqs' => tenant_faqs()];
    }
    require_once __DIR__ . '/staff_topics.php';
    return ['topics' => staff_topics($role === 'admin'), 'faqs' => staff_faqs($role === 'admin')];
}

/** Makes one step. */
function help_step(string $title, string $text, ?string $image = null, array $notes = [], string $result = '', string $tip = ''): array
{
    return ['title' => $title, 'text' => $text, 'image' => $image, 'notes' => $notes, 'result' => $result, 'tip' => $tip];
}

/** Safe HTML, where **words** become bold. Used for the button names. */
function help_text(string $text): string
{
    return preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($text));
}

/** "tenants/add-form" -> "tenants/admin-add-form-annotated.png" */
function help_image_file(string $image, string $role): string
{
    [$folder, $name] = explode('/', $image);
    return $folder . '/' . $role . '-' . $name . '-annotated.png';
}

/** A screenshot that opens in the image viewer. */
function help_screenshot(string $image, string $role, string $alt): void
{
    $file = help_image_file($image, $role);
    $path = __DIR__ . '/../../assets/help/' . HELP_FOLDERS[$role] . '/' . $file;
    if (!is_file($path)) {
        return;
    }
    [$width, $height] = getimagesize($path); // saved at twice the normal size, so it stays sharp
    $url = 'help_image.php?file=' . $file . '&v=' . filemtime($path); ?>
    <figure class="help-figure">
        <button type="button" class="help-shot" data-help-image="<?= e($url) ?>" data-caption="<?= e($alt) ?>"
                style="max-width: <?= round($width / 2 * 1.25) ?>px">
            <img src="<?= e($url) ?>" width="<?= $width ?>" height="<?= $height ?>" alt="Screenshot: <?= e($alt) ?>" loading="lazy">
            <span class="help-zoom"><i data-lucide="zoom-in"></i>Click to enlarge</span>
        </button>
    </figure>
<?php }

/** The numbered explanations. Their numbers match the circles in the screenshot. */
function help_notes(array $notes): void
{
    if ($notes) {
        echo '<ol class="help-notes">';
        foreach ($notes as $note) {
            echo '<li><span>' . help_text($note) . '</span></li>';
        }
        echo '</ol>';
    }
}

/** One complete step: title, description, screenshot, explanations, and result. */
function help_show_step(int $number, array $step, string $role): void
{ ?>
    <section class="panel help-step" id="step-<?= $number ?>">
        <h2>Step <?= $number ?>: <?= e($step['title']) ?></h2>
        <p><?= help_text($step['text']) ?></p>
        <?php if ($step['image']) help_screenshot($step['image'], $role, $step['title']); ?>
        <?php help_notes($step['notes']); ?>
        <?php if ($step['result']): ?>
            <p class="help-box help-result"><i data-lucide="circle-check"></i><span><strong>What happens next:</strong> <?= help_text($step['result']) ?></span></p>
        <?php endif; ?>
        <?php if ($step['tip']): ?>
            <p class="help-box"><i data-lucide="lightbulb"></i><span><strong>Good to know:</strong> <?= help_text($step['tip']) ?></span></p>
        <?php endif; ?>
    </section>
<?php }

/** Questions that open when clicked. One question: [question, answer, topic slug] */
function help_faqs(array $faqs, array $topics): void
{ ?>
    <div class="accordion help-faq" id="faqs">
        <?php foreach ($faqs as $i => [$question, $answer, $slug]): ?>
            <div class="accordion-item">
                <h3 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq-<?= $i ?>"
                            aria-expanded="false" aria-controls="faq-<?= $i ?>"><?= e($question) ?></button></h3>
                <div class="accordion-collapse collapse" id="faq-<?= $i ?>"><div class="accordion-body">
                    <?= help_text($answer) ?>
                    <a class="d-block mt-2" href="help.php?topic=<?= $slug ?>">Read the guide: <?= e($topics[$slug]['title']) ?></a>
                </div></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php }

/**
 * Looks for every typed word in the topics, steps, and questions.
 * Returns a list of [title, where it was found, link].
 */
function help_search(array $manual, string $search): array
{
    $words   = preg_split('/\s+/', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY);
    $matches = function (string ...$texts) use ($words): bool {
        $text = mb_strtolower(str_replace('**', '', implode(' ', $texts)));
        foreach ($words as $word) {
            if (!str_contains($text, $word)) {
                return false;
            }
        }
        return true;
    };

    $first = $results = [];
    foreach ($manual['topics'] as $slug => $topic) {
        if ($matches($topic['title'], $topic['summary'])) {
            $first[] = [$topic['title'], $topic['summary'], "help.php?topic=$slug"];
        }
        foreach ($topic['steps'] as $i => $step) {
            if ($matches($step['title'], $step['text'], $step['result'], $step['tip'], ...$step['notes'])) {
                $results[] = [$step['title'], $topic['title'] . ', step ' . ($i + 1), "help.php?topic=$slug#step-" . ($i + 1)];
            }
        }
    }
    foreach ($manual['faqs'] as [$question, $answer, $slug]) {
        if ($matches($question, $answer)) {
            $results[] = [$question, 'Question and answer', "help.php?topic=$slug"];
        }
    }
    return array_merge($first, $results);
}
