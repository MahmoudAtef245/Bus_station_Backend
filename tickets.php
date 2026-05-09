<?php
/**
 * Tickets Page — Book tickets with full validation
 * Seat capacity check, duplicate booking prevention, auto-generated ticket ID
 */
$pageTitle = 'Tickets';
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/notifications.php';

// Redirect unauthenticated users to login with a return URL
if (!isLoggedIn()) {
    setFlashMessage('error', 'Please login first to continue booking.');
    header("Location: login.php?redirect=" . urlencode('tickets.php'));
    exit;
}

$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission. Please try again.');
        header("Location: tickets.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $seat = (int)$_POST['seat_num'];
        $trip = (int)$_POST['trip_id'];
        $amt  = (float)$_POST['amount'];
        $meth = sanitize($conn, $_POST['method']);
        $errors = [];

        if (isPassenger()) {
            $pid = $_SESSION['passenger_id'];
        } else {
            $pid = (int)($_POST['passenger_id'] ?? 0);
            if ($pid <= 0) $errors[] = 'Please select a passenger.';
        }

        // ── Validate seat number > 0 ──
        if ($seat <= 0) $errors[] = 'Seat number must be a positive number.';

        // ── Validate trip exists ──
        $tripStmt = $conn->prepare("SELECT t.Trip_ID, t.Date, t.Route_ID, t.Price FROM Trip t WHERE t.Trip_ID = ?");
        $tripStmt->bind_param("i", $trip);
        $tripStmt->execute();
        $tripCheck = $tripStmt->get_result();
        if ($tripCheck->num_rows === 0) {
            $errors[] = 'Selected trip does not exist.';
        } else {
            $tripRow = $tripCheck->fetch_assoc();

            // ── Validate trip date is not in the past ──
            if (strtotime($tripRow['Date']) < strtotime(date('Y-m-d'))) {
                $errors[] = 'Cannot book a ticket for a past trip.';
            }

            // ── Validate seat number against bus capacity ──
            // Find the bus capacity for this trip's route
            $capStmt = $conn->prepare("
                SELECT MAX(b.Capacity) as max_cap,
                       (SELECT COUNT(*) FROM Ticket tk WHERE tk.Trip_ID = ?) as booked
                FROM Bus b
                JOIN Works_At wa ON b.Plate_Num = wa.Plate_Num
                JOIN Route r ON wa.Station_ID = r.Start_Station_ID
                WHERE r.Route_ID = ?
            ");
            $tripIdVal = (int)$tripRow['Trip_ID'];
            $routeIdVal = (int)$tripRow['Route_ID'];
            $capStmt->bind_param("ii", $tripIdVal, $routeIdVal);
            $capStmt->execute();
            $capQuery = $capStmt->get_result();
            $capRow = $capQuery->fetch_assoc();
            $maxCap = $capRow['max_cap'] ?? 0;
            $booked = $capRow['booked'] ?? 0;

            // Fallback: if no bus linked, use a general capacity check from any bus on route
            if ($maxCap <= 0) {
                $fallback = $conn->query("SELECT MAX(Capacity) as max_cap FROM Bus");
                $maxCap = $fallback->fetch_assoc()['max_cap'] ?? 100;
            }

            if ($seat > $maxCap) {
                $errors[] = "Seat number $seat exceeds bus capacity of $maxCap seats.";
            } elseif ($booked >= $maxCap) {
                $errors[] = "This trip is fully booked.";
            }

            // ── Check if seat is already taken on this trip ──
            $seatStmt = $conn->prepare("SELECT Ticket_ID FROM Ticket WHERE Trip_ID = ? AND Seat_Num = ?");
            $seatStmt->bind_param("ii", $trip, $seat);
            $seatStmt->execute();
            $seatTaken = $seatStmt->get_result();
            if ($seatTaken->num_rows > 0) {
                $errors[] = "Seat $seat is already booked on this trip. Please choose another seat.";
            }
            
            // Validate Price with tolerance (allow minor float differences)
            $expectedPrice = (float)$tripRow['Price'];
            if (abs($amt - $expectedPrice) > 0.01) {
                $errors[] = "Invalid payment amount. The ticket price is " . number_format($expectedPrice,2) . " EGP.";
            }
        }

        // ── Check for duplicate booking (same passenger + same trip) ──
        if ($pid > 0) {
            $dupStmt = $conn->prepare("
                SELECT tk.Ticket_ID FROM Ticket tk
                JOIN Purchases pu ON tk.Ticket_ID = pu.Ticket_ID
                WHERE tk.Trip_ID = ? AND pu.Passenger_ID = ?
            ");
            $dupStmt->bind_param("ii", $trip, $pid);
            $dupStmt->execute();
            $dupCheck = $dupStmt->get_result();
            if ($dupCheck->num_rows > 0) {
                $errors[] = 'This passenger already has a ticket for this trip.';
            }
        }

        // ── Validate amount ──
        if ($amt <= 0) $errors[] = 'Payment amount must be greater than 0.';
        if (empty($meth)) $errors[] = 'Please select a payment method.';

        if (!empty($errors)) {
            setFlashMessage('error', implode(' ', $errors));
            header("Location: tickets.php"); exit;
        }

        // ── All validations passed — create the ticket ──
        $tidResult = $conn->query("SELECT COALESCE(MAX(Ticket_ID),0)+1 as nid FROM Ticket");
        $tid = $tidResult->fetch_assoc()['nid'];

        $stmt = $conn->prepare("INSERT INTO Ticket (Ticket_ID, Seat_Num, Trip_ID) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $tid, $seat, $trip);
        if ($stmt->execute()) {
            $puStmt = $conn->prepare("INSERT INTO Purchases (Passenger_ID, Ticket_ID) VALUES (?, ?)");
            $puStmt->bind_param("ii", $pid, $tid);
            $puStmt->execute();
            $puStmt->close();
            $payId = $conn->query("SELECT COALESCE(MAX(Payment_ID),0)+1 as nid FROM Payment")->fetch_assoc()['nid'];
            $now = date('Y-m-d H:i:s');
            $pstmt = $conn->prepare("INSERT INTO Payment (Payment_ID, Amount, Method, Timestamp, Ticket_ID) VALUES (?, ?, ?, ?, ?)");
            $pstmt->bind_param("idssi", $payId, $amt, $meth, $now, $tid);
            $pstmt->execute();
            $pstmt->close();

            // ── Trigger WhatsApp Notification ──
            $notif = sendTicketWhatsApp($tid, $conn);
            $notifMsg = $notif['success'] ? " and WhatsApp confirmation sent!" : " (WhatsApp failed: " . $notif['message'] . ")";
            
            setFlashMessage('success', "Ticket #$tid booked successfully!" . $notifMsg);
        } else {
            setFlashMessage('error', 'Error: ' . $stmt->error);
        }
        $stmt->close();
    }
    header("Location: tickets.php"); exit;
}

if (isset($_GET['delete'])) {
    if (!isEmployee() || !canManage('tickets')) {
        setFlashMessage('error', 'You do not have permission to cancel tickets.');
        header("Location: tickets.php"); exit;
    }
    $id = (int)$_GET['delete'];
    $delStmt = $conn->prepare("DELETE FROM Payment WHERE Ticket_ID = ?");
    $delStmt->bind_param("i", $id); $delStmt->execute(); $delStmt->close();
    $delStmt = $conn->prepare("DELETE FROM Purchases WHERE Ticket_ID = ?");
    $delStmt->bind_param("i", $id); $delStmt->execute(); $delStmt->close();
    $delStmt = $conn->prepare("DELETE FROM Ticket WHERE Ticket_ID = ?");
    $delStmt->bind_param("i", $id); $delStmt->execute(); $delStmt->close();
    setFlashMessage('success', 'Ticket cancelled.');
    header("Location: tickets.php"); exit;
}

$passengers = $conn->query("SELECT * FROM Passenger ORDER BY First_Name");

// Only show future trips (or today) for booking
$trips = $conn->query("
    SELECT t.Trip_ID, t.Date, t.Dep_Time, t.Price, s.Name as Station, r.Route_ID
    FROM Trip t
    LEFT JOIN Route r ON t.Route_ID = r.Route_ID
    LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID
    WHERE t.Date >= CURDATE()
    ORDER BY t.Date, t.Dep_Time
");

$whereClause = "";
if (isPassenger()) {
    $passengerId = $_SESSION['passenger_id'];
    $whereClause = "WHERE pu.Passenger_ID = $passengerId";
}

$tickets = $conn->query("
    SELECT tk.*, t.Date, t.Dep_Time, r.Route_ID, st.Name as Station,
           p.First_Name, p.Last_Name, pay.Amount, pay.Method
    FROM Ticket tk
    LEFT JOIN Trip t ON tk.Trip_ID = t.Trip_ID
    LEFT JOIN Route r ON t.Route_ID = r.Route_ID
    LEFT JOIN Station st ON r.Start_Station_ID = st.Station_ID
    LEFT JOIN Purchases pu ON tk.Ticket_ID = pu.Ticket_ID
    LEFT JOIN Passenger p ON pu.Passenger_ID = p.Passenger_ID
    LEFT JOIN Payment pay ON tk.Ticket_ID = pay.Ticket_ID
    $whereClause
    ORDER BY tk.Ticket_ID DESC
");

// Build a JSON map of trip → bus capacity and booked seats for JS-side validation
$tripDataMap = [];
$tripsForCap = $conn->query("
    SELECT t.Trip_ID, t.Price,
           COALESCE(MAX(b.Capacity), (SELECT MAX(Capacity) FROM Bus)) as cap,
           (SELECT GROUP_CONCAT(Seat_Num) FROM Ticket WHERE Trip_ID = t.Trip_ID) as booked_seats
    FROM Trip t
    LEFT JOIN Route r ON t.Route_ID = r.Route_ID
    LEFT JOIN Works_At wa ON wa.Station_ID = r.Start_Station_ID
    LEFT JOIN Bus b ON wa.Plate_Num = b.Plate_Num
    GROUP BY t.Trip_ID
");
while ($tc = $tripsForCap->fetch_assoc()) {
    $bookedArray = $tc['booked_seats'] ? explode(',', $tc['booked_seats']) : [];
    $bookedCount = count($bookedArray);
    $avail = max(0, (int)$tc['cap'] - $bookedCount);
    
    $tripDataMap[$tc['Trip_ID']] = [
        'cap' => (int)$tc['cap'],
        'avail' => $avail,
        'price' => (float)$tc['Price'],
        'booked' => $bookedArray
    ];
}
$tripDataJson = json_encode($tripDataMap);

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Tickets</div>
        <h1><i class="fas fa-ticket"></i> Ticket Booking</h1>
        <p>Book new tickets and manage existing bookings</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-plus-circle"></i> Book a Ticket</h3>
    <form method="POST" data-validate id="bookingForm">
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <!-- Ticket ID is automatically generated -->
            <div class="form-group">
                <label for="trip_id">Trip</label>
                <select id="trip_id" name="trip_id" required>
                    <option value="">Select trip</option>
                    <?php $trips->data_seek(0); while ($tr = $trips->fetch_assoc()): 
                        $tdata = $tripDataMap[$tr['Trip_ID']] ?? ['avail'=>0, 'price'=>0];
                        if ($tdata['avail'] <= 0) continue; // Hide full trips
                    ?>
                    <option value="<?php echo $tr['Trip_ID']; ?>">
                        Trip #<?php echo $tr['Trip_ID']; ?> — <?php echo date('M d', strtotime($tr['Date'])); ?> at <?php echo date('h:i A', strtotime($tr['Dep_Time'])); ?> from <?php echo htmlspecialchars($tr['Station'] ?? 'N/A'); ?> (<?php echo $tdata['avail']; ?> seats left)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="seat_num">Seat Number <span id="seatHint" class="seat-hint"></span></label>
                <select id="seat_num" name="seat_num" required disabled>
                    <option value="">First select a trip</option>
                </select>
            </div>
            <?php if (isEmployee() && canManage('tickets')): ?>
            <div class="form-group">
                <label for="passenger_id">Passenger</label>
                <select id="passenger_id" name="passenger_id" required>
                    <option value="">Select passenger</option>
                    <?php while ($pa = $passengers->fetch_assoc()): ?>
                    <option value="<?php echo $pa['Passenger_ID']; ?>">
                        <?php echo htmlspecialchars($pa['First_Name'] . ' ' . $pa['Last_Name']); ?> (ID: <?php echo $pa['Passenger_ID']; ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="amount">Payment Amount (EGP)</label>
                <input type="number" id="amount" name="amount" step="0.01" min="0" required readonly placeholder="0.00" style="background:#f3f4f6">
            </div>
            <div class="form-group">
                <label for="method">Payment Method</label>
                <select id="method" name="method" required>
                    <option value="Cash">Cash</option>
                    <option value="Credit Card">Credit Card</option>
                    <option value="Mobile Pay">Mobile Pay</option>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary" id="bookBtn"><i class="fas fa-check"></i> Book Ticket</button>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> <?php echo isPassenger() ? 'My' : 'All'; ?> Tickets (<?php echo $tickets->num_rows; ?>)</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search tickets..."></div>
    </div>
    <?php if ($tickets->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>Ticket</th><th>Passenger</th><th>Trip</th><th>Date</th><th>Seat</th><th>Payment</th><th>Status</th></tr></thead>
        <tbody>
        <?php while ($tk = $tickets->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?php echo $tk['Ticket_ID']; ?></strong></td>
                <td><?php echo htmlspecialchars(($tk['First_Name'] ?? '') . ' ' . ($tk['Last_Name'] ?? '')); ?></td>
                <td>Trip #<?php echo $tk['Trip_ID']; ?> — <?php echo htmlspecialchars($tk['Station'] ?? ''); ?></td>
                <td><?php echo $tk['Date'] ? date('M d, Y', strtotime($tk['Date'])) : '—'; ?></td>
                <td><span class="badge badge-blue">Seat <?php echo $tk['Seat_Num']; ?></span></td>
                <td>
                    <?php if ($tk['Amount']): ?>
                    <span class="badge badge-green"><?php echo number_format($tk['Amount'], 2); ?> EGP — <?php echo $tk['Method']; ?></span>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <?php if (isEmployee() && canManage('tickets')): ?>
                <td class="actions">
                    <button onclick="confirmDelete('tickets.php?delete=<?php echo $tk['Ticket_ID']; ?>','Ticket #<?php echo $tk['Ticket_ID']; ?>')" class="btn btn-sm btn-danger"><i class="fas fa-times"></i></button>
                </td>
                <?php else: ?>
                <td class="actions">
                    <span class="badge badge-green"><i class="fas fa-check"></i> Confirmed</span>
                </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-ticket"></i><p>No tickets booked yet.</p></div><?php endif; ?>
</div>

</div></section>

<div class="modal-overlay" id="deleteModal"><div class="modal">
    <h3><i class="fas fa-exclamation-triangle" style="color:var(--error)"></i> Cancel Ticket</h3>
    <p>Cancel <strong id="deleteName"></strong>? This will also remove the associated payment.</p>
    <div style="display:flex;gap:12px;justify-content:flex-end">
        <button id="closeModal" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Keep</button>
        <a id="deleteLink" href="#" class="btn btn-danger"><i class="fas fa-times"></i> Cancel Ticket</a>
    </div>
</div></div>

<script>
// Dynamic seat capacity hint when trip is selected
const tripData = <?php echo $tripDataJson; ?>;
const tripSelect = document.getElementById('trip_id');
const seatSelect = document.getElementById('seat_num');
const seatHint   = document.getElementById('seatHint');
const amountInput = document.getElementById('amount');

if (tripSelect && seatSelect) {
    tripSelect.addEventListener('change', function() {
        const tid = this.value;
        if (tid && tripData[tid]) {
            const data = tripData[tid];
            seatHint.textContent = '(' + data.avail + ' left)';
            amountInput.value = data.price.toFixed(2);
            
            // Populate seat dropdown
            seatSelect.innerHTML = '<option value="">Select a seat</option>';
            seatSelect.disabled = false;
            
            for (let i = 1; i <= data.cap; i++) {
                const isBooked = data.booked.includes(i.toString());
                const opt = document.createElement('option');
                opt.value = i;
                opt.textContent = isBooked ? 'Seat ' + i + ' (Booked)' : 'Seat ' + i;
                if (isBooked) opt.disabled = true;
                seatSelect.appendChild(opt);
            }
        } else {
            seatHint.textContent = '';
            amountInput.value = '';
            seatSelect.innerHTML = '<option value="">First select a trip</option>';
            seatSelect.disabled = true;
        }
    });
}

// Prevent booking form double-submit
const bookForm = document.getElementById('bookingForm');
if (bookForm) {
    bookForm.addEventListener('submit', function() {
        const btn = document.getElementById('bookBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
    });
}
</script>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
