<script>
// Global variables
let socket;
let logs = [];
let filteredLogs = [];
let files = new Map();
let stats = { error: 0, warning: 0, info: 0, debug: 0 };
let autoScroll = true;
let isConnected = false;

// DOM elements
const logsContainer = document.getElementById('logs-container');
const connectionStatus = document.getElementById('connection-status');
const fileList = document.getElementById('file-list');
const autoScrollToggle = document.getElementById('auto-scroll');
const highlightInput = document.getElementById('highlight-input');

// WebSocket connection
function initSocket() {
    socket = io('<?php echo "ws://" . WEBSOCKET_HOST . ":" . WEBSOCKET_PORT; ?>', {
        transports: ['websocket'],
        upgrade: false
    });

    socket.on('connect', () => {
        isConnected = true;
        updateConnectionStatus();
        refreshFilesFromAPI();
    });

    socket.on('disconnect', () => {
        isConnected = false;
        updateConnectionStatus();
    });

    socket.on('newLogEntry', (entry) => {
        logs.unshift(entry);
        if (logs.length > 1000) {
            logs = logs.slice(0, 1000);
        }
        applyFilters();
    });

    // Other socket event handlers...
}

// API Functions
function refreshFilesFromAPI() {
    fetch('includes/api.php?action=files')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                files.clear();
                data.files.forEach(file => {
                    files.set(file.name, file);
                });
                updateFilesDisplay();
            }
        })
        .catch(error => console.error('Error loading files:', error));
}

function getLogs(params = {}) {
    const queryString = new URLSearchParams(params).toString();
    fetch(`includes/api.php?action=logs&${queryString}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                logs = data.data;
                applyFilters();
            }
        })
        .catch(error => console.error('Error loading logs:', error));
}

// UI Functions
function updateConnectionStatus() {
    if (isConnected) {
        connectionStatus.className = 'connection-status connected';
        connectionStatus.innerHTML = '🟢 Conectado';
    } else {
        connectionStatus.className = 'connection-status disconnected pulse';
        connectionStatus.innerHTML = '🔴 Desconectado';
    }
}

function updateFilesDisplay() {
    fileList.innerHTML = '';
    
    if (files.size === 0) {
        fileList.innerHTML = '<li style="text-align: center; color: #666; padding: 20px;">Nenhum arquivo .log encontrado</li>';
        return;
    }
    
    files.forEach((file, filename) => {
        const li = document.createElement('li');
        li.className = 'file-item active';
        li.innerHTML = `
            <div>
                <strong>${filename}</strong>
                <br><small>${formatFileSize(file.size)}</small>
            </div>
            <div>📁</div>
        `;
        fileList.appendChild(li);
    });
}

function applyFilters() {
    const highlightTerms = getHighlightTerms();
    displayLogs(highlightTerms);
}

function displayLogs(highlightTerms = []) {
    if (logs.length === 0) {
        logsContainer.innerHTML = '<div style="text-align: center; color: #666; padding: 40px;">Nenhum log encontrado</div>';
        return;
    }
    
    const html = logs.slice(0, 200).map(log => {
        let content = escapeHtml(log.content);
        
        if (highlightTerms.length > 0) {
            content = applyHighlight(content, highlightTerms);
        }
        
        return `<div class="log-entry">${content}</div>`;
    }).join('');
    
    logsContainer.innerHTML = html;
    
    if (autoScroll) {
        logsContainer.scrollTop = 0;
    }
}

// Utility Functions
function getHighlightTerms() {
    if (!highlightInput || !highlightInput.value.trim()) {
        return [];
    }
    
    return highlightInput.value
        .split(',')
        .map(term => term.trim())
        .filter(term => term.length > 0);
}

function applyHighlight(text, terms) {
    let highlightedText = text;
    
    terms.forEach(term => {
        if (term.length > 0) {
            const regex = new RegExp(`(${escapeRegExp(term)})`, 'gi');
            highlightedText = highlightedText.replace(regex, '<span class="highlight">$1</span>');
        }
    });
    
    return highlightedText;
}

function escapeRegExp(string) {
    return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
}

function clearLogs() {
    if (confirm('Tem certeza que deseja limpar todos os logs da interface?')) {
        logs = [];
        displayLogs();
        showToast('✅ Logs limpos da interface');
    }
}

function exportLogs() {
    const dataStr = JSON.stringify(logs, null, 2);
    const dataBlob = new Blob([dataStr], {type: 'application/json'});
    const url = URL.createObjectURL(dataBlob);
    
    const link = document.createElement('a');
    link.href = url;
    link.download = `logs_export_${new Date().toISOString().slice(0,10)}.json`;
    link.click();
    
    URL.revokeObjectURL(url);
    showToast('✅ Logs exportados com sucesso');
}

function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${type === 'error' ? '#f56565' : type === 'warning' ? '#ed8936' : '#4299e1'};
        color: white;
        padding: 15px 20px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        z-index: 10000;
        animation: slideInRight 0.3s ease-out;
        max-width: 400px;
    `;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease-in';
        setTimeout(() => {
            document.body.removeChild(toast);
        }, 300);
    }, 3000);
}

// Event listeners
if (highlightInput) {
    highlightInput.addEventListener('input', applyFilters);
}

if (autoScrollToggle) {
    autoScrollToggle.addEventListener('change', (e) => {
        autoScroll = e.target.checked;
    });
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    console.log('🚀 Inicializando LogsReader...');
    initSocket();
    
    // Refresh data every 30 seconds
    setInterval(() => {
        if (isConnected) {
            fetch('includes/api.php?action=stats')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update stats if needed
                    }
                })
                .catch(error => console.error('Error updating stats:', error));
        }
    }, 30000);
});
