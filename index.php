<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 LogsReader - Monitor em Tempo Real</title>
    <?php include 'includes/header.php'; ?>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 LogsReader - Monitor em Tempo Real</h1>
            <p>Monitoramento de logs ACT com atualizações em tempo real</p>
            
            <div class="status-bar">
                <div class="connection-status disconnected" id="connection-status">
                    🔴 Desconectado
                </div>
            </div>
        </div>

        <div class="controls">
            <div class="control-group">
                <input type="text" id="highlight-input" placeholder="Destacar (separadas por vírgula)...">
                <button onclick="clearLogs()">🗑️ Limpar</button>
                <button onclick="exportLogs()">💾 Exportar</button>
            </div>
        </div>

        <div class="main-content">
            <div class="logs-panel">
                <div class="logs-header">
                    <h3>📜 Logs em Tempo Real</h3>
                    <div class="auto-scroll">
                        <span>Auto-scroll:</span>
                        <label class="switch">
                            <input type="checkbox" id="auto-scroll" checked>
                            <span class="slider"></span>
                        </label>
                    </div>
                </div>
                <div class="logs-container" id="logs-container">
                    <div class="loading">
                        <div class="spinner"></div>
                        <p>Conectando ao servidor...</p>
                    </div>
                </div>
            </div>

            <div class="sidebar">
                <div class="widget">
                    <h3>📁 Arquivos Monitorados</h3>
                    <ul class="file-list" id="file-list">
                        <li>Carregando...</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>
