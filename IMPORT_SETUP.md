# CSV User Import Feature - Setup & Usage Guide

## Overview

This application implements a robust CSV import system with the following features:
- Asynchronous queue-based processing
- Real-time progress tracking
- Batch processing (500 rows per batch)
- Success/failure counting
- Both Web UI and API endpoints
- Error handling and validation

## Requirements Implemented

✅ Upload CSV file with user data (name, email)
✅ Store files in `storage/app/uploads`
✅ Queued job for asynchronous processing
✅ Progress tracking via database and API endpoint
✅ Import summary logging (success/fail counts)
✅ Batch processing for large files
✅ Both Web and API interfaces

---

## Setup Instructions

### 1. Database Configuration

Configure your database in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

### 2. Run Migrations

```bash
php artisan migrate
```

This will create the `imports` table with the following schema:
- `id` - Primary key
- `file_path` - Path to uploaded CSV
- `status` - Import status (pending, processing, completed, failed)
- `total_rows` - Total number of rows in CSV
- `processed_rows` - Number of rows processed
- `success_count` - Number of successful imports
- `failed_count` - Number of failed imports
- `timestamps` - Created and updated timestamps

### 3. Configure Queue

For production, configure a proper queue driver in `.env`:

```env
QUEUE_CONNECTION=database
# or
QUEUE_CONNECTION=redis
```

If using database queue:
```bash
php artisan queue:table
php artisan migrate
```

### 4. Start Queue Worker

```bash
php artisan queue:work
```

For development with auto-reload:
```bash
php artisan queue:listen
```

Or use the included dev script:
```bash
composer dev
```

### 5. Create Storage Directory

Ensure the uploads directory exists:
```bash
mkdir -p storage/app/uploads
```

---

## Usage

### Web Interface

1. **Access the upload page:**
   ```
   http://localhost:8000/import
   ```

2. **Upload a CSV file:**
   - Drag and drop a CSV file, or click "Choose File"
   - CSV must have headers: `name,email`
   - Maximum file size: 10MB

3. **Monitor progress:**
   - Progress bar shows real-time import status
   - View total rows, processed count, success/failure counts
   - Auto-refreshes every second

### API Endpoints

#### 1. Upload CSV (POST)

**Endpoint:** `/api/import`

**Headers:**
```
Content-Type: multipart/form-data
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/import \
  -F "file=@sample_users.csv"
```

**Response:**
```json
{
  "message": "Import started successfully",
  "import_id": 1,
  "status_url": "http://localhost:8000/api/import/status/1"
}
```

**Validation Errors:**
```json
{
  "message": "Invalid CSV format. Expected headers: name, email",
  "error": "Invalid CSV structure"
}
```

#### 2. Check Import Status (GET)

**Endpoint:** `/api/import/status/{id}`

**Request:**
```bash
curl http://localhost:8000/api/import/status/1
```

**Response:**
```json
{
  "id": 1,
  "status": "processing",
  "total_rows": 1000,
  "processed_rows": 500,
  "success_count": 495,
  "failed_count": 5,
  "progress_percentage": 50.00,
  "created_at": "2025-12-23T15:11:20.000000Z",
  "updated_at": "2025-12-23T15:11:25.000000Z"
}
```

**Status Values:**
- `pending` - Waiting in queue
- `processing` - Currently importing
- `completed` - Import finished successfully
- `failed` - Import failed with errors

---

## CSV File Format

### Required Format

```csv
name,email
John Doe,john.doe@example.com
Jane Smith,jane.smith@example.com
```

### Requirements:
- First row must be headers: `name,email`
- Minimum 2 columns (name and email)
- Valid CSV format
- File extension: `.csv` or `.txt`
- Maximum file size: 10MB

### Sample File

A sample CSV file is included: `sample_users.csv`

---

## Architecture

### Components

1. **ImportController** (`app/Http/Controllers/ImportController.php`)
   - Handles file upload and validation
   - Creates import record
   - Dispatches queue job
   - Provides status endpoint
   - Serves upload form

2. **ProcessUserImportJob** (`app/Jobs/ProcessUserImportJob.php`)
   - Processes CSV file asynchronously
   - Implements batch processing (500 rows/batch)
   - Tracks progress in real-time
   - Handles errors gracefully
   - Logs import summary

3. **Import Model** (`app/Models/Import.php`)
   - Tracks import metadata
   - Stores progress information

4. **Repositories**
   - `ImportRepository` - Import data access
   - `UserRepository` - User creation

5. **View** (`resources/views/import/upload.blade.php`)
   - Modern upload interface
   - Drag-and-drop support
   - Real-time progress tracking
   - Status visualization

### Queue Processing Flow

```
User uploads CSV
    ↓
File stored in storage/app/uploads
    ↓
Import record created (status: pending)
    ↓
Job dispatched to queue
    ↓
Queue worker picks up job (status: processing)
    ↓
Count total rows
    ↓
Process in batches of 500
    ↓
For each row:
  - Create user
  - Increment success/failed count
  - Update processed count
    ↓
Mark as completed
    ↓
Log summary
```

### Batch Processing

- **Batch Size:** 500 rows per batch
- **Benefits:**
  - Memory efficient for large files
  - Better error isolation
  - Progress tracking granularity
  - Database transaction optimization

---

## Error Handling

### File Validation
- File type validation (CSV/TXT only)
- File size limit (10MB max)
- CSV structure validation
- Header validation

### Import Processing
- Try-catch around entire import process
- Individual row error handling
- Failed rows tracked but don't stop import
- Detailed error logging

### Status Tracking
- Import marked as 'failed' on critical errors
- Error details logged to Laravel logs
- Stack trace captured for debugging

---

## Logging

Import activities are logged in `storage/logs/laravel.log`:

**Success:**
```
CSV Import Completed {
  import_id: 1,
  total_rows: 1000,
  processed: 1000,
  success: 995,
  failed: 5
}
```

**Failure:**
```
CSV Import Failed {
  import_id: 1,
  error: "File not found",
  trace: "..."
}
```

---

## Testing

### Manual Testing

1. Start the application:
   ```bash
   php artisan serve
   ```

2. Start queue worker:
   ```bash
   php artisan queue:work
   ```

3. Upload sample CSV via web:
   - Visit: `http://localhost:8000/import`
   - Upload `sample_users.csv`
   - Watch progress in real-time

4. Or test via API:
   ```bash
   curl -X POST http://localhost:8000/api/import \
     -F "file=@sample_users.csv"
   ```

### Testing with Large Files

Generate a large CSV for testing:

```php
// create_large_csv.php
$file = fopen('large_users.csv', 'w');
fputcsv($file, ['name', 'email']);

for ($i = 1; $i <= 10000; $i++) {
    fputcsv($file, [
        "User $i",
        "user$i@example.com"
    ]);
}

fclose($file);
```

---

## Production Considerations

### 1. Queue Configuration
- Use Redis or database queue for reliability
- Configure multiple queue workers
- Set up supervisor for queue workers

### 2. Storage
- Implement file cleanup for old imports
- Consider cloud storage (S3) for uploads
- Set up proper file permissions

### 3. Monitoring
- Monitor queue length
- Track failed jobs
- Set up alerts for import failures

### 4. Performance
- Adjust batch size based on server capacity
- Consider database indexing
- Implement rate limiting on upload endpoint

### 5. Security
- Validate email format
- Implement user authentication
- Add CSRF protection (already included)
- Scan uploaded files for malware

---

## API Integration Example

### JavaScript/Frontend

```javascript
async function uploadCSV(file) {
  const formData = new FormData();
  formData.append('file', file);

  const response = await fetch('/api/import', {
    method: 'POST',
    body: formData
  });

  const data = await response.json();
  const importId = data.import_id;

  // Poll for status
  const interval = setInterval(async () => {
    const status = await fetch(`/api/import/status/${importId}`)
      .then(r => r.json());

    console.log(`Progress: ${status.progress_percentage}%`);

    if (status.status === 'completed' || status.status === 'failed') {
      clearInterval(interval);
      console.log('Import finished:', status);
    }
  }, 1000);
}
```

### Python

```python
import requests
import time

# Upload file
with open('users.csv', 'rb') as f:
    response = requests.post(
        'http://localhost:8000/api/import',
        files={'file': f}
    )

import_id = response.json()['import_id']

# Check status
while True:
    status_response = requests.get(
        f'http://localhost:8000/api/import/status/{import_id}'
    )
    status = status_response.json()

    print(f"Progress: {status['progress_percentage']}%")

    if status['status'] in ['completed', 'failed']:
        print('Final status:', status)
        break

    time.sleep(1)
```

---

## Troubleshooting

### Queue Not Processing
```bash
# Check if queue worker is running
php artisan queue:work --verbose

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

### File Upload Fails
- Check `storage/app/uploads` directory exists
- Verify directory permissions
- Check `post_max_size` and `upload_max_filesize` in php.ini

### Database Connection Issues
- Verify database credentials in `.env`
- Ensure database server is running
- Check database user permissions

---

## File Structure

```
app/
├── Http/
│   └── Controllers/
│       └── ImportController.php      # Handles uploads and status
├── Jobs/
│   └── ProcessUserImportJob.php      # Queue job for processing
├── Models/
│   ├── Import.php                    # Import tracking model
│   └── User.php                      # User model
└── Repositories/
    ├── ImportRepository.php          # Import data access
    └── UserRepository.php            # User data access

database/
└── migrations/
    └── 2025_12_23_151120_create_imports_table.php

resources/
└── views/
    └── import/
        └── upload.blade.php          # Upload interface

routes/
├── api.php                           # API routes
└── web.php                           # Web routes

storage/
└── app/
    └── uploads/                      # CSV files storage
```

---

## Support

For issues or questions:
1. Check logs in `storage/logs/laravel.log`
2. Review queue failed jobs: `php artisan queue:failed`
3. Enable debug mode: `APP_DEBUG=true` in `.env`

---

## License

This implementation follows the Laravel framework license (MIT).
