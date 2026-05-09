<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: http://localhost");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data) {
        // Fallback to $_POST if not JSON
        $data = $_POST;
    }

    if (empty($data['ticket_id']) || empty($data['seat_num']) || empty($data['trip_id']) || empty($data['passenger_id']) || empty($data['amount']) || empty($data['method'])) {
        echo json_encode(["status" => "error", "message" => "All fields are required."]);
        exit;
    }

    $conn = getConnection();

    $tid  = (int)$data['ticket_id'];
    $seat = (int)$data['seat_num'];
    $trip = (int)$data['trip_id'];
    $pid  = (int)$data['passenger_id'];
    $amt  = (float)$data['amount'];
    $meth = sanitize($conn, $data['method']);

    // Check if ticket ID already exists
    $chkStmt = $conn->prepare("SELECT Ticket_ID FROM Ticket WHERE Ticket_ID = ?");
    $chkStmt->bind_param("i", $tid);
    $chkStmt->execute();
    $check = $chkStmt->get_result();
    if ($check->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Ticket ID already exists. Please use a different ID."]);
        $chkStmt->close();
        closeConnection($conn);
        exit;
    }
    $chkStmt->close();

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("INSERT INTO Ticket (Ticket_ID, Seat_Num, Trip_ID) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $tid, $seat, $trip);
        $stmt->execute();
        $stmt->close();

        $puStmt = $conn->prepare("INSERT INTO Purchases (Passenger_ID, Ticket_ID) VALUES (?, ?)");
        $puStmt->bind_param("ii", $pid, $tid);
        $puStmt->execute();
        $puStmt->close();

        $payIdRes = $conn->query("SELECT COALESCE(MAX(Payment_ID),0)+1 as nid FROM Payment");
        $payId = $payIdRes->fetch_assoc()['nid'];
        $now = date('Y-m-d H:i:s');
        
        $pstmt = $conn->prepare("INSERT INTO Payment (Payment_ID, Amount, Method, Timestamp, Ticket_ID) VALUES (?, ?, ?, ?, ?)");
        $pstmt->bind_param("idssi", $payId, $amt, $meth, $now, $tid);
        $pstmt->execute();
        $pstmt->close();

        $conn->commit();
        echo json_encode(["status" => "success", "message" => "Ticket booked successfully!"]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["status" => "error", "message" => "Booking failed: " . $e->getMessage()]);
    }
    
    closeConnection($conn);
} else {
    echo json_encode(["status" => "error", "message" => "Invalid request method."]);
}
?>
