<?php
ini_set('display_errors',1);
error_reporting(E_ALL);

header('Content-Type: application/json');

include('../inc/lib.php');
$ttl = new TTL_Library();
if ($ttl->check_user() == false) {
    echo json_encode(['success' => false, 'message' => 'Not authorized']);
    exit;
}

if (!isset($_SESSION)) session_start();
if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$conn   = $ttl->conn();
$action = $_POST['action'] ?? '';
$source = $_POST['source'] ?? '';
$id     = $_POST['id'] ?? '';

if (!$source || !$id) {
    echo json_encode(['success' => false, 'message' => 'Missing source or id']);
    exit;
}

try {

    /* ============ Travel Type (manual only) ============ */
    if ($action === 'update_travel_type') {
        $travel_type = $_POST['travel_type'] ?? '';

        if ($source === 'manual') {
            // manual_leads.travel_type
            $stmt = $conn->prepare("UPDATE lead_manual SET travel_type=? WHERE id=?");
            $stmt->bind_param('si', $travel_type, $id);
            $stmt->execute();
            $stmt->close();
        } elseif ($source === 'whatsapp') {
        // crm_queries.travel_type
        $stmt = $conn->prepare("UPDATE crm_queries SET travel_type=? WHERE id=?");
        $stmt->bind_param('si', $travel_type, $id);
        $stmt->execute();
        $stmt->close();

		} elseif ($source === 'website') {
			// tbl_formlead.travel_type
			$stmt = $conn->prepare("UPDATE tbl_formlead SET travel_type=? WHERE id=?");
			$stmt->bind_param('si', $travel_type, $id);
			$stmt->execute();
			$stmt->close();
		}

        echo json_encode(['success' => true]);
        exit;
    }

    /* ============ Owner / Agent ============ */
    if ($action === 'update_owner') {
        $owner = $_POST['owner'] ?? '';

        if ($source === 'manual') {
            // manual_leads.assigned_agent
            $stmt = $conn->prepare("UPDATE lead_manual SET assigned_agent=? WHERE id=?");
            $stmt->bind_param('si', $owner, $id);
            $stmt->execute();
            $stmt->close();

        } elseif ($source === 'whatsapp') {
            // crm_queries.assigned_agent
            $stmt = $conn->prepare("UPDATE crm_queries SET assigned_agent=? WHERE id=?");
            $stmt->bind_param('si', $owner, $id);
            $stmt->execute();
            $stmt->close();

        } elseif ($source === 'website') {
            // tbl_formlead.assigned_agent
            $stmt = $conn->prepare("UPDATE tbl_formlead SET assigned_agent=? WHERE id=?");
            $stmt->bind_param('si', $owner, $id);
            $stmt->execute();
            $stmt->close();
        }

        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);

} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
