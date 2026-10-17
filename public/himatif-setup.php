<?php
/**
 * HIMATIF One-Time Setup Script
 * -------------------------------------------------------
 * Akses sekali via browser setelah upload ke hosting.
 * HAPUS file ini segera setelah setup selesai!
 * -------------------------------------------------------
 */

// Kunci pengaman — ganti sebelum upload jika perlu
define('SETUP_KEY', 'himatif2026');

$key = $_GET['key'] ?? '';
if ($key !== SETUP_KEY) {
    http_response_code(403);
    die('<h2>403 Forbidden</h2><p>Akses ditolak. Tambahkan <code>?key=himatif2026</code> di URL.</p>');
}

// Arahkan ke root Laravel (satu level di atas public/)
$basePath = dirname(__DIR__);
define('LARAVEL_START', microtime(true));

require $basePath . '/vendor/autoload.php';

$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

$results = [];

function runArtisan($kernel, $command, $args = [])
{
    ob_start();
    $code = $kernel->call($command, $args);
    $output = ob_get_clean();
    return ['command' => $command, 'exit' => $code, 'output' => trim($output)];
}

$action = $_GET['action'] ?? 'status';

if ($action === 'migrate') {
    $results[] = runArtisan($kernel, 'migrate', ['--force' => true]);
}

if ($action === 'storage') {
    // Buat symlink storage secara manual jika artisan tidak bisa
    $link = $basePath . '/public/storage';
    $target = $basePath . '/storage/app/public';

    if (!file_exists($link)) {
        if (symlink($target, $link)) {
            $results[] = ['command' => 'storage:link', 'exit' => 0, 'output' => 'Symlink berhasil dibuat: public/storage → storage/app/public'];
        } else {
            // Fallback: copy manual
            $results[] = ['command' => 'storage:link', 'exit' => 1, 'output' => 'Symlink gagal (hosting mungkin tidak izinkan). Coba buat folder public/storage manual di File Manager dan arahkan ke storage/app/public.'];
        }
    } else {
        $results[] = ['command' => 'storage:link', 'exit' => 0, 'output' => 'Symlink sudah ada.'];
    }
}

if ($action === 'optimize') {
    $results[] = runArtisan($kernel, 'optimize');
}

if ($action === 'all') {
    $results[] = runArtisan($kernel, 'migrate', ['--force' => true]);
    $results[] = runArtisan($kernel, 'optimize');

    $link = $basePath . '/public/storage';
    $target = $basePath . '/storage/app/public';
    if (!file_exists($link)) {
        symlink($target, $link);
        $results[] = ['command' => 'storage:link', 'exit' => 0, 'output' => 'Symlink dibuat.'];
    } else {
        $results[] = ['command' => 'storage:link', 'exit' => 0, 'output' => 'Symlink sudah ada.'];
    }
}

if ($action === 'status') {
    // Cek status
    try {
        $pdo = new PDO(
            'mysql:host=' . env('DB_HOST') . ';dbname=' . env('DB_DATABASE'),
            env('DB_USERNAME'),
            env('DB_PASSWORD')
        );
        $db = '✅ Koneksi database OK — ' . env('DB_DATABASE') . '@' . env('DB_HOST');
    } catch (\Exception $e) {
        $db = '❌ Koneksi database GAGAL: ' . $e->getMessage();
    }

    $storage = file_exists($basePath . '/public/storage') ? '✅ Ada' : '❌ Belum dibuat';
    $build   = file_exists($basePath . '/public/build/manifest.json') ? '✅ Ada' : '❌ Tidak ada';
    $env     = file_exists($basePath . '/.env') ? '✅ Ada' : '❌ Tidak ada';

    $results[] = ['command' => 'Cek .env', 'exit' => 0, 'output' => $env];
    $results[] = ['command' => 'Koneksi DB', 'exit' => 0, 'output' => $db];
    $results[] = ['command' => 'public/storage symlink', 'exit' => 0, 'output' => $storage];
    $results[] = ['command' => 'public/build (Vite)', 'exit' => 0, 'output' => $build];
    $results[] = ['command' => 'PHP Version', 'exit' => 0, 'output' => '✅ ' . PHP_VERSION];
    $results[] = ['command' => 'APP_ENV', 'exit' => 0, 'output' => env('APP_ENV')];
    $results[] = ['command' => 'APP_DEBUG', 'exit' => 0, 'output' => env('APP_DEBUG') ? '⚠️ true (ubah ke false!)' : '✅ false'];
}

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>HIMATIF Setup</title>
    <style>
        body { font-family: monospace; background: #111; color: #eee; padding: 2rem; max-width: 800px; margin: 0 auto; }
        h1 { color: #f87171; }
        .btn { display: inline-block; padding: .5rem 1.2rem; margin: .3rem; background: #70111a; color: #fff; text-decoration: none; border-radius: 6px; font-size: .9rem; }
        .btn:hover { background: #9b1a26; }
        .btn-green { background: #166534; }
        .btn-green:hover { background: #15803d; }
        .result { background: #1e1e1e; border-left: 3px solid #70111a; padding: 1rem; margin: .8rem 0; border-radius: 4px; }
        .result.ok { border-color: #22c55e; }
        .result.fail { border-color: #ef4444; }
        .cmd { font-size: .8rem; color: #999; margin-bottom: .3rem; }
        .warn { background: #78350f; padding: 1rem; border-radius: 6px; margin-top: 1.5rem; }
    </style>
</head>
<body>
<h1>🛠️ HIMATIF Setup</h1>
<p>Jalankan tiap langkah sekali, berurutan. <strong>Hapus file ini setelah selesai!</strong></p>

<div>
    <a class="btn" href="?key=<?= SETUP_KEY ?>&action=status">🔍 Cek Status</a>
    <a class="btn" href="?key=<?= SETUP_KEY ?>&action=migrate">🗄️ Jalankan Migrasi DB</a>
    <a class="btn" href="?key=<?= SETUP_KEY ?>&action=storage">🔗 Buat Storage Link</a>
    <a class="btn" href="?key=<?= SETUP_KEY ?>&action=optimize">⚡ Optimize</a>
    <a class="btn btn-green" href="?key=<?= SETUP_KEY ?>&action=all">🚀 Jalankan Semua</a>
</div>

<hr style="border-color:#333; margin:1.5rem 0">

<?php foreach ($results as $r): ?>
<div class="result <?= $r['exit'] === 0 ? 'ok' : 'fail' ?>">
    <div class="cmd">» <?= htmlspecialchars($r['command']) ?></div>
    <pre><?= htmlspecialchars($r['output'] ?: '(tidak ada output)') ?></pre>
</div>
<?php endforeach; ?>

<div class="warn">
    ⚠️ <strong>PENTING:</strong> Setelah setup selesai, hapus file <code>public/himatif-setup.php</code> via File Manager!
</div>
</body>
</html>
