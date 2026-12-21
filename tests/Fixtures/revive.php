<?php

// Run by ServerTest under tenma: starts the server with its data in $argv[1], kills its postmaster as a
// crash would, and asks again until the plugin has started it once more (at most 30 seconds).

require __DIR__ . '/../../vendor/autoload.php';

use Tenma\Postgres\Server;

$data = $argv[1] ?? '';
$server = Server::start($data);
$postmaster = (int) strtok((string) file_get_contents("$data/postmaster.pid"), "\n");
exec("kill -9 $postmaster", result_code: $status);
if ($status !== 0) {
    exit(1);
}

$deadline = microtime(true) + 30;
while (microtime(true) < $deadline) {
    try {
        $pdo = new PDO($server->dsn());
        $statement = $pdo->query('SELECT 1 + 1');
        if ($statement !== false) {
            echo $server->port, ' ', json_encode($statement->fetchColumn()), "\n";
            exit(0);
        }
    } catch (PDOException) {
        // Not there again yet
    }
    usleep(200_000);
}
exit(1);
