<?php
/**
 * About Page — Company information
 */
$pageTitle = 'About Us';
require_once 'config/database.php';
require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> About</div>
        <h1><i class="fas fa-info-circle"></i> About TransitHub</h1>
        <p>Learn more about our mission and services</p>
    </div>
</section>

<section class="section-padding">
<div class="container">
    <div class="about-grid">
        <div class="about-text">
            <h2>Connecting Cities, <span class="text-accent">Moving People</span></h2>
            <p>TransitHub is a modern bus station management system designed to streamline public transportation operations. From scheduling trips and managing fleets to booking tickets and tracking maintenance, we provide a comprehensive platform for transit authorities.</p>
            <p>Our system supports multiple bus types — minibuses for local routes, standard coaches for intercity travel, and articulated buses for high-capacity urban lines. Every aspect of station operations is covered.</p>
            <p>Built with reliability and ease-of-use in mind, TransitHub empowers station managers, drivers, and passengers alike.</p>
            <div style="display:flex;gap:20px;margin-top:24px;flex-wrap:wrap">
                <div style="text-align:center">
                    <div style="font-size:2rem;font-weight:800;color:var(--accent)">24/7</div>
                    <div style="color:var(--text-light);font-size:.85rem">Support Available</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:2rem;font-weight:800;color:var(--accent)">99.9%</div>
                    <div style="color:var(--text-light);font-size:.85rem">System Uptime</div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:2rem;font-weight:800;color:var(--accent)">100+</div>
                    <div style="color:var(--text-light);font-size:.85rem">Cities Connected</div>
                </div>
            </div>
        </div>
        <div class="about-image">
            <div style="width:100%;height:350px;background:linear-gradient(135deg,var(--primary),var(--primary-light));display:flex;align-items:center;justify-content:center;border-radius:var(--radius)">
                <i class="fas fa-bus" style="font-size:6rem;color:var(--accent);opacity:.3"></i>
            </div>
        </div>
    </div>

    <!-- Values Section -->
    <div style="margin-top:80px">
        <div class="section-header">
            <h2>Our Core Values</h2>
            <p>What drives us every day</p>
            <div class="accent-line"></div>
        </div>
        <div class="features-grid">
            <div class="card"><div class="card-body">
                <div class="card-icon green"><i class="fas fa-shield-halved"></i></div>
                <h3>Safety First</h3>
                <p style="color:var(--text-light);margin-top:8px">Every bus is maintained to the highest standards. Regular inspections and certified mechanics ensure passenger safety.</p>
            </div></div>
            <div class="card"><div class="card-body">
                <div class="card-icon blue"><i class="fas fa-clock"></i></div>
                <h3>Punctuality</h3>
                <p style="color:var(--text-light);margin-top:8px">Our scheduling system ensures buses depart and arrive on time, respecting your valuable time.</p>
            </div></div>
            <div class="card"><div class="card-body">
                <div class="card-icon purple"><i class="fas fa-heart"></i></div>
                <h3>Passenger Comfort</h3>
                <p style="color:var(--text-light);margin-top:8px">From VIP seating to loyalty rewards, we make every journey a pleasant experience.</p>
            </div></div>
        </div>
    </div>
</div>
</section>

<?php require_once 'includes/footer.php'; ?>
