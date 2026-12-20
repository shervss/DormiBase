/**
 * Checks that the manual and its screenshots belong together:
 *   - every step with a screenshot has the file, and as many notes as markers
 *   - no picture is missing or left over, and none is too small to read
 *   - every link between topics and questions works
 */
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const project = path.resolve(__dirname, '../..');
const PHP = process.env.DORM_PHP || 'C:/xampp/php/php.exe';
const folders = { admin: 'administrator', caretaker: 'caretaker', tenant: 'tenant' };
let problems = 0;
const check = (ok, text) => { if (!ok) { problems++; console.log('PROBLEM ' + text); } };

for (const [role, folder] of Object.entries(folders)) {
    const code = `require 'includes/functions.php'; require 'includes/help/components.php'; $m = help_manual('${role}');
        foreach ($m['topics'] as &$t) foreach ($t['steps'] as &$s) $s['file'] = $s['image'] ? help_image_file($s['image'], '${role}') : null;
        echo json_encode($m);`;
    const manual = JSON.parse(execFileSync(PHP, ['-r', code], { cwd: project }));
    const markers = JSON.parse(fs.readFileSync(path.join(__dirname, `markers-${role}.json`)));
    const used = new Set();
    let steps = 0;
    for (const [slug, topic] of Object.entries(manual.topics)) {
        topic.steps.forEach((step, i) => {
            const where = `${role} ${slug} step ${i + 1}`;
            steps++;
            check(step.file, where + ': no screenshot');
            if (!step.file) return;
            check(!used.has(step.file), where + ': screenshot used twice');
            used.add(step.file);
            const file = path.join(project, 'assets/help', folder, step.file);
            check(fs.existsSync(file), where + ': missing ' + step.file);
            check(markers[step.file] === step.notes.length, `${where}: ${markers[step.file]} markers but ${step.notes.length} notes`);
            if (fs.existsSync(file)) check(fs.readFileSync(file).readUInt32BE(16) >= 600, where + ': picture is too small');
        });
    }
    for (const [question, , slug] of manual.faqs) check(manual.topics[slug], `${role}: "${question}" opens a missing topic`);
    const files = fs.readdirSync(path.join(project, 'assets/help', folder), { recursive: true }).filter(f => f.endsWith('.png')).map(f => f.replaceAll('\\', '/'));
    files.filter(f => !used.has(f)).forEach(f => check(false, `${role}: unused picture ${f}`));
    console.log(`${role}: ${Object.keys(manual.topics).length} topics, ${steps} steps, ${files.length} pictures, ${manual.faqs.length} questions`);
}
console.log(problems ? problems + ' problem(s)' : 'Everything matches.');
process.exit(problems ? 1 : 0);
