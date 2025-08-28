<?php
require 'vendor/autoload.php';

use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use React\EventLoop\Factory;
use React\Socket\Server as Reactor;

class LogWebSocket implements \Ratchet\WebSocket\MessageComponentInterface {
    protected $clients;
    protected $loop;
    protected $logFile;
    protected $position;

    public function __construct($loop) {
        $this->clients = new \SplObjectStorage;
        $this->loop = $loop;
        $this->setupLogWatcher();
    }

    protected function setupLogWatcher() {
        // Get the current log file path
        $logDir = '/run/user/1000/gvfs/smb-share:server=10.12.100.19,share=t$/ACT/Logs/ACTSentinel/';
        $this->logFile = rtrim($logDir, '/') . '/ACTSentinel' . date('Ymd') . '.log';
        $this->position = file_exists($this->logFile) ? filesize($this->logFile) : 0;
        echo "Monitoring log file: " . $this->logFile . "\n";

        // Set up periodic file check
        $this->loop->addPeriodicTimer(0.1, function() {
            $this->checkLogFile();
        });

        // Check for new day to update log file path
        $this->loop->addPeriodicTimer(60, function() {
            $newLogFile = $logDir . 'ACTSentinel' . date('Ymd') . '.log';
            if ($newLogFile !== $this->logFile) {
                $this->logFile = $newLogFile;
                $this->position = 0;
            }
        });
    }

    protected function checkLogFile() {
        if (!file_exists($this->logFile)) {
            return;
        }

        $size = filesize($this->logFile);
        if ($size > $this->position) {
            $handle = fopen($this->logFile, 'r');
            if ($handle) {
                fseek($handle, $this->position);
                while (($line = fgets($handle)) !== false) {
                    $entry = [
                        'id' => microtime(true),
                        'timestamp' => date('Y-m-d H:i:s'),
                        'filename' => basename($this->logFile),
                        'content' => trim($line),
                        'size' => strlen($line)
                    ];
                    
                    $this->broadcast(json_encode(['type' => 'newLogEntry', 'data' => $entry]));
                }
                $this->position = ftell($handle);
                fclose($handle);
            }
        }
    }

    public function onOpen(\Ratchet\ConnectionInterface $conn) {
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }

    public function onMessage(\Ratchet\ConnectionInterface $from, $msg) {
        // Handle incoming messages if needed
    }

    public function onClose(\Ratchet\ConnectionInterface $conn) {
        $this->clients->detach($conn);
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    public function onError(\Ratchet\ConnectionInterface $conn, \Exception $e) {
        echo "An error has occurred: {$e->getMessage()}\n";
        $conn->close();
    }

    protected function broadcast($message) {
        foreach ($this->clients as $client) {
            $client->send($message);
        }
    }
}

// Create event loop and WebSocket server
$loop = Factory::create();
$webSocket = new LogWebSocket($loop);
$wsServer = new WsServer($webSocket);
$server = IoServer::factory(
    new HttpServer($wsServer),
    8081,
    '0.0.0.0'
);

echo "WebSocket server started on port 8081\n";
$server->run();
