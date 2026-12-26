<?php

declare(strict_types=1);

$dbHost = getenv('DB_HOST') ?: 'db';
$dbPort = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: '';
$dbUser = getenv('DB_USER') ?: '';
$dbPass = getenv('DB_PASSWORD') ?: '';

$hasPdoMysql = extension_loaded('pdo_mysql');
$hasMysqli   = extension_loaded('mysqli');
$serverSoft  = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';
$arch        = php_uname('m');

$dbConnected = false;
$dbVersion   = null;
$activeDb    = null;
$dbError     = null;

if (!$hasPdoMysql) {
    $dbError = 'Ekstensi PHP pdo_mysql belum aktif.';
} elseif ($dbName === '' || $dbUser === '') {
    $dbError = 'Variabel environment DB_NAME atau DB_USER belum dikonfigurasi.';
} else {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
    try {
        $pdo = new PDO($dsn, $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT            => 5,
        ]);

        $dbVersion   = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $activeDb    = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $dbConnected = true;
    } catch (PDOException $e) {
        $dbError = $e->getMessage();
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
    <title>Status Web Hosting - Docker ARM64</title>
    <style>
        :root {
            color-scheme: light dark;
            --bg: #f4f6f9;
            --card: #ffffff;
            --text: #1e293b;
            --muted: #64748b;
            --border: #e2e8f0;
            --ok-bg: #dcfce7;
            --ok-text: #166534;
            --err-bg: #fee2e2;
            --err-text: #991b1b;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0f172a;
                --card: #1e293b;
                --text: #f1f5f9;
                --muted: #94a3b8;
                --border: #334155;
                --ok-bg: #064e3b;
                --ok-text: #6ee7b7;
                --err-bg: #7f1d1d;
                --err-text: #fca5a5;
            }
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 24px;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
        }
        .container {
            max-width: 720px;
            margin: 0 auto;
        }
        header {
            margin-bottom: 24px;
        }
        h1 {
            margin: 0 0 6px;
            font-size: 1.6rem;
        }
        .subtitle {
            margin: 0;
            color: var(--muted);
            font-size: 0.95rem;
        }
        .card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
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
            font-size: 1.1rem;
        }
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .badge-ok {
            background: var(--ok-bg);
            color: var(--ok-text);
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
            padding: 8px 0;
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
            font-size: 0.88em;
        }
        .error-box {
            margin-top: 12px;
            padding: 10px 12px;
            border-radius: 6px;
            background: var(--err-bg);
            color: var(--err-text);
            font-size: 0.88rem;
            word-break: break-word;
        }
    </style>
</head>
<body>
    <main class="container">
        <header>
            <h1>Web Hosting Docker ARM64</h1>
            <p class="subtitle">Pengujian Nginx, PHP-FPM, dan koneksi PDO ke MariaDB.</p>
        </header>

        <section class="card">
            <div class="card-header">
                <h2>Status PHP Runtime</h2>
                <span class="badge badge-ok">Aktif</span>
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
                    <th>Arsitektur</th>
                    <td><code><?= h($arch) ?></code></td>
                </tr>
                <tr>
                    <th>Ekstensi pdo_mysql</th>
                    <td>
                        <span class="badge <?= $hasPdoMysql ? 'badge-ok' : 'badge-err' ?>">
                            <?= $hasPdoMysql ? 'Terpasang' : 'Tidak tersedia' ?>
                        </span>
                    </td>
                </tr>
                <tr>
                    <th>Ekstensi mysqli</th>
                    <td>
                        <span class="badge <?= $hasMysqli ? 'badge-ok' : 'badge-err' ?>">
                            <?= $hasMysqli ? 'Terpasang' : 'Tidak tersedia' ?>
                        </span>
                    </td>
                </tr>
            </table>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Koneksi Database MariaDB (PDO)</h2>
                <span class="badge <?= $dbConnected ? 'badge-ok' : 'badge-err' ?>">
                    <?= $dbConnected ? 'Terhubung' : 'Gagal' ?>
                </span>
            </div>
            <table>
                <tr>
                    <th>Host / Port</th>
                    <td><code><?= h($dbHost . ':' . $dbPort) ?></code></td>
                </tr>
                <tr>
                    <th>User</th>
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
                <?php endif; ?>
            </table>
            <?php if (!$dbConnected && $dbError !== null): ?>
                <div class="error-box">
                    <strong>Detail Error:</strong> <?= h($dbError) ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
