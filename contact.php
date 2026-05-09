<?php
/**
 * Contact Page — Contact form and info
 */
$pageTitle = 'Contact';
require_once 'config/database.php';

// Handle contact form (display only — no email server)
$submitted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // In production, send email here
    setFlashMessage('success', 'Thank you! Your message has been received. We will get back to you soon.');
    $submitted = true;
    header("Location: contact.php"); exit;
}

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Contact</div>
        <h1><i class="fas fa-envelope"></i> Contact Us</h1>
        <p>Get in touch with our support team</p>
    </div>
</section>

<section class="section-padding">
<div class="container">
    <div class="contact-grid">
        <!-- Contact Form -->
        <div class="form-card" style="max-width:100%">
            <h3><i class="fas fa-paper-plane"></i> Send a Message</h3>
            <form method="POST" data-validate>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="c_name">Full Name</label>
                        <input type="text" id="c_name" name="name" required placeholder="Your name">
                    </div>
                    <div class="form-group">
                        <label for="c_email">Email</label>
                        <input type="email" id="c_email" name="email" required placeholder="your@email.com">
                    </div>
                    <div class="form-group full">
                        <label for="c_subject">Subject</label>
                        <input type="text" id="c_subject" name="subject" required placeholder="How can we help?">
                    </div>
                    <div class="form-group full">
                        <label for="c_message">Message</label>
                        <textarea id="c_message" name="message" required placeholder="Write your message here..."></textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Message</button>
                </div>
            </form>
        </div>

        <!-- Contact Info -->
        <div>
            <div class="contact-info-card">
                <h3>Contact Information</h3>
                <div class="contact-item">
                    <i class="fas fa-map-marker-alt"></i>
                    <div><h4>Address</h4><p>15 Tahrir Street, Cairo, Egypt</p></div>
                </div>
                <div class="contact-item">
                    <i class="fas fa-phone"></i>
                    <div><h4>Phone</h4><p>+20 555-0101</p></div>
                </div>
                <div class="contact-item">
                    <i class="fas fa-envelope"></i>
                    <div><h4>Email</h4><p>info@transithub.com</p></div>
                </div>
                <div class="contact-item">
                    <i class="fas fa-clock"></i>
                    <div><h4>Working Hours</h4><p>24/7 — We never stop</p></div>
                </div>
            </div>

            <div class="contact-info-card" style="margin-top:20px">
                <h3>Quick Support</h3>
                <p style="color:var(--text-light);font-size:.9rem;line-height:1.7">
                    For urgent matters, call our 24/7 hotline. For ticket inquiries, visit the 
                    <a href="tickets.php" style="color:var(--accent);font-weight:600">Tickets</a> page. 
                    For route information, check our 
                    <a href="schedules.php" style="color:var(--accent);font-weight:600">Schedules</a>.
                </p>
            </div>
        </div>
    </div>
</div>
</section>

<?php require_once 'includes/footer.php'; ?>
