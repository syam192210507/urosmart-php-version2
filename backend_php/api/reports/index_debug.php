<?php
// api/reports/index_debug.php  
// Debug version with extensive logging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Log to a file
$logFile = __DIR__ . '/../../debug.log';
function logDebug($message)
{
    global $logFile;
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - " . $message . "\n", FILE_APPEND);
}

logDebug("=== NEW REQUEST ===");
logDebug("Method: " . $_SERVER['REQUEST_METHOD']);
logDebug("URI: " . $_SERVER['REQUEST_URI']);

require_once '../../db_connect.php';

logDebug("DB Connected");

// Authenticate user
try {
    $userId = authenticate($pdo);
    logDebug("Authenticated user ID: $userId");
} catch (Exception $e) {
    logDebug("Auth failed: " . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['error' => 'Authentication failed: ' . $e->getMessage()]);
    exit;
}

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
logDebug("Processing method: $method");

if ($method === 'POST') {
    // CREATE REPORT
    $rawInput = file_get_contents("php://input");
    logDebug("Raw input length: " . strlen($rawInput));
    logDebug("Raw input (first 500 chars): " . substr($rawInput, 0, 500));

    $data = json_decode($rawInput, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        logDebug("JSON decode error: " . json_last_error_msg());
        http_response_code(400);
        echo json_encode(['error' => 'Invalid JSON: ' . json_last_error_msg()]);
        exit;
    }

    logDebug("Decoded data: " . print_r($data, true));

    $caseNumber = isset($data['case_number']) ? $data['case_number'] : null;
    logDebug("Case number from request: " . ($caseNumber ?? 'NULL'));

    if (!$caseNumber) {
        // Auto-generate
        $stmt = $pdo->query("SELECT case_number FROM medical_reports WHERE case_number LIKE 'CASE-%' ORDER BY id DESC LIMIT 1");
        $last = $stmt->fetchColumn();

        $nextId = 1;
        if ($last) {
            $parts = explode('-', $last);
            if (count($parts) == 2 && is_numeric($parts[1])) {
                $nextId = intval($parts[1]) + 1;
            }
        }
        $caseNumber = 'CASE-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
        logDebug("Auto-generated case number: $caseNumber");
    }

    // Check for duplicates
    $stmt = $pdo->prepare("SELECT id FROM medical_reports WHERE user_id = ? AND case_number = ?");
    $stmt->execute([$userId, $caseNumber]);
    if ($stmt->fetch()) {
        logDebug("Duplicate case number found");
        http_response_code(409);
        echo json_encode(['error' => "Case number '$caseNumber' already exists"]);
        exit;
    }

    try {
        $sql = "INSERT INTO medical_reports (
            user_id, case_number, 
            yeast_present, yeast_count, yeast_confidence,
            triple_phosphate_present, triple_phosphate_count, triple_phosphate_confidence,
            calcium_oxalate_present, calcium_oxalate_count, calcium_oxalate_confidence,
            squamous_cells_present, squamous_cells_count, squamous_cells_confidence,
            uric_acid_present, uric_acid_count, uric_acid_confidence,
            image_paths, pdf_path
        ) VALUES (
            ?, ?, 
            ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            ?, ?
        )";

        logDebug("Preparing SQL insert");

        $stmt = $pdo->prepare($sql);
        $result = $stmt->execute([
            $userId,
            $caseNumber,
            $data['yeast_present'] ?? 0,
            $data['yeast_count'] ?? 0,
            $data['yeast_confidence'] ?? 0.0,
            $data['triple_phosphate_present'] ?? 0,
            $data['triple_phosphate_count'] ?? 0,
            $data['triple_phosphate_confidence'] ?? 0.0,
            $data['calcium_oxalate_present'] ?? 0,
            $data['calcium_oxalate_count'] ?? 0,
            $data['calcium_oxalate_confidence'] ?? 0.0,
            $data['squamous_cells_present'] ?? 0,
            $data['squamous_cells_count'] ?? 0,
            $data['squamous_cells_confidence'] ?? 0.0,
            $data['uric_acid_present'] ?? 0,
            $data['uric_acid_count'] ?? 0,
            $data['uric_acid_confidence'] ?? 0.0,
            $data['image_paths'] ?? '[]',
            $data['pdf_path'] ?? null
        ]);

        logDebug("Execute result: " . ($result ? 'TRUE' : 'FALSE'));

        $reportId = $pdo->lastInsertId();
        logDebug("Inserted report ID: $reportId");

        $response = [
            'message' => 'Report created successfully',
            'report' => [
                'id' => (int) $reportId,
                'case_number' => $caseNumber
            ]
        ];

        logDebug("Sending response: " . json_encode($response));

        http_response_code(201);
        echo json_encode($response);

    } catch (PDOException $e) {
        logDebug("Database error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }

} else if ($method === 'GET') {
    logDebug("GET request - fetching reports");
    try {
        $sql = "SELECT * FROM medical_reports WHERE user_id = ? ORDER BY report_date DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();

        logDebug("Found " . count($rows) . " reports");

        $reports = [];
        foreach ($rows as $row) {
            $reports[] = [
                'id' => (int) $row['id'],
                'case_number' => $row['case_number'],
                'report_date' => date('Y-m-d\TH:i:s\Z', strtotime($row['report_date'])),
                'results' => [
                    'yeast' => [
                        'present' => (bool) $row['yeast_present'],
                        'confidence' => (float) $row['yeast_confidence']
                    ],
                    'triple_phosphate' => [
                        'present' => (bool) $row['triple_phosphate_present'],
                        'confidence' => (float) $row['triple_phosphate_confidence']
                    ],
                    'calcium_oxalate' => [
                        'present' => (bool) $row['calcium_oxalate_present'],
                        'confidence' => (float) $row['calcium_oxalate_confidence']
                    ],
                    'squamous_cells' => [
                        'present' => (bool) $row['squamous_cells_present'],
                        'confidence' => (float) $row['squamous_cells_confidence']
                    ],
                    'uric_acid' => [
                        'present' => (bool) $row['uric_acid_present'],
                        'confidence' => (float) $row['uric_acid_confidence']
                    ]
                ],
                'pdf_path' => $row['pdf_path'],
                'image_paths' => $row['image_paths']
            ];
        }

        echo json_encode(['reports' => $reports, 'count' => count($reports)]);

    } catch (PDOException $e) {
        logDebug("GET error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
} else {
    logDebug("Method not allowed: $method");
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}

logDebug("=== END REQUEST ===\n");
?>