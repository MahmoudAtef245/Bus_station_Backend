<?php
/**
 * Payments Page — View all payments (read-only, created via ticket booking)
 */
$pageTitle = 'Payments';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireViewAccess('payments');

$conn = getConnection();

$payments = $conn->query("
    SELECT pay.*, tk.Seat_Num, t.Date as TripDate, t.Dep_Time,
           p.First_Name, p.Last_Name, s.Name as Station
    FROM Payment pay
    LEFT JOIN Ticket tk ON pay.Ticket_ID = tk.Ticket_ID
    LEFT JOIN Trip t ON tk.Trip_ID = t.Trip_ID
    LEFT JOIN Route r ON t.Route_ID = r.Route_ID
    LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID
    LEFT JOIN Purchases pu ON tk.Ticket_ID = pu.Ticket_ID
    LEFT JOIN Passenger p ON pu.Passenger_ID = p.Passenger_ID
    ORDER BY pay.Timestamp DESC
");

// Calculate totals
$totals = $conn->query("SELECT SUM(Amount) as total, COUNT(*) as cnt FROM Payment")->fetch_assoc();

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Payments</div>
        <h1><i class="fas fa-credit-card"></i> Payments</h1>
        <p>View all payment transactions</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<!-- Summary Cards -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:32px">
    <div class="card"><div class="card-body" style="text-align:center">
        <div class="card-icon green" style="margin:0 auto 12px"><i class="fas fa-coins"></i></div>
        <div style="font-size:1.5rem;font-weight:800;color:var(--success)"><?php echo number_format($totals['total'] ?? 0, 2); ?> EGP</div>
        <div style="color:var(--text-light);font-size:.85rem">Total Revenue</div>
    </div></div>
    <div class="card"><div class="card-body" style="text-align:center">
        <div class="card-icon blue" style="margin:0 auto 12px"><i class="fas fa-receipt"></i></div>
        <div style="font-size:1.5rem;font-weight:800;color:#3b82f6"><?php echo $totals['cnt'] ?? 0; ?></div>
        <div style="color:var(--text-light);font-size:.85rem">Total Transactions</div>
    </div></div>
    <div class="card"><div class="card-body" style="text-align:center">
        <div class="card-icon amber" style="margin:0 auto 12px"><i class="fas fa-chart-line"></i></div>
        <div style="font-size:1.5rem;font-weight:800;color:var(--accent)"><?php echo $totals['cnt'] > 0 ? number_format($totals['total']/$totals['cnt'], 2) : '0.00'; ?> EGP</div>
        <div style="color:var(--text-light);font-size:.85rem">Average Payment</div>
    </div></div>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> Payment History</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search..."></div>
    </div>
    <?php if ($payments->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Passenger</th><th>Amount</th><th>Method</th><th>Ticket</th><th>Trip</th><th>Timestamp</th></tr></thead>
        <tbody>
        <?php while ($p = $payments->fetch_assoc()):
            $methodBadge = ['Cash'=>'badge-green','Credit Card'=>'badge-blue','Mobile Pay'=>'badge-purple'][$p['Method']] ?? 'badge-amber';
        ?>
            <tr>
                <td><strong>#<?php echo $p['Payment_ID']; ?></strong></td>
                <td><?php echo htmlspecialchars(($p['First_Name'] ?? '') . ' ' . ($p['Last_Name'] ?? '')); ?></td>
                <td><strong><?php echo number_format($p['Amount'], 2); ?> EGP</strong></td>
                <td><span class="badge <?php echo $methodBadge; ?>"><?php echo $p['Method']; ?></span></td>
                <td>Ticket #<?php echo $p['Ticket_ID']; ?> (Seat <?php echo $p['Seat_Num']; ?>)</td>
                <td><?php echo $p['TripDate'] ? date('M d', strtotime($p['TripDate'])) . ' at ' . date('h:i A', strtotime($p['Dep_Time'])) : '—'; ?></td>
                <td><?php echo date('M d, Y h:i A', strtotime($p['Timestamp'])); ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-credit-card"></i><p>No payments found.</p></div><?php endif; ?>
</div>

</div></section>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
