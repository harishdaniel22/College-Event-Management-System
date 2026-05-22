<?php
/**
 * College Event Management System (CEMS)
 * Digital Ticket Generator & Downloader
 */
require_once 'config/db.php';
session_start();

$booking_id = isset($_GET['booking_id']) ? trim($_GET['booking_id']) : '';

if (empty($booking_id)) {
    header("Location: index.php");
    exit;
}

try {
    // Retrieve ticket details with relational student and event links
    $stmt = $conn->prepare("
        SELECT t.booking_id, t.qr_code_data, t.generated_at,
               r.status AS reg_status,
               s.name AS student_name, s.usn AS student_usn, s.department, s.semester,
               e.title AS event_title, e.category, e.venue, e.event_date, e.event_time
        FROM tickets t
        JOIN registrations r ON t.registration_id = r.id
        JOIN students s ON r.student_id = s.id
        JOIN events e ON r.event_id = e.id
        WHERE t.booking_id = :booking_id
    ");
    $stmt->execute(['booking_id' => $booking_id]);
    $ticket = $stmt->fetch();
    
    if (!$ticket) {
        die("Invalid ticket booking reference ID.");
    }
    
    // Safety check: Ensure only the ticket owner (student) or an authenticated admin can view this page
    $is_authorized = false;
    if (isset($_SESSION['admin_id'])) {
        $is_authorized = true;
    } elseif (isset($_SESSION['student_id']) && $_SESSION['student_usn'] === $ticket['student_usn']) {
        $is_authorized = true;
    }
    
    if (!$is_authorized) {
        die("Unauthorized access. You do not have permission to view this ticket.");
    }
    
} catch (PDOException $e) {
    die("Database ticket query failure: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<main class="container" style="padding-top: 40px; padding-bottom: 80px;">
    <div style="text-align: center; margin-bottom: 30px;">
        <h2 class="text-gradient">Digital Entry Ticket</h2>
        <p style="color: var(--text-muted);">Please present this QR code at the event check-in gate for entry verification</p>
    </div>
    
    <!-- Printable digital ticket envelope -->
    <div class="ticket-wrapper print-area" id="cemsTicketBlock">
        <!-- Brand banner -->
        <div class="ticket-header-band">
            <h2><?php echo htmlspecialchars($ticket['event_title']); ?></h2>
            <p style="font-size: 0.85rem; font-weight: 600; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                <?php echo htmlspecialchars($ticket['category']); ?> &bull; Entry Pass
            </p>
        </div>
        
        <!-- Details & QR -->
        <div class="ticket-content">
            <div class="ticket-details">
                <div class="ticket-info-item">
                    <span class="ticket-info-label">Student Name</span>
                    <span class="ticket-info-value" id="ticketStudentName"><?php echo htmlspecialchars($ticket['student_name']); ?></span>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="ticket-info-item">
                        <span class="ticket-info-label">USN / REG NO</span>
                        <span class="ticket-info-value"><?php echo htmlspecialchars($ticket['student_usn']); ?></span>
                    </div>
                    <div class="ticket-info-item">
                        <span class="ticket-info-label">DEPT & SEM</span>
                        <span class="ticket-info-value"><?php echo htmlspecialchars($ticket['department'] . ' / ' . $ticket['semester']); ?></span>
                    </div>
                </div>
                
                <div class="ticket-info-item">
                    <span class="ticket-info-label">Venue</span>
                    <span class="ticket-info-value" style="font-size: 0.95rem;"><?php echo htmlspecialchars($ticket['venue']); ?></span>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div class="ticket-info-item">
                        <span class="ticket-info-label">Date</span>
                        <span class="ticket-info-value"><?php echo date('d M, Y', strtotime($ticket['event_date'])); ?></span>
                    </div>
                    <div class="ticket-info-item">
                        <span class="ticket-info-label">Time</span>
                        <span class="ticket-info-value"><?php echo date('h:i A', strtotime($ticket['event_time'])); ?></span>
                    </div>
                </div>
                
                <div class="ticket-info-item" style="border-top: 1px solid #f1f5f9; padding-top: 10px;">
                    <span class="ticket-info-label">Booking Reference ID</span>
                    <span class="ticket-info-value" style="font-family: monospace; font-size: 1.1rem; color: #4f46e5; font-weight: 800;">
                        <?php echo htmlspecialchars($ticket['booking_id']); ?>
                    </span>
                </div>
            </div>
            
            <!-- Dynamic Vector QR check-in scanner -->
            <div class="ticket-qr">
                <canvas id="qrCodeCanvas"></canvas>
                <span style="font-size: 0.7rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px;">
                    Gate Scan Pass
                </span>
            </div>
        </div>
    </div>
    
    <!-- PDF printing controls -->
    <div style="display: flex; gap: 15px; justify-content: center; margin-top: 30px;">
        <a href="profile.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> My Profile
        </a>
        <button class="btn btn-primary" onclick="printTicket()" id="btnPrintTicketTrigger">
            <i class="fas fa-print"></i> Print / Download PDF
        </button>
    </div>
</main>

<!-- Load highly standard, stable, client-side QR renderer library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrious/4.0.2/qrious.min.js"></script>

<script>
// Auto-generate QR code upon page load using HTML5 Canvas API
document.addEventListener("DOMContentLoaded", () => {
    const qrData = "<?php echo htmlspecialchars($ticket['qr_code_data']); ?>";
    
    // Create new QR Code using canvas context
    new QRious({
        element: document.getElementById('qrCodeCanvas'),
        value: qrData,
        size: 180,
        background: '#ffffff',
        foreground: '#1e2432',
        level: 'H' // High correction capacity
    });
});

// Trigger browser print window (which applies @media print clean layouts automatically)
function printTicket() {
    window.print();
}
</script>

<?php require_once 'includes/footer.php'; ?>
