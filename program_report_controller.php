<?php
// program_report_controller.php
header('Content-Type: application/json');

// Database configuration (update with your credentials)
$host = 'localhost';
$dbname = 'school_management';
$username = 'root';
$password = '';

try {
    // Create database connection
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle GET requests for listing reports
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'list') {
        $sql = "SELECT id, program, date, location, time, 
                students_count, teachers_count, admin_count,
                hadir_name, prepared_by_name, verified_by_name, 
                created_at 
                FROM program_reports 
                ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'reports' => $reports
        ]);
        exit;
    }

    // Handle GET request to view a single report (with activity and summary items)
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'view') {
        $report_id = intval($_GET['id'] ?? 0);
        if ($report_id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid report ID.']);
            exit;
        }

        // Fetch main report
        $sql = "SELECT * FROM program_reports WHERE id = :id LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $report_id, PDO::PARAM_INT);
        $stmt->execute();
        $report = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$report) {
            echo json_encode(['success' => false, 'message' => 'Report not found.']);
            exit;
        }

        // Fetch activity items
        $stmt = $conn->prepare("SELECT item_order, activity_text FROM activity_items WHERE report_id = :id ORDER BY item_order ASC");
        $stmt->bindParam(':id', $report_id, PDO::PARAM_INT);
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch summary items
        $stmt = $conn->prepare("SELECT item_order, summary_text FROM summary_items WHERE report_id = :id ORDER BY item_order ASC");
        $stmt->bindParam(':id', $report_id, PDO::PARAM_INT);
        $stmt->execute();
        $summaries = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Return combined data
        echo json_encode([
            'success' => true,
            'report' => $report,
            'activities' => $activities,
            'summaries' => $summaries
        ]);
        exit;
    }
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Check if this is a delete request
        if (isset($_POST['action']) && $_POST['action'] === 'delete') {
            $report_id = intval($_POST['report_id'] ?? 0);
            
            if ($report_id <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid report ID.'
                ]);
                exit;
            }

            // Delete the report (CASCADE will delete related activity_items and summary_items)
            $sql = "DELETE FROM program_reports WHERE id = :report_id";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':report_id', $report_id);

            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Report deleted successfully.'
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Error deleting report.'
                ]);
            }
            exit;
        }
        
        // Check if this is a page 3 save request
        if (isset($_POST['action']) && $_POST['action'] === 'save_page3') {
            $report_id = intval($_POST['report_id'] ?? 0);
            
            if ($report_id <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid report ID.'
                ]);
                exit;
            }

            // Collect signature data
            $prepared_date = htmlspecialchars($_POST['prepared_date'] ?? '');
            $prepared_name = htmlspecialchars($_POST['prepared_name'] ?? '');
            $prepared_title = htmlspecialchars($_POST['prepared_title'] ?? '');
            $prepared_school = htmlspecialchars($_POST['prepared_school'] ?? '');
            $verified_date = htmlspecialchars($_POST['verified_date'] ?? '');
            $verified_name = htmlspecialchars($_POST['verified_name'] ?? '');
            $verified_title = htmlspecialchars($_POST['verified_title'] ?? '');
            $verified_school = htmlspecialchars($_POST['verified_school'] ?? '');

            // Server-side handling for signature images (PNG only, max 2MB) and signature text fields
            $savedFiles = [];
            $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'signatures';
            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

            // Allowed constraints
            $maxBytes = 2 * 1024 * 1024; // 2MB

            // Helper to process an uploaded file key
            $handleUpload = function($fileKey, $targetPrefix) use ($report_id, $uploadDir, $maxBytes) {
                if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) return null;
                $f = $_FILES[$fileKey];
                if ($f['size'] > $maxBytes) return ['error' => 'File size exceeds 2MB.'];

                // Validate PNG mime
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($f['tmp_name']);
                if ($mime !== 'image/png') return ['error' => 'Invalid file format. Only PNG allowed.'];

                $targetName = $targetPrefix . '_' . $report_id . '.png';
                $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $targetName;
                if (!move_uploaded_file($f['tmp_name'], $targetPath)) return ['error' => 'Failed to save file.' ];

                // return relative web path (uploads/signatures/...)
                $webPath = 'uploads/signatures/' . $targetName;
                return ['path' => $webPath];
            };

            // Process prepared signature
            $res = $handleUpload('prepared_signature', 'prepared_signature');
            if (is_array($res) && isset($res['error'])) {
                echo json_encode(['success' => false, 'message' => 'Prepared signature error: ' . $res['error']]);
                exit;
            }
            if (is_array($res) && isset($res['path'])) $savedFiles['prepared_signature'] = $res['path'];

            // Process verified signature
            $res = $handleUpload('verified_signature', 'verified_signature');
            if (is_array($res) && isset($res['error'])) {
                echo json_encode(['success' => false, 'message' => 'Verified signature error: ' . $res['error']]);
                exit;
            }
            if (is_array($res) && isset($res['path'])) $savedFiles['verified_signature'] = $res['path'];

            // Build update statement dynamically; include signature file columns only if they exist
            $updateParts = [];
            $params = [];
            $updateParts[] = 'prepared_by_name = :prepared_name'; $params[':prepared_name'] = $prepared_name;
            $updateParts[] = 'prepared_by_title = :prepared_title'; $params[':prepared_title'] = $prepared_title;
            $updateParts[] = 'prepared_by_school = :prepared_school'; $params[':prepared_school'] = $prepared_school;
            // include prepared_date if present
            if (!empty($prepared_date)) { $updateParts[] = 'prepared_date = :prepared_date'; $params[':prepared_date'] = $prepared_date; }
            $updateParts[] = 'verified_by_name = :verified_name'; $params[':verified_name'] = $verified_name;
            $updateParts[] = 'verified_by_title = :verified_title'; $params[':verified_title'] = $verified_title;
            $updateParts[] = 'verified_by_school = :verified_school'; $params[':verified_school'] = $verified_school;
            // include verified_date if present
            if (!empty($verified_date)) { $updateParts[] = 'verified_date = :verified_date'; $params[':verified_date'] = $verified_date; }

            // Check for optional columns and include file paths if columns exist
            $colStmt = $conn->prepare("SHOW COLUMNS FROM program_reports LIKE 'prepared_signature'");
            $colStmt->execute();
            if ($colStmt->fetch() && isset($savedFiles['prepared_signature'])) {
                $updateParts[] = "prepared_signature = :prepared_signature";
                $params[':prepared_signature'] = $savedFiles['prepared_signature'];
            }
            $colStmt = $conn->prepare("SHOW COLUMNS FROM program_reports LIKE 'verified_signature'");
            $colStmt->execute();
            if ($colStmt->fetch() && isset($savedFiles['verified_signature'])) {
                $updateParts[] = "verified_signature = :verified_signature";
                $params[':verified_signature'] = $savedFiles['verified_signature'];
            }

            $sql = "UPDATE program_reports SET " . implode(', ', $updateParts) . " WHERE id = :report_id";
            $stmt = $conn->prepare($sql);
            // bind params
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->bindValue(':report_id', $report_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Page 3 saved successfully.'];
                if (!empty($savedFiles)) $response['saved_files'] = $savedFiles;
                echo json_encode($response);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Error while saving.'
                ]);
            }
            exit;
        }
        
        // Check if this is a page 2 save request
        if (isset($_POST['action']) && $_POST['action'] === 'save_page2') {
            $report_id = intval($_POST['report_id'] ?? 0);
            $activity_items = json_decode($_POST['activity_items'] ?? '[]', true);
            $summary_items = json_decode($_POST['summary_items'] ?? '[]', true);

            if ($report_id <= 0) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid report ID.'
                ]);
                exit;
            }

            // Verify program_reports row exists to avoid foreign key errors
            $stmtCheck = $conn->prepare("SELECT id FROM program_reports WHERE id = :id LIMIT 1");
            $stmtCheck->bindParam(':id', $report_id, PDO::PARAM_INT);
            $stmtCheck->execute();
            $exists = $stmtCheck->fetch(PDO::FETCH_ASSOC);
            if (!$exists) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Report not found. Please save page 1 first.'
                ]);
                exit;
            }

            // Use transaction for safety and clearer error handling
            try {
                $conn->beginTransaction();

                // Delete existing items for this report
                $conn->prepare("DELETE FROM activity_items WHERE report_id = ?")->execute([$report_id]);
                $conn->prepare("DELETE FROM summary_items WHERE report_id = ?")->execute([$report_id]);

                // Insert activity items
                $stmtActivity = $conn->prepare("INSERT INTO activity_items (report_id, item_order, activity_text) VALUES (?, ?, ?)");
                foreach ($activity_items as $index => $text) {
                    if (!empty(trim($text))) {
                        $stmtActivity->execute([$report_id, $index + 1, trim($text)]);
                    }
                }

                // Insert summary items
                $stmtSummary = $conn->prepare("INSERT INTO summary_items (report_id, item_order, summary_text) VALUES (?, ?, ?)");
                foreach ($summary_items as $index => $text) {
                    if (!empty(trim($text))) {
                        $stmtSummary->execute([$report_id, $index + 1, trim($text)]);
                    }
                }

                $conn->commit();

                echo json_encode([
                    'success' => true,
                    'message' => 'Page 2 saved successfully.'
                ]);
                exit;
            } catch (PDOException $e) {
                try { $conn->rollBack(); } catch (Exception $ex) {}
                echo json_encode([
                    'success' => false,
                    'message' => 'Error saving page 2: ' . $e->getMessage()
                ]);
                exit;
            }
        }
        
        // Collect and sanitize form data for page 1
        $program = htmlspecialchars($_POST['program'] ?? '');
        $date = htmlspecialchars($_POST['date'] ?? '');
        $location = htmlspecialchars($_POST['location'] ?? '');
        $time = htmlspecialchars($_POST['time'] ?? '');
        $students = intval($_POST['students'] ?? 0);
        $teachers = intval($_POST['teachers'] ?? 0);
        $admin = intval($_POST['admin'] ?? 0);
        
        // Penglibatan data
        $hadir_name = htmlspecialchars($_POST['hadir_name'] ?? '');
        $hadir_title = htmlspecialchars($_POST['hadir_title'] ?? '');
        $guru1 = htmlspecialchars($_POST['guru1'] ?? '');
        $guru1_title = htmlspecialchars($_POST['guru1_title'] ?? '');
        $guru2 = htmlspecialchars($_POST['guru2'] ?? '');
        $guru2_title = htmlspecialchars($_POST['guru2_title'] ?? '');
        $guru3 = htmlspecialchars($_POST['guru3'] ?? '');
        $guru4 = htmlspecialchars($_POST['guru4'] ?? '');
        $guru5 = htmlspecialchars($_POST['guru5'] ?? '');
        $guru6 = htmlspecialchars($_POST['guru6'] ?? '');
        $guru_additional = htmlspecialchars($_POST['guru_additional'] ?? '');
        
        // Validate required fields
        if (empty($program) || empty($date) || empty($location) || empty($time)) {
            echo json_encode([
                'success' => false,
                'message' => 'Please fill in all required fields.'
            ]);
            exit;
        }
        
        // If report_id is provided, perform an UPDATE; otherwise INSERT a new report
        $report_id = intval($_POST['report_id'] ?? 0);
        if ($report_id > 0) {
            $sql = "UPDATE program_reports SET
                        program = :program,
                        date = :date,
                        location = :location,
                        time = :time,
                        students_count = :students,
                        teachers_count = :teachers,
                        admin_count = :admin,
                        hadir_name = :hadir_name,
                        hadir_title = :hadir_title,
                        guru1 = :guru1,
                        guru1_title = :guru1_title,
                        guru2 = :guru2,
                        guru2_title = :guru2_title,
                        guru3 = :guru3,
                        guru4 = :guru4,
                        guru5 = :guru5,
                        guru6 = :guru6,
                        guru_additional = :guru_additional,
                        updated_at = NOW()
                    WHERE id = :report_id";

            $stmt = $conn->prepare($sql);
            // Bind parameters
            $stmt->bindParam(':program', $program);
            $stmt->bindParam(':date', $date);
            $stmt->bindParam(':location', $location);
            $stmt->bindParam(':time', $time);
            $stmt->bindParam(':students', $students);
            $stmt->bindParam(':teachers', $teachers);
            $stmt->bindParam(':admin', $admin);
            $stmt->bindParam(':hadir_name', $hadir_name);
            $stmt->bindParam(':hadir_title', $hadir_title);
            $stmt->bindParam(':guru1', $guru1);
            $stmt->bindParam(':guru1_title', $guru1_title);
            $stmt->bindParam(':guru2', $guru2);
            $stmt->bindParam(':guru2_title', $guru2_title);
            $stmt->bindParam(':guru3', $guru3);
            $stmt->bindParam(':guru4', $guru4);
            $stmt->bindParam(':guru5', $guru5);
            $stmt->bindParam(':guru6', $guru6);
            $stmt->bindParam(':guru_additional', $guru_additional);
            $stmt->bindParam(':report_id', $report_id, PDO::PARAM_INT);

            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Program report updated successfully.',
                    'report_id' => $report_id
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Error updating report.'
                ]);
            }

        } else {
            // INSERT new report
            $sql = "INSERT INTO program_reports (
                program, date, location, time, 
                students_count, teachers_count, admin_count,
                hadir_name, hadir_title,
                guru1, guru1_title, guru2, guru2_title,
                guru3, guru4, guru5, guru6, guru_additional,
                created_at
            ) VALUES (
                :program, :date, :location, :time,
                :students, :teachers, :admin,
                :hadir_name, :hadir_title,
                :guru1, :guru1_title, :guru2, :guru2_title,
                :guru3, :guru4, :guru5, :guru6, :guru_additional,
                NOW()
            )";

            $stmt = $conn->prepare($sql);
            // Bind parameters
            $stmt->bindParam(':program', $program);
            $stmt->bindParam(':date', $date);
            $stmt->bindParam(':location', $location);
            $stmt->bindParam(':time', $time);
            $stmt->bindParam(':students', $students);
            $stmt->bindParam(':teachers', $teachers);
            $stmt->bindParam(':admin', $admin);
            $stmt->bindParam(':hadir_name', $hadir_name);
            $stmt->bindParam(':hadir_title', $hadir_title);
            $stmt->bindParam(':guru1', $guru1);
            $stmt->bindParam(':guru1_title', $guru1_title);
            $stmt->bindParam(':guru2', $guru2);
            $stmt->bindParam(':guru2_title', $guru2_title);
            $stmt->bindParam(':guru3', $guru3);
            $stmt->bindParam(':guru4', $guru4);
            $stmt->bindParam(':guru5', $guru5);
            $stmt->bindParam(':guru6', $guru6);
            $stmt->bindParam(':guru_additional', $guru_additional);

            // Execute query
            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Program report saved successfully.',
                    'report_id' => $conn->lastInsertId()
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Error saving report.'
                ]);
            }
        }
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid method.'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

$conn = null;
?>
