<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CSV Import - User Data</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 600px;
            width: 100%;
            padding: 40px;
        }

        h1 {
            color: #333;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 30px;
            font-size: 14px;
        }

        .upload-area {
            border: 2px dashed #667eea;
            border-radius: 8px;
            padding: 40px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            background: #f8f9ff;
        }

        .upload-area:hover {
            border-color: #764ba2;
            background: #f0f2ff;
        }

        .upload-area.dragover {
            border-color: #764ba2;
            background: #e8ebff;
        }

        .upload-icon {
            font-size: 48px;
            color: #667eea;
            margin-bottom: 15px;
        }

        .file-input {
            display: none;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s;
            margin-top: 15px;
            display: inline-block;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .file-info {
            margin-top: 20px;
            padding: 15px;
            background: #f0f2ff;
            border-radius: 6px;
            display: none;
        }

        .file-info.show {
            display: block;
        }

        .progress-container {
            margin-top: 30px;
            display: none;
        }

        .progress-container.show {
            display: block;
        }

        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            height: 24px;
            overflow: hidden;
            margin-bottom: 15px;
        }

        .progress-fill {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            height: 100%;
            width: 0%;
            transition: width 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }

        .status-info {
            background: #f8f9ff;
            padding: 15px;
            border-radius: 6px;
            margin-top: 10px;
        }

        .status-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }

        .status-row:last-child {
            border-bottom: none;
        }

        .status-label {
            color: #666;
            font-weight: 500;
        }

        .status-value {
            color: #333;
            font-weight: 600;
        }

        .success {
            color: #10b981;
        }

        .error {
            color: #ef4444;
        }

        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: none;
        }

        .alert.show {
            display: block;
        }

        .alert-error {
            background: #fee;
            color: #c00;
            border: 1px solid #fcc;
        }

        .alert-success {
            background: #efe;
            color: #0a0;
            border: 1px solid #cfc;
        }

        .csv-instructions {
            background: #fff8e1;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .csv-instructions h3 {
            color: #f57c00;
            font-size: 16px;
            margin-bottom: 10px;
        }

        .csv-instructions code {
            background: #fff;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
            color: #d84315;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>CSV User Import</h1>
        <p class="subtitle">Upload a CSV file with user data (name, email)</p>

        <div class="csv-instructions">
            <h3>CSV Format Requirements:</h3>
            <p>Your CSV file should have the following format:</p>
            <pre style="margin-top: 10px; padding: 10px; background: white; border-radius: 4px;">
<code>name,email
John Doe,john@example.com
Jane Smith,jane@example.com</code></pre>
            <p style="margin-top: 10px; font-size: 13px;">Maximum file size: 10MB</p>
        </div>

        <div id="alert" class="alert"></div>

        <div class="upload-area" id="uploadArea">
            <div class="upload-icon">📁</div>
            <p style="color: #666; margin-bottom: 10px;">Drag and drop your CSV file here</p>
            <p style="color: #999; font-size: 14px;">or</p>
            <button type="button" class="btn" onclick="document.getElementById('fileInput').click()">
                Choose File
            </button>
            <input type="file" id="fileInput" class="file-input" accept=".csv,.txt">
        </div>

        <div class="file-info" id="fileInfo">
            <strong>Selected file:</strong> <span id="fileName"></span>
            <br>
            <button type="button" class="btn" id="uploadBtn" onclick="uploadFile()">
                Start Import
            </button>
        </div>

        <div class="progress-container" id="progressContainer">
            <h3 style="color: #333; margin-bottom: 15px;">Import Progress</h3>
            <div class="progress-bar">
                <div class="progress-fill" id="progressFill">0%</div>
            </div>
            <div class="status-info" id="statusInfo"></div>
        </div>
    </div>

    <script>
        let selectedFile = null;
        let importId = null;
        let statusCheckInterval = null;

        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('fileInput');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const progressContainer = document.getElementById('progressContainer');
        const progressFill = document.getElementById('progressFill');
        const statusInfo = document.getElementById('statusInfo');
        const alert = document.getElementById('alert');
        const uploadBtn = document.getElementById('uploadBtn');

        // Drag and drop handlers
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelect(files[0]);
            }
        });

        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelect(e.target.files[0]);
            }
        });

        function handleFileSelect(file) {
            if (!file.name.endsWith('.csv') && !file.name.endsWith('.txt')) {
                showAlert('Please select a CSV file', 'error');
                return;
            }

            selectedFile = file;
            fileName.textContent = file.name;
            fileInfo.classList.add('show');
            hideAlert();
        }

        async function uploadFile() {
            if (!selectedFile) {
                showAlert('Please select a file first', 'error');
                return;
            }

            uploadBtn.disabled = true;
            uploadBtn.textContent = 'Uploading...';

            const formData = new FormData();
            formData.append('file', selectedFile);

            try {
                const response = await fetch('{{ route("import.upload") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });

                const data = await response.json();

                if (response.ok) {
                    importId = data.import_id;
                    showAlert(data.message, 'success');
                    progressContainer.classList.add('show');
                    startStatusChecking();
                } else {
                    showAlert(data.message || 'Upload failed', 'error');
                    uploadBtn.disabled = false;
                    uploadBtn.textContent = 'Start Import';
                }
            } catch (error) {
                showAlert('An error occurred during upload', 'error');
                uploadBtn.disabled = false;
                uploadBtn.textContent = 'Start Import';
            }
        }

        function startStatusChecking() {
            statusCheckInterval = setInterval(checkStatus, 1000);
        }

        async function checkStatus() {
            if (!importId) return;

            try {
                const response = await fetch(`/api/import/status/${importId}`);
                const data = await response.json();

                updateProgress(data);

                if (data.status === 'completed' || data.status === 'failed') {
                    clearInterval(statusCheckInterval);
                    uploadBtn.disabled = false;
                    uploadBtn.textContent = 'Start Another Import';

                    if (data.status === 'completed') {
                        showAlert('Import completed successfully!', 'success');
                    } else {
                        showAlert('Import failed. Please check the logs.', 'error');
                    }
                }
            } catch (error) {
                console.error('Status check failed:', error);
            }
        }

        function updateProgress(data) {
            const percentage = data.progress_percentage || 0;
            progressFill.style.width = percentage + '%';
            progressFill.textContent = percentage + '%';

            const statusClass = data.status === 'completed' ? 'success' :
                               data.status === 'failed' ? 'error' : '';

            statusInfo.innerHTML = `
                <div class="status-row">
                    <span class="status-label">Status:</span>
                    <span class="status-value ${statusClass}">${data.status.toUpperCase()}</span>
                </div>
                <div class="status-row">
                    <span class="status-label">Total Rows:</span>
                    <span class="status-value">${data.total_rows.toLocaleString()}</span>
                </div>
                <div class="status-row">
                    <span class="status-label">Processed:</span>
                    <span class="status-value">${data.processed_rows.toLocaleString()}</span>
                </div>
                <div class="status-row">
                    <span class="status-label">Success:</span>
                    <span class="status-value success">${data.success_count.toLocaleString()}</span>
                </div>
                <div class="status-row">
                    <span class="status-label">Failed:</span>
                    <span class="status-value error">${data.failed_count.toLocaleString()}</span>
                </div>
            `;
        }

        function showAlert(message, type) {
            alert.textContent = message;
            alert.className = 'alert alert-' + type + ' show';
        }

        function hideAlert() {
            alert.className = 'alert';
        }
    </script>
</body>
</html>
