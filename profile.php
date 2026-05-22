<?php
/**
 * College Event Management System (CEMS)
 * Student Profile & Registered Events Dashboard
 */
require_once 'config/db.php';
session_start();

// Strict session check
if (!isset($_SESSION['student_id'])) {
    header("Location: login.php");
    exit;
}

$student_id = $_SESSION['student_id'];

// Retrieve all registrations for the student
try {
    $stmt = $conn->prepare("
        SELECT r.id AS reg_id, r.status AS reg_status, r.registration_date,
               e.id AS event_id, e.title, e.category, e.venue, e.event_date, e.event_time, e.status AS event_status,
               t.booking_id,
               a.checkin_time,
               c.certificate_num
        FROM registrations r
        JOIN events e ON r.event_id = e.id
        LEFT JOIN tickets t ON r.id = t.registration_id
        LEFT JOIN attendance a ON r.id = a.registration_id
        LEFT JOIN certificates c ON r.id = c.registration_id
        WHERE r.student_id = :student_id
        ORDER BY e.event_date DESC
    ");
    $stmt->execute(['student_id' => $student_id]);
    $registrations = $stmt->fetchAll();
    
    // Separate registrations into upcoming (active) and past (concluded)
    $active_bookings = [];
    $past_bookings = [];
    $today = date('Y-m-d');
    
    foreach ($registrations as $reg) {
        $event_date = $reg['event_date'];
        $is_past = (strtotime($event_date) < time()) || ($reg['event_status'] === 'completed');
        
        if ($is_past) {
            $past_bookings[] = $reg;
        } else {
            $active_bookings[] = $reg;
        }
    }
} catch (PDOException $e) {
    die("Error fetching student profile registrations: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<main class="container" style="padding-top: 40px; padding-bottom: 80px;">
    <!-- Profile Layout grid -->
    <div class="profile-layout">
        <!-- Sidebar: Personal Profile Info Card -->
        <aside class="glass-card profile-sidebar">
            <div class="profile-avatar">
                <?php 
                    // Generate initials
                    $words = explode(" ", $_SESSION['student_name']);
                    $initials = "";
                    foreach ($words as $w) {
                        $initials .= isset($w[0]) ? strtoupper($w[0]) : '';
                    }
                    echo htmlspecialchars(substr($initials, 0, 2));
                ?>
            </div>
            
            <h2 class="profile-name"><?php echo htmlspecialchars($_SESSION['student_name']); ?></h2>
            <span class="profile-usn"><?php echo htmlspecialchars($_SESSION['student_usn']); ?></span>
            
            <div style="border-top: 1px solid var(--border-color); padding-top: 20px; text-align: left; display: flex; flex-direction: column; gap: 12px; margin-bottom: 30px; font-size: 0.95rem;">
                <div>
                    <strong style="color: var(--text-muted); display: block; font-size: 0.8rem; text-transform: uppercase;">Email</strong>
                    <span><?php echo htmlspecialchars($_SESSION['student_email']); ?></span>
                </div>
                <div>
                    <strong style="color: var(--text-muted); display: block; font-size: 0.8rem; text-transform: uppercase;">Department</strong>
                    <span><?php echo htmlspecialchars($_SESSION['student_dept']); ?></span>
                </div>
                <div>
                    <strong style="color: var(--text-muted); display: block; font-size: 0.8rem; text-transform: uppercase;">Semester</strong>
                    <span><?php echo htmlspecialchars($_SESSION['student_sem']); ?></span>
                </div>
            </div>
            
            <!-- Quick tab controls -->
            <div class="profile-tabs">
                <button class="profile-tab-btn active" id="tabBtnActive" onclick="switchProfileTab('active')">
                    <i class="fas fa-ticket-alt"></i> Active Bookings (<?php echo count($active_bookings); ?>)
                </button>
                <button class="profile-tab-btn" id="tabBtnPast" onclick="switchProfileTab('past')">
                    <i class="fas fa-history"></i> Completed Events (<?php echo count($past_bookings); ?>)
                </button>
            </div>
        </aside>

        <!-- Right Side: Booking grids & Certificate boards -->
        <section>
            <!-- 1. Active Bookings panel -->
            <div class="profile-tab-content active" id="tabContentActive">
                <div class="glass-card">
                    <h3 style="margin-bottom: 20px; font-size: 1.4rem;">Upcoming Event Registrations</h3>
                    
                    <?php if (empty($active_bookings)): ?>
                        <div style="text-align: center; padding: 40px 20px; color: var(--text-muted);">
                            <i class="fas fa-ticket-alt" style="font-size: 2.5rem; margin-bottom: 15px; opacity: 0.5;"></i>
                            <p>You have no active upcoming registrations.</p>
                            <a href="index.php" class="btn btn-primary btn-sm" style="margin-top: 15px;">Explore Live Events</a>
                        </div>
                    <?php else: ?>
                        <div class="table-wrapper">
                            <table class="data-table" id="activeBookingsTable">
                                <thead>
                                    <tr>
                                        <th>Event Title</th>
                                        <th>Category</th>
                                        <th>Venue</th>
                                        <th>Date & Time</th>
                                        <th>Booking Ref</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($active_bookings as $booking): ?>
                                        <tr>
                                            <td style="font-weight: 600;"><?php echo htmlspecialchars($booking['title']); ?></td>
                                            <td><span class="badge badge-approved" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);"><?php echo htmlspecialchars($booking['category']); ?></span></td>
                                            <td><?php echo htmlspecialchars($booking['venue']); ?></td>
                                            <td>
                                                <small style="display: block; font-weight: 500;">
                                                    <?php echo date('d M, Y', strtotime($booking['event_date'])); ?>
                                                </small>
                                                <small style="color: var(--text-muted);">
                                                    <?php echo date('h:i A', strtotime($booking['event_time'])); ?>
                                                </small>
                                            </td>
                                            <td style="font-family: monospace; font-weight: 700; color: var(--primary);">
                                                <?php echo htmlspecialchars($booking['booking_id']); ?>
                                            </td>
                                            <td>
                                                <a href="ticket.php?booking_id=<?php echo urlencode($booking['booking_id']); ?>" class="btn btn-primary btn-sm" style="padding: 6px 12px;">
                                                    <i class="fas fa-ticket-alt"></i> Ticket
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. Completed Events panel -->
            <div class="profile-tab-content" id="tabContentPast">
                <div class="glass-card">
                    <h3 style="margin-bottom: 20px; font-size: 1.4rem;">Concluded Event History & Certificates</h3>
                    
                    <?php if (empty($past_bookings)): ?>
                        <div style="text-align: center; padding: 40px 20px; color: var(--text-muted);">
                            <i class="fas fa-history" style="font-size: 2.5rem; margin-bottom: 15px; opacity: 0.5;"></i>
                            <p>No past completed events found in your history log.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-wrapper">
                            <table class="data-table" id="pastBookingsTable">
                                <thead>
                                    <tr>
                                        <th>Event Title</th>
                                        <th>Category</th>
                                        <th>Event Date</th>
                                        <th>Check-in Status</th>
                                        <th>Participation Certificate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($past_bookings as $booking): 
                                        $attended = !empty($booking['checkin_time']);
                                        $has_cert = !empty($booking['certificate_num']);
                                    ?>
                                        <tr>
                                            <td style="font-weight: 600;"><?php echo htmlspecialchars($booking['title']); ?></td>
                                            <td><span class="badge badge-approved" style="background: rgba(99, 102, 241, 0.1); color: var(--primary);"><?php echo htmlspecialchars($booking['category']); ?></span></td>
                                            <td><?php echo date('d M, Y', strtotime($booking['event_date'])); ?></td>
                                            <td>
                                                <?php if ($attended): ?>
                                                    <span class="badge badge-approved">
                                                        <i class="fas fa-check-circle"></i> Present
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-rejected" style="background: rgba(100, 116, 139, 0.1); color: var(--text-muted);">
                                                        <i class="fas fa-times-circle"></i> Absent
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($has_cert): ?>
                                                    <a href="certificate.php?cert_num=<?php echo urlencode($booking['certificate_num']); ?>" class="btn btn-success btn-sm" style="padding: 6px 12px; font-weight: 700;">
                                                        <i class="fas fa-award"></i> Certificate
                                                    </a>
                                                <?php elseif ($attended): ?>
                                                    <span style="font-size: 0.85rem; color: var(--text-muted); font-weight: 500;">
                                                        <i class="fas fa-sync fa-spin"></i> Processing...
                                                    </span>
                                                <?php else: ?>
                                                    <span style="font-size: 0.85rem; color: var(--text-muted);">
                                                        Not eligible
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
</main>

<script>
// Switch dashboard tabs cleanly on client-side
function switchProfileTab(tabName) {
    const tabActiveBtn = document.getElementById('tabBtnActive');
    const tabPastBtn = document.getElementById('tabBtnPast');
    const contentActive = document.getElementById('tabContentActive');
    const contentPast = document.getElementById('tabContentPast');
    
    if (tabName === 'active') {
        tabActiveBtn.classList.add('active');
        tabPastBtn.classList.remove('active');
        contentActive.classList.add('active');
        contentPast.classList.remove('active');
    } else {
        tabActiveBtn.classList.remove('active');
        tabPastBtn.classList.add('active');
        contentActive.classList.remove('active');
        contentPast.classList.add('active');
    }
}
</script>

<?php require_once 'includes/footer.php'; ?>
