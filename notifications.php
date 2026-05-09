<?php
/**
 * Notification Service for sending WhatsApp messages via Twilio
 */
require_once __DIR__ . '/../config/twilio.php';

/**
 * Sends a WhatsApp notification to a customer with their ticket details.
 * 
 * @param int $ticketId The ID of the booked ticket
 * @param mysqli $conn The database connection
 * @return array ['success' => bool, 'message' => string]
 */
function sendTicketWhatsApp($ticketId, $conn) {
    try {
        // 1. Fetch full ticket and trip details directly from the database
        $sql = "
            SELECT 
                p.First_Name, p.Last_Name, p.Username, p.Phone,
                tk.Ticket_ID, tk.Seat_Num,
                t.Trip_ID, t.Date as Trip_Date, t.Dep_Time, t.Arrival_Time,
                pay.Amount, pay.Timestamp as Booking_Timestamp,
                d.Name as Driver_Name,
                (SELECT Plate_Num FROM Drives d2 WHERE d2.Emp_ID = t.Emp_ID LIMIT 1) as Bus_Plate,
                s_start.Name as Start_Station,
                (SELECT s.Name 
                 FROM Follows f 
                 JOIN Station s ON f.Station_ID = s.Station_ID 
                 WHERE f.Route_ID = r.Route_ID AND f.Station_ID != r.Start_Station_ID 
                 LIMIT 1) as End_Station,
                -- Dynamic available seats calculation
                ((SELECT COALESCE(MAX(b.Capacity), 50) FROM Bus b JOIN Works_At wa ON b.Plate_Num = wa.Plate_Num WHERE wa.Station_ID = r.Start_Station_ID) - 
                 (SELECT COUNT(*) FROM Ticket tk2 WHERE tk2.Trip_ID = t.Trip_ID)) as Available_Seats
            FROM Ticket tk
            JOIN Purchases pu ON tk.Ticket_ID = pu.Ticket_ID
            JOIN Passenger p ON pu.Passenger_ID = p.Passenger_ID
            JOIN Trip t ON tk.Trip_ID = t.Trip_ID
            JOIN Route r ON t.Route_ID = r.Route_ID
            JOIN Station s_start ON r.Start_Station_ID = s_start.Station_ID
            JOIN Payment pay ON tk.Ticket_ID = pay.Ticket_ID
            LEFT JOIN Employee d ON t.Emp_ID = d.Emp_ID
            WHERE tk.Ticket_ID = ?
            LIMIT 1
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $ticketId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Database retrieval failed for Ticket #$ticketId. Record not found.");
        }
        
        $data = $result->fetch_assoc();
        $stmt->close();

        // 2. Map database fields to clean variables
        $name = $data['First_Name'] . ' ' . $data['Last_Name'];
        $username = $data['Username'] ?? 'N/A';
        $ticket_id = $data['Ticket_ID'];
        $booking_date = date('M d, Y @ h:i A', strtotime($data['Booking_Timestamp']));
        $start_station = $data['Start_Station'] ?? 'Departure Point';
        $destination = $data['End_Station'] ?? 'Destination';
        $departure_time = date('M d, Y - h:i A', strtotime($data['Trip_Date'] . ' ' . $data['Dep_Time']));
        $arrival_time = ($data['Arrival_Time'] && $data['Arrival_Time'] != '00:00:00') ? date('h:i A', strtotime($data['Arrival_Time'])) : 'Scheduled';
        $seat_number = $data['Seat_Num'];
        $available_seats = max(0, $data['Available_Seats']);
        $amount = number_format($data['Amount'], 2);
        $bus_number = $data['Bus_Plate'] ?? 'Assigned Vehicle';
        $driver_name = $data['Driver_Name'] ?? 'Assigned Professional';
        $toPhone = formatWhatsAppNumber($data['Phone']);

        // 3. Construct the message using the exact format requested
        $message = "🎫 *Ticket Confirmation* \n\n".
            "👤 Name: $name\n".
            "🆔 Ticket ID: $ticket_id\n".
            "🚌 From: $start_station → $destination\n".
            "🕒 Departure: $departure_time\n".
            "💺 Seat: $seat_number\n".
            "💰 Amount: $amount EGP\n";

        // 4. Send via Twilio REST API
        $sid = TWILIO_ACCOUNT_SID;
        $token = TWILIO_AUTH_TOKEN;
        $from = TWILIO_WHATSAPP_FROM;
        $url = "https://api.twilio.com/2010-04-01/Accounts/$sid/Messages.json";
        
        $payload = [
            'To' => $toPhone,
            'From' => $from,
            'Body' => $message
        ];

        // We are NOT using ContentSid anymore to avoid the default "appointment" template message
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_USERPWD, "$sid:$token");
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($payload));
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // Debug logging
        $log = "[" . date('Y-m-d H:i:s') . "] Ticket #$ticketId\n";
        if ($error) {
            $log .= "CURL Error: $error\n";
        } else {
            $log .= "HTTP $httpCode Response: $response\n";
        }
        $log .= "----------------------------------------\n";
        file_put_contents(__DIR__ . '/../twilio_log.txt', $log, FILE_APPEND);

        if ($error || $httpCode >= 400) {
            return ['success' => false, 'message' => 'Twilio error: ' . ($error ?: $response)];
        }

        return ['success' => true, 'message' => 'WhatsApp sent successfully.'];

    } catch (Exception $e) {
        $log = "[" . date('Y-m-d H:i:s') . "] EXCEPTION for Ticket #$ticketId: " . $e->getMessage() . "\n";
        file_put_contents(__DIR__ . '/../twilio_log.txt', $log, FILE_APPEND);
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

