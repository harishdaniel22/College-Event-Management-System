<?php
/**
 * College Event Management System (CEMS)
 * Event Details Page & Ticket Booking Handler
 */
require_once 'config/db.php';
session_start();

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch event information
try {
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = :id");
    $stmt->execute(['id' => $event_id]);
    $event = $stmt->fetch();
    
    if (!$event) {
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    die("Database lookup failure: " . $e->getMessage());
}

$is_logged_in = isset($_SESSION['student_id']);
$student_id = $is_logged_in ? $_SESSION['student_id'] : 0;

$is_registered = false;
$registration_status = '';
$ticket_booking_id = '';

// Check if student has already registered for this event
if ($is_logged_in) {
    try {
        $stmt_check = $conn->prepare("
            SELECT r.status, t.booking_id 
            FROM registrations r
            LEFT JOIN tickets t ON r.id = t.registration_id
            WHERE r.student_id = :student_id AND r.event_id = :event_id
        ");
        $stmt_check->execute(['student_id' => $student_id, 'event_id' => $event_id]);
        $reg_check = $stmt_check->fetch();
        
        if ($reg_check) {
            $is_registered = true;
            $registration_status = $reg_check['status'];
            $ticket_booking_id = $reg_check['booking_id'];
        }
    } catch (PDOException $e) {
        // Suppress
    }
}

// Compute seat counts and dates
$seats_left = $event['seat_limit'] - $event['registered_count'];
if ($seats_left < 0) $seats_left = 0;

$is_past = (strtotime($event['event_date']) < time()) || ($event['status'] === 'completed');

// Handle registration request
$booking_success = false;
$notification_sim = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_action'])) {
    if (!$is_logged_in) {
        header("Location: login.php");
        exit;
    }
    
    if ($is_registered) {
        $error_msg = "You are already registered for this event.";
    } elseif ($is_past) {
        $error_msg = "Cannot register for a past event.";
    } elseif ($seats_left <= 0) {
        $error_msg = "This event is currently fully booked (seats full).";
    } else {
        try {
            // Start safe transaction
            $conn->beginTransaction();
            
            // Recheck seats inside lock to prevent concurrency issues
            $stmt_lock = $conn->prepare("SELECT seat_limit, registered_count FROM events WHERE id = :id FOR UPDATE");
            $stmt_lock->execute(['id' => $event_id]);
            $evt_lock = $stmt_lock->fetch();
            
            if ($evt_lock['registered_count'] >= $evt_lock['seat_limit']) {
                $conn->rollBack();
                $error_msg = "We are sorry! The last seat was booked just now.";
            } else {
                // 1. Insert into Registrations Table
                $stmt_reg = $conn->prepare("INSERT INTO registrations (student_id, event_id, status) VALUES (:student_id, :event_id, 'approved')");
                $stmt_reg->execute(['student_id' => $student_id, 'event_id' => $event_id]);
                $registration_id = $conn->lastInsertId();
                
                // 2. Increment Event Registered Count
                $stmt_upd = $conn->prepare("UPDATE events SET registered_count = registered_count + 1 WHERE id = :id");
                $stmt_upd->execute(['id' => $event_id]);
                
                // 3. Generate Booking ID and unique QR data
                // Format: CEMS-{YEAR}-{4-digit padded registration index}
                $booking_id = "CEMS-" . date('Y') . "-" . str_pad($registration_id, 4, '0', STR_PAD_LEFT);
                $qr_data = "STU-" . $_SESSION['student_usn'] . "-EVT-" . $event_id;
                
                // Insert into Tickets Table
                $stmt_tkt = $conn->prepare("INSERT INTO tickets (registration_id, booking_id, qr_code_data) VALUES (:registration_id, :booking_id, :qr_code_data)");
                $stmt_tkt->execute([
                    'registration_id' => $registration_id,
                    'booking_id' => $booking_id,
                    'qr_code_data' => $qr_data
                ]);
                
                // Commit changes
                $conn->commit();
                
                $is_registered = true;
                $registration_status = 'approved';
                $ticket_booking_id = $booking_id;
                $booking_success = true;
                
                // Simulate Email/SMS notification trigger
                $notification_sim = "📧 CONFIRMATION: Email booking receipt simulated to " . htmlspecialchars($_SESSION['student_email']) . ".\n📱 SMS ALERT: Ticket booking ID " . $booking_id . " sent to mobile +91 " . htmlspecialchars($_SESSION['student_phone']) . ".";
            }
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error_msg = "A booking registration error occurred: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<main class="container" style="padding-top: 40px; padding-bottom: 80px;">
    <!-- Booking confirmation success screen -->
    <?php if ($booking_success): ?>
        <div class="glass-card" style="text-align: center; margin-bottom: 30px; border-color: var(--success); padding: 40px;">
            <i class="fas fa-check-circle" style="font-size: 4rem; color: var(--success); margin-bottom: 20px;"></i>
            <h2 class="text-gradient">Seat Successfully Booked!</h2>
            <p style="font-size: 1.1rem; margin-top: 8px; font-weight: 500;">
                Your Booking Reference ID is: <strong style="color: var(--primary);"><?php echo htmlspecialchars($ticket_booking_id); ?></strong>
            </p>
            
            <!-- Email/SMS Notification Simulation Output -->
            <div class="glass-card" style="background: rgba(16, 185, 129, 0.05); text-align: left; max-width: 600px; margin: 24px auto; font-family: monospace; border: 1px solid rgba(16, 185, 129, 0.2); white-space: pre-wrap; font-size: 0.9rem;">
                <?php echo htmlspecialchars($notification_sim); ?>
            </div>
            
            <div style="display: flex; gap: 15px; justify-content: center;">
                <a href="profile.php" class="btn btn-primary">
                    <i class="fas fa-user"></i> Go to My Profile
                </a>
                <a href="ticket.php?booking_id=<?php echo urlencode($ticket_booking_id); ?>" class="btn btn-secondary">
                    <i class="fas fa-ticket-alt"></i> View & Download Ticket
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div class="profile-layout" style="grid-template-columns: 1fr 380px;">
        <!-- Left Column: Image and details description -->
        <div>
            <div class="glass-card" style="padding: 0; overflow: hidden; margin-bottom: 30px;">
                <?php
                $banner_fallback = 'linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%)';
                if ($event['category'] === 'Workshop') {
                    $banner_fallback = 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)';
                } elseif ($event['category'] === 'Cultural') {
                    $banner_fallback = 'linear-gradient(135deg, #ec4899 0%, #a21caf 100%)';
                } elseif ($event['category'] === 'Seminar') {
                    $banner_fallback = 'linear-gradient(135deg, #10b981 0%, #047857 100%)';
                }
                ?>
                <div style="width: 100%; height: 350px; background: <?php echo $banner_fallback; ?>; overflow: hidden; position: relative;">
                    <?php if (!empty($event['image_path']) && file_exists('uploads/' . $event['image_path'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($event['image_path']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                    <?php else: ?>
                        <!-- Decorative fallback logo -->
                        <div style="width: 100%; height: 100%; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #ffffff; padding: 40px; text-align: center;">
                            <i class="fas fa-calendar-alt" style="font-size: 4rem; opacity: 0.8; margin-bottom: 15px;"></i>
                            <h2 style="font-size: 2.2rem; font-family: 'Montserrat', sans-serif;"><?php echo htmlspecialchars($event['title']); ?></h2>
                        </div>
                    <?php endif; ?>
                    <span class="event-badge" style="top: 24px; right: 24px; font-size: 0.85rem; padding: 8px 16px;"><?php echo htmlspecialchars($event['category']); ?></span>
                </div>
                
                <div style="padding: 32px;">
                    <h1 style="font-size: 2.2rem; margin-bottom: 20px;"><?php echo htmlspecialchars($event['title']); ?></h1>
                    
                    <h3 style="margin-bottom: 12px; font-size: 1.25rem;">Event Overview</h3>
                    <p style="color: var(--text-main); font-size: 1.05rem; line-height: 1.8; margin-bottom: 30px;">
                        <?php echo nl2br(htmlspecialchars($event['description'])); ?>
                    </p>
                    
                    <div style="border-top: 1px solid var(--border-color); padding-top: 24px;">
                        <h4 style="margin-bottom: 15px;"><i class="fas fa-info-circle text-gradient"></i> Mini Project Viva Guidelines:</h4>
                        <ul style="padding-left: 20px; color: var(--text-muted); font-size: 0.95rem; display: flex; flex-direction: column; gap: 8px;">
                            <li>Registered entries generate a digital booking ticket containing an encrypted standard QR check-in string.</li>
                            <li>At the event venue hall, college coordinators scan QR codes to instantly cross-reference DB logs and mark attendance.</li>
                            <li>Only students with checked-in records can automatically generate and print their dynamic participation certificates.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Registration CTA & Details Sidebar -->
        <div class="glass-card" style="height: fit-content; padding: 24px; position: sticky; top: 110px;">
            <h3 style="margin-bottom: 20px; font-size: 1.3rem; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                Event Logistics
            </h3>
            
            <ul style="list-style: none; display: flex; flex-direction: column; gap: 16px; margin-bottom: 24px;">
                <li style="display: flex; gap: 15px; align-items: flex-start;">
                    <i class="far fa-calendar-alt" style="font-size: 1.2rem; color: var(--primary); margin-top: 4px; width: 20px;"></i>
                    <div>
                        <strong style="display: block; font-size: 0.85rem; color: var(--text-muted);">DATE</strong>
                        <span style="font-weight: 600;"><?php echo date('l, d F Y', strtotime($event['event_date'])); ?></span>
                    </div>
                </li>
                
                <li style="display: flex; gap: 15px; align-items: flex-start;">
                    <i class="far fa-clock" style="font-size: 1.2rem; color: var(--primary); margin-top: 4px; width: 20px;"></i>
                    <div>
                        <strong style="display: block; font-size: 0.85rem; color: var(--text-muted);">TIME</strong>
                        <span style="font-weight: 600;"><?php echo date('h:i A', strtotime($event['event_time'])); ?></span>
                    </div>
                </li>
                
                <li style="display: flex; gap: 15px; align-items: flex-start;">
                    <i class="fas fa-map-marker-alt" style="font-size: 1.2rem; color: var(--primary); margin-top: 4px; width: 20px;"></i>
                    <div>
                        <strong style="display: block; font-size: 0.85rem; color: var(--text-muted);">VENUE</strong>
                        <span style="font-weight: 600;"><?php echo htmlspecialchars($event['venue']); ?></span>
                    </div>
                </li>
                
                <li style="display: flex; gap: 15px; align-items: flex-start;">
                    <i class="fas fa-chair" style="font-size: 1.2rem; color: var(--primary); margin-top: 4px; width: 20px;"></i>
                    <div>
                        <strong style="display: block; font-size: 0.85rem; color: var(--text-muted);">SEAT AVAILABILITY</strong>
                        <span style="font-weight: 600;">
                            <?php echo $seats_left; ?> / <?php echo $event['seat_limit']; ?> Remaining
                        </span>
                    </div>
                </li>
            </ul>
            
            <!-- Multi-state CTA Button panel -->
            <div style="border-top: 1px solid var(--border-color); padding-top: 20px;">
                <?php if ($is_past): ?>
                    <button class="btn btn-secondary btn-full" disabled style="cursor: not-allowed; opacity: 0.6;">
                        <i class="fas fa-history"></i> Event Completed
                    </button>
                <?php elseif ($is_registered): ?>
                    <div style="text-align: center;">
                        <span class="badge badge-approved" style="display: block; margin-bottom: 12px; font-size: 0.9rem; padding: 8px;">
                            <i class="fas fa-check-circle"></i> You are Registered!
                        </span>
                        <a href="ticket.php?booking_id=<?php echo urlencode($ticket_booking_id); ?>" class="btn btn-primary btn-full">
                            <i class="fas fa-ticket-alt"></i> View Digital Ticket
                        </a>
                    </div>
                <?php elseif ($seats_left <= 0): ?>
                    <button class="btn btn-secondary btn-full" disabled style="cursor: not-allowed; opacity: 0.6;">
                        <i class="fas fa-times-circle"></i> Seats Fully Booked
                    </button>
                <?php else: ?>
                    <!-- Ready to register state -->
                    <?php if ($is_logged_in): ?>
                        <form method="POST" action="event-details.php?id=<?php echo $event['id']; ?>">
                            <button type="submit" name="register_action" class="btn btn-primary btn-full" id="btnConfirmRegister">
                                <i class="fas fa-user-check"></i> Book My Ticket
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary btn-full" id="btnLoginToRegister">
                            <i class="fas fa-sign-in-alt"></i> Sign In to Book
                        </a>
                        <p style="text-align: center; font-size: 0.75rem; color: var(--text-muted); margin-top: 10px;">
                            Only registered student accounts can sign up for events.
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?>
