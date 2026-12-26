<?php

declare(strict_types=1);

$dbHost = getenv('DB_HOST') ?: 'db';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: '';
$dbUser = getenv('DB_USER') ?: '';
$dbPass = getenv('DB_PASSWORD') ?: '';

$serverSoft   = $_SERVER['SERVER_SOFTWARE'] ?? 'Tidak diketahui';
$arch         = php_uname('m');
$timezone     = date_default_timezone_get();
$currentTime  = date('d M Y, H:i:s');
$memoryLimit  = ini_get('memory_limit') ?: '-';
$uploadMax    = ini_get('upload_max_filesize') ?: '-';
$postMax      = ini_get('post_max_size') ?: '-';
$opcacheOn    = function_exists('opcache_get_status')
    && (bool) ini_get('opcache.enable')
    && (is_array(@opcache_get_status(false)) ? (bool) (@opcache_get_status(false)['opcache_enabled'] ?? false) : false);

$requiredExtensions = [
    'pdo_mysql' => 'Koneksi DB (PDO)',
    'mysqli'    => 'Koneksi DB (MySQLi)',
    'gd'        => 'Olah Gambar',
    'zip'       => 'Ekstrak / Kompres ZIP',
    'mbstring'  => 'Teks Unicode / UTF-8',
    'curl'      => 'Permintaan HTTP/API',
    'intl'      => 'Format Bahasa & Tanggal',
    'opcache'   => 'Akselerasi Cache PHP',
];

$extensionStatus = [];
$extensionsOk    = 0;
foreach ($requiredExtensions as $ext => $desc) {
    $loaded = extension_loaded($ext);
    if ($loaded) {
        $extensionsOk++;
    }
    $extensionStatus[$ext] = [
        'loaded' => $loaded,
        'desc'   => $desc,
    ];
}

// Bangun URL phpMyAdmin secara aman dari Host saat ini (tanpa port lama)
$rawHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (str_starts_with($rawHost, '[')) {
    $endBracket = strpos($rawHost, ']');
    $hostOnly   = $endBracket !== false ? substr($rawHost, 0, $endBracket + 1) : 'localhost';
} else {
    $hostOnly = explode(':', $rawHost)[0];
}
if ($hostOnly === '' || !preg_match('/^[a-zA-Z0-9.\-:\[\]]+$/', $hostOnly)) {
    $hostOnly = 'localhost';
}
$pmaUrl = 'http://' . $hostOnly . ':8081';

$dbConnected = false;
$dbVersion   = null;
$activeDb    = null;
$tableCount  = null;
$latencyMs   = null;
$dbError     = null;

if (!$extensionStatus['pdo_mysql']['loaded']) {
    $dbError = 'Ekstensi PHP pdo_mysql belum aktif.';
} elseif ($dbName === '' || $dbUser === '') {
    $dbError = 'Variabel DB_NAME atau DB_USER belum diatur pada container php.';
} else {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
    $start = microtime(true);
    try {
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5,
        ]);

        $latencyMs   = round((microtime(true) - $start) * 1000, 2);
        $dbVersion   = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $activeDb    = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $tablesStmt  = $pdo->query('SHOW TABLES');
        $tableCount  = $tablesStmt !== false ? count($tablesStmt->fetchAll()) : 0;
        $dbConnected = true;
    } catch (PDOException $e) {
        $latencyMs = round((microtime(true) - $start) * 1000, 2);
        $dbError   = $e->getMessage();
    }
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Web Hosting - CasaOS Docker</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f1f5f9;
            --card: #ffffff;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --accent: #2563eb;
            --accent-hover: #1d4ed8;
            --ok-bg: #dcfce7;
            --ok-text: #166534;
            --warn-bg: #fef3c7;
            --warn-text: #92400e;
            --err-bg: #fee2e2;
            --err-text: #991b1b;
            --code-bg: #f1f5f9;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0f172a;
                --card: #1e293b;
                --text: #f1f5f9;
                --muted: #94a3b8;
                --border: #334155;
                --accent: #3b82f6;
                --accent-hover: #60a5fa;
                --ok-bg: #064e3b;
                --ok-text: #6ee7b7;
                --warn-bg: #78350f;
                --warn-text: #fcd34d;
                --err-bg: #7f1d1d;
                --err-text: #fca5a5;
                --code-bg: #0f172a;
            }
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 24px 16px;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.55;
        }
        .container {
            max-width: 820px;
            margin: 0 auto;
        }
        header {
            margin-bottom: 24px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        h1 {
            margin: 0 0 4px;
            font-size: 1.6rem;
        }
        .subtitle {
            margin: 0;
            color: var(--muted);
            font-size: 0.95rem;
        }
        .btn {
            display: inline-block;
            padding: 9px 16px;
            border-radius: 8px;
            background: var(--accent);
            color: #ffffff;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .btn:hover {
            background: var(--accent-hover);
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
        }
        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }
        .card-header h2 {
            margin: 0;
            font-size: 1.08rem;
        }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-ok {
            background: var(--ok-bg);
            color: var(--ok-text);
        }
        .badge-warn {
            background: var(--warn-bg);
            color: var(--warn-text);
        }
        .badge-err {
            background: var(--err-bg);
            color: var(--err-text);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
        }
        th, td {
            padding: 9px 0;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
        }
        tr:last-child th,
        tr:last-child td {
            border-bottom: none;
        }
        th {
            width: 42%;
            color: var(--muted);
            font-weight: 500;
        }
        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 0.87em;
            background: var(--code-bg);
            padding: 2px 6px;
            border-radius: 5px;
        }
        .ext-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(175px, 1fr));
            gap: 10px;
        }
        .ext-item {
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 12px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .ext-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .ext-desc {
            font-size: 0.78rem;
            color: var(--muted);
        }
        .error-box {
            margin-top: 12px;
            padding: 12px;
            border-radius: 8px;
            background: var(--err-bg);
            color: var(--err-text);
            font-size: 0.88rem;
            word-break: break-word;
        }
        .tip {
            margin: 10px 0 0;
            font-size: 0.88rem;
            color: var(--muted);
        }
        footer {
            text-align: center;
            color: var(--muted);
            font-size: 0.82rem;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <main class="container">
        <header>
            <div>
                <h1>Web Hosting Pribadi Anda Aktif!</h1>
                <p class="subtitle">Stack Docker ARM64/AMD64 — Nginx, PHP 8.3, MariaDB &amp; phpMyAdmin di CasaOS.</p>
            </div>
            <a class="btn" href="<?= h($pmaUrl) ?>" target="_blank" rel="noopener noreferrer">Buka phpMyAdmin</a>
        </header>

        <section class="card">
            <div class="card-header">
                <h2>Status Server &amp; PHP</h2>
                <span class="badge badge-ok">Online</span>
            </div>
            <table>
                <tr>
                    <th>Versi PHP</th>
                    <td><code><?= h(PHP_VERSION) ?></code></td>
                </tr>
                <tr>
                    <th>Web Server</th>
                    <td><code><?= h($serverSoft) ?></code></td>
                </tr>
                <tr>
                    <th>Arsitektur CPU</th>
                    <td><code><?= h($arch) ?></code></td>
                </tr>
                <tr>
                    <th>Zona Waktu &amp; Jam Server</th>
                    <td><code><?= h($timezone) ?></code> — <?= h($currentTime) ?></td>
                </tr>
                <tr>
                    <th>Batas Memori PHP</th>
                    <td><code><?= h($memoryLimit) ?></code></td>
                </tr>
                <tr>
                    <th>Batas Upload / Post</th>
                    <td><code><?= h($uploadMax) ?></code> / <code><?= h($postMax) ?></code></td>
                </tr>
                <tr>
                    <th>Status OPcache</th>
                    <td>
                        <span class="badge <?= $opcacheOn ? 'badge-ok' : 'badge-warn' ?>">
                            <?= $opcacheOn ? 'Aktif (Cepat)' : 'Nonaktif / Standar' ?>
                        </span>
                    </td>
                </tr>
            </table>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Kelengkapan Ekstensi PHP</h2>
                <span class="badge <?= $extensionsOk === count($requiredExtensions) ? 'badge-ok' : 'badge-warn' ?>">
                    <?= h((string) $extensionsOk) ?> / <?= h((string) count($requiredExtensions)) ?> Aktif
                </span>
            </div>
            <div class="ext-grid">
                <?php foreach ($extensionStatus as $extName => $info): ?>
                    <div class="ext-item">
                        <div class="ext-top">
                            <span><?= h($extName) ?></span>
                            <span class="badge <?= $info['loaded'] ? 'badge-ok' : 'badge-err' ?>">
                                <?= $info['loaded'] ? 'OK' : 'Tidak Ada' ?>
                            </span>
                        </div>
                        <span class="ext-desc"><?= h($info['desc']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="tip">Jika semua berstatus <strong>OK</strong>, server ini siap menjalankan PHP native, WordPress, Laravel, maupun CodeIgniter.</p>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Tes Koneksi Database MariaDB (PDO)</h2>
                <span class="badge <?= $dbConnected ? 'badge-ok' : 'badge-err' ?>">
                    <?= $dbConnected ? 'Terhubung' : 'Gagal Terhubung' ?>
                </span>
            </div>
            <table>
                <tr>
                    <th>Host / Port Internal</th>
                    <td><code><?= h($dbHost . ':' . $dbPort) ?></code></td>
                </tr>
                <tr>
                    <th>Username Database</th>
                    <td><code><?= h($dbUser !== '' ? $dbUser : '-') ?></code></td>
                </tr>
                <tr>
                    <th>Database Target</th>
                    <td><code><?= h($dbName !== '' ? $dbName : '-') ?></code></td>
                </tr>
                <?php if ($dbConnected): ?>
                <tr>
                    <th>Database Aktif</th>
                    <td><code><?= h($activeDb) ?></code></td>
                </tr>
                <tr>
                    <th>Versi MariaDB</th>
                    <td><code><?= h($dbVersion) ?></code></td>
                </tr>
                <tr>
                    <th>Jumlah Tabel Saat Ini</th>
                    <td><code><?= h((string) $tableCount) ?></code> tabel</td>
                </tr>
                <tr>
                    <th>Waktu Respons Koneksi</th>
                    <td><code><?= h((string) $latencyMs) ?> ms</code></td>
                </tr>
                <?php endif; ?>
            </table>
            <?php if (!$dbConnected && $dbError !== null): ?>
                <div class="error-box">
                    <strong>Detail Error:</strong> <?= h($dbError) ?><br>
                    <small>Pastikan <code>DB_PASSWORD</code> di container <code>php</code> sama persis dengan <code>MARIADB_PASSWORD</code> di container <code>db</code>, dan tunggu beberapa detik jika database baru pertama kali dijalankan.</small>
                </div>
            <?php endif; ?>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Pintasan &amp; Panduan Cepat</h2>
            </div>
            <table>
                <tr>
                    <th>Folder Upload Website</th>
                    <td><code>/DATA/AppData/hosting-dockerbase/web</code></td>
                </tr>
                <tr>
                    <th>Folder Pengaturan Nginx</th>
                    <td><code>/DATA/AppData/hosting-dockerbase/nginx</code></td>
                </tr>
                <tr>
                    <th>Manajemen Database</th>
                    <td><a href="<?= h($pmaUrl) ?>" target="_blank" rel="noopener noreferrer"><?= h($pmaUrl) ?></a> (Server: <code>db</code>)</td>
                </tr>
            </table>
            <p class="tip">Untuk memasang website Anda sendiri, cukup ganti isi folder <code>web/</code> melalui menu <strong>Files</strong> di CasaOS.</p>
        </section>

        <footer>
            Hosting Dockerbase &bull; Raspberry Pi / CasaOS Ready
        </footer>
    </main>
</body>
</html>
