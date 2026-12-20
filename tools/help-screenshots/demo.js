/**
 * Makes a temporary copy of DormiBase with fictional data only, so taking
 * screenshots never reads or changes the real database or uploaded files.
 * Each role gets its own database, because the steps record payments, move
 * tenants, and so on. Everything is deleted again at the end.
 */
const { execFileSync, spawn } = require('child_process');
const fs = require('fs'), os = require('os'), path = require('path');

const PHP = process.env.DORM_PHP || 'C:/xampp/php/php.exe';
const MYSQL = process.env.DORM_MYSQL || 'C:/xampp/mysql/bin/mysql.exe';
const PROJECT = path.resolve(__dirname, '../..');
const SITE = path.join(os.tmpdir(), 'dormibase-help-site');
const PORTS = { admin: 8094, caretaker: 8095, tenant: 8096 };
const database = role => 'dormibase_help_' + role;
const dbPort = fs.readFileSync(path.join(PROJECT, 'config/config.php'), 'utf8').match(/DB_PORT\s*=\s*(\d+)/)[1];
const LOGIN = ['-h', '127.0.0.1', '-P', dbPort, '--protocol=tcp', '-u', 'root', '--default-character-set=utf8mb4'];
const sql = (text, db) => execFileSync(MYSQL, [...LOGIN, '-N', '-B', ...(db ? [db] : [])], { input: text, maxBuffer: 1e8 }).toString().trim();
const servers = [];
// GD draws the sample pictures. Turn it on only if php.ini has not done it yet.
const GD = /^gd$/m.test(execFileSync(PHP, ['-m']).toString().replace(/\r/g, '')) ? [] : ['-d', 'extension=gd'];

function createDemo() {
    removeDemo();
    fs.cpSync(PROJECT, SITE, {
        recursive: true,
        filter: source => !/[\\/](\.git|tools|node_modules)$|[\\/]uploads[\\/](photos|receipts)[\\/].+/.test(source),
    });
    // The copied site reads the database name from the command that starts it
    const config = path.join(SITE, 'config/config.php');
    const text = fs.readFileSync(config, 'utf8');
    const changed = text.replace(/const DB_NAME\s*=.*;/, "define('DB_NAME', getenv('DORM_HELP_DB') ?: exit('No demo database'));");
    if (changed === text) throw new Error('DB_NAME was not found in config.php');
    fs.writeFileSync(config, changed);

    const files = ['01_schema', '02_initial_data', '03_demo_data'];
    for (const role of Object.keys(PORTS)) {
        const name = database(role);
        for (const file of files) {
            const script = fs.readFileSync(path.join(PROJECT, 'database', file + '.sql'), 'utf8')
                .replace(/^(DROP DATABASE IF EXISTS|CREATE DATABASE|USE) dormibase\b/gm, `$1 ${name}`)
                .replace(/ON dormibase\./g, `ON ${name}.`);
            if (/\bdormibase\.\w/.test(script.replace(/--.*/g, ''))) throw new Error(file + ' still mentions the real database');
            sql(script);
        }
    }
    // Pictures and sample invoices are made once, then copied to the other databases
    const env = role => ({ ...process.env, DORM_HELP_DB: database(role) });
    execFileSync(PHP, [...GD, 'create_sample_files.php'], { cwd: path.join(SITE, 'database'), env: env('admin') });
    for (const role of ['caretaker', 'tenant']) {
        const a = database('admin'), b = database(role);
        sql(`UPDATE ${b}.tenants t JOIN ${a}.tenants s ON s.tenant_id = t.tenant_id SET t.photo = s.photo;
             DELETE FROM ${b}.receipts;
             INSERT INTO ${b}.receipts (receipt_id, payment_id, original_name, stored_name, mime_type, file_size, uploaded_by, uploaded_at)
                SELECT receipt_id, payment_id, original_name, stored_name, mime_type, file_size, uploaded_by, uploaded_at FROM ${a}.receipts;
             ANALYZE TABLE ${b}.tenants, ${b}.receipts;`);
    }
    for (const [role, port] of Object.entries(PORTS))
        servers.push(spawn(PHP, [...GD, '-S', '127.0.0.1:' + port, '-t', SITE], { env: env(role), stdio: 'ignore' }));
}

function removeDemo() {
    servers.splice(0).forEach(server => server.kill());
    for (const role of Object.keys(PORTS)) {
        const name = database(role);
        for (const host of ['localhost', '127.0.0.1'])
            try { execFileSync(MYSQL, [...LOGIN, '-e', `REVOKE ALL PRIVILEGES ON ${name}.* FROM 'dormibase_app'@'${host}'`], { stdio: 'ignore' }); } catch { /* not there yet */ }
        sql(`DROP DATABASE IF EXISTS ${name}`);
    }
    fs.rmSync(SITE, { recursive: true, force: true, maxRetries: 5, retryDelay: 300 });
}

module.exports = {
    createDemo, removeDemo, SITE, PROJECT,
    baseUrl: role => `http://127.0.0.1:${PORTS[role]}/`,
    query: (role, text) => sql('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;' + text, database(role)),
};
