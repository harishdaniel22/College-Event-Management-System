<?php
/**
 * College Event Management System (CEMS)
 * Portal Homepage - Event Exploration & System Statistics
 */
require_once 'config/db.php';
session_start();

// --- 1. Compute Dashboard Analytics dynamically from DB ---
try {
    $stmt_active = $conn->query("SELECT COUNT(*) FROM events WHERE status = 'active'");
    $active_events_count = $stmt_active->fetchColumn();

    $stmt_students = $conn->query("SELECT COUNT(*) FROM students");
    $total_students_count = $stmt_students->fetchColumn();

    $stmt_regs = $conn->query("SELECT COUNT(*) FROM registrations WHERE status = 'approved'");
    $total_bookings_count = $stmt_regs->fetchColumn();

    $stmt_certs = $conn->query("SELECT COUNT(*) FROM certificates");
    $total_certs_count = $stmt_certs->fetchColumn();
} catch (PDOException $e) {
    // Fallbacks if tables aren't fully migrated yet
    $active_events_count = 0;
    $total_students_count = 0;
    $total_bookings_count = 0;
    $total_certs_count = 0;
}

// --- 2. Implement Search and Category Filters ---
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : 'all';

// Pagination setup
$limit = 6; // 6 events per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

try {
    // Build secure conditional SQL query
    $sql_where = " WHERE 1=1";
    $params = [];
    
    if (!empty($search_query)) {
        $sql_where .= " AND (title LIKE :search OR description LIKE :search OR venue LIKE :search)";
        $params['search'] = '%' . $search_query . '%';
    }
    
    if ($category_filter !== 'all') {
        $sql_where .= " AND category = :category";
        $params['category'] = $category_filter;
    }
    
    // Count total matches for pagination
    $count_sql = "SELECT COUNT(*) FROM events" . $sql_where;
    $count_stmt = $conn->prepare($count_sql);
    $count_stmt->execute($params);
    $total_records = $count_stmt->fetchColumn();
    $total_pages = ceil($total_records / $limit);
    if ($total_pages < 1) $total_pages = 1;
    if ($page > $total_pages) $page = $total_pages;
    
    // Fetch paginated events
    $select_sql = "SELECT * FROM events" . $sql_where . " ORDER BY event_date ASC LIMIT $limit OFFSET " . (($page - 1) * $limit);
    $stmt_events = $conn->prepare($select_sql);
    $stmt_events->execute($params);
    $events = $stmt_events->fetchAll();
    
} catch (PDOException $e) {
    $events = [];
    $total_pages = 1;
}

require_once 'includes/header.php';
?>

<main class="container" style="padding-top: 40px; padding-bottom: 80px;">
    <!-- 1. Interactive College Themed Hero Section -->
    <section class="hero-section">
        <div class="hero-tag">
            <i class="fas fa-sparkles"></i> Welcome to College Event Hub
        </div>
        <h1 class="hero-title">Discover. Participate. <span class="text-gradient">Excel.</span></h1>
        <p class="hero-subtitle">
            Seamless registrations, downloadable digital tickets, auto QR-entry validation, and printable merit participation certificates all in one unified smart college platform.
        </p>
        
        <!-- Live Statistics Counter Grid -->
        <div class="hero-stats">
            <div class="glass-card stat-card" id="statCardActive">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-info">
                    <h3 id="statActiveVal"><?php echo $active_events_count; ?>+</h3>
                    <p>Active Events</p>
                </div>
            </div>
            
            <div class="glass-card stat-card" id="statCardStudents">
                <div class="stat-icon" style="color: var(--secondary);">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-info">
                    <h3 id="statStudentsVal"><?php echo $total_students_count; ?></h3>
                    <p>Enrolled Students</p>
                </div>
            </div>
            
            <div class="glass-card stat-card" id="statCardBookings">
                <div class="stat-icon" style="color: var(--warning);">
                    <i class="fas fa-ticket-alt"></i>
                </div>
                <div class="stat-info">
                    <h3 id="statBookingsVal"><?php echo $total_bookings_count; ?></h3>
                    <p>Confirmed Entries</p>
                </div>
            </div>
            
            <div class="glass-card stat-card" id="statCardCerts">
                <div class="stat-icon" style="color: var(--success);">
                    <i class="fas fa-award"></i>
                </div>
                <div class="stat-info">
                    <h3 id="statCertsVal"><?php echo $total_certs_count; ?></h3>
                    <p>Certificates Issued</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Search & Dynamic Categories Filters Bar -->
    <section class="glass-card search-filter-bar" style="margin-top: 40px;">
        <!-- Search Input -->
        <form method="GET" action="index.php" style="display: flex; flex: 1; flex-wrap: wrap; gap: 15px; width: 100%;">
            <div class="search-input-wrapper">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="search-input" placeholder="Search events by title, topics, venue..." value="<?php echo htmlspecialchars($search_query); ?>">
            </div>
            
            <!-- Category Filter Selector (Mobile Fallback + Quick Filter) -->
            <div style="display: flex; gap: 10px; align-items: center;">
                <input type="hidden" name="category" id="catHiddenInput" value="<?php echo htmlspecialchars($category_filter); ?>">
                
                <button type="submit" class="btn btn-primary" id="btnFilterSubmit">
                    <i class="fas fa-filter"></i> Apply Filter
                </button>
                
                <?php if (!empty($search_query) || $category_filter !== 'all'): ?>
                    <a href="index.php" class="btn btn-secondary" style="height: 48px; display: inline-flex; align-items: center;">
                        Clear
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Category Toggle Tabs -->
        <div class="category-tabs" style="width: 100%; margin-top: 15px; border-top: 1px solid var(--border-color); padding-top: 15px;">
            <button class="category-tab <?php echo ($category_filter == 'all') ? 'active' : ''; ?>" onclick="selectCategory('all')">All Events</button>
            <button class="category-tab <?php echo ($category_filter == 'Symposium') ? 'active' : ''; ?>" onclick="selectCategory('Symposium')">Symposiums</button>
            <button class="category-tab <?php echo ($category_filter == 'Workshop') ? 'active' : ''; ?>" onclick="selectCategory('Workshop')">Workshops</button>
            <button class="category-tab <?php echo ($category_filter == 'Cultural') ? 'active' : ''; ?>" onclick="selectCategory('Cultural')">Culturals</button>
            <button class="category-tab <?php echo ($category_filter == 'Seminar') ? 'active' : ''; ?>" onclick="selectCategory('Seminar')">Seminars</button>
        </div>
    </section>

    <!-- 3. Event Cards Grid Section -->
    <section style="margin-top: 40px;">
        <h2 style="font-size: 1.8rem; margin-bottom: 24px;">Explore Available Events</h2>
        
        <?php if (empty($events)): ?>
            <div class="glass-card" style="text-align: center; padding: 60px 20px;">
                <i class="fas fa-calendar-times" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 20px;"></i>
                <h3>No College Events Found</h3>
                <p style="color: var(--text-muted); margin-top: 8px;">Try modifying your search text or choosing another category category.</p>
            </div>
        <?php else: ?>
            <div class="event-grid">
                <?php foreach ($events as $event): 
                    $is_past = (strtotime($event['event_date']) < time()) || ($event['status'] === 'completed');
                    $seats_left = $event['seat_limit'] - $event['registered_count'];
                    if ($seats_left < 0) $seats_left = 0;
                    
                    // Fallback visual gradients for event banners if uploads are missing
                    $banner_fallback = 'linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%)';
                    if ($event['category'] === 'Workshop') {
                        $banner_fallback = 'linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%)';
                    } elseif ($event['category'] === 'Cultural') {
                        $banner_fallback = 'linear-gradient(135deg, #ec4899 0%, #a21caf 100%)';
                    } elseif ($event['category'] === 'Seminar') {
                        $banner_fallback = 'linear-gradient(135deg, #10b981 0%, #047857 100%)';
                    }
                ?>
                    <div class="event-cardwrapper">
                        <div class="glass-card event-card hover-scale">
                            <!-- Banner Image with gradient fallback -->
                            <div class="event-banner" style="background: <?php echo $banner_fallback; ?>;">
                                <?php if (!empty($event['image_path']) && file_exists('uploads/' . $event['image_path'])): ?>
                                    <img src="uploads/<?php echo htmlspecialchars($event['image_path']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>">
                                <?php else: ?>
                                    <!-- Stylized Text banner fallback for evaluators -->
                                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; padding: 20px; text-align: center; color: #ffffff; font-weight: 800; font-family: 'Montserrat', sans-serif;">
                                        <?php echo htmlspecialchars($event['title']); ?>
                                    </div>
                                <?php endif; ?>
                                <span class="event-badge"><?php echo htmlspecialchars($event['category']); ?></span>
                            </div>
                            
                            <!-- Content Details -->
                            <div class="event-body">
                                <div class="event-meta">
                                    <span><i class="far fa-calendar"></i> <?php echo date('d M, Y', strtotime($event['event_date'])); ?></span>
                                    <span><i class="far fa-clock"></i> <?php echo date('h:i A', strtotime($event['event_time'])); ?></span>
                                </div>
                                
                                <h3 class="event-card-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                <p class="event-desc-preview"><?php echo htmlspecialchars($event['description']); ?></p>
                                
                                <!-- Countdown Timer for Active Upcoming Events -->
                                <?php if (!$is_past): ?>
                                    <div class="countdown-box" data-date="<?php echo $event['event_date']; ?>" data-time="<?php echo $event['event_time']; ?>">
                                        <div class="countdown-unit">
                                            <span class="countdown-val days-val">00</span>
                                            <span class="countdown-label">Days</span>
                                        </div>
                                        <div class="countdown-unit">
                                            <span class="countdown-val hours-val">00</span>
                                            <span class="countdown-label">Hrs</span>
                                        </div>
                                        <div class="countdown-unit">
                                            <span class="countdown-val mins-val">00</span>
                                            <span class="countdown-label">Min</span>
                                        </div>
                                        <div class="countdown-unit">
                                            <span class="countdown-val secs-val">00</span>
                                            <span class="countdown-label">Sec</span>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="event-footer">
                                    <div class="seat-status <?php echo ($seats_left == 0) ? 'seat-low' : 'seat-ok'; ?>">
                                        <i class="fas fa-chair"></i> 
                                        <?php 
                                            if ($is_past) {
                                                echo 'Event Concluded';
                                            } elseif ($seats_left == 0) {
                                                echo 'House Full';
                                            } else {
                                                echo $seats_left . ' Seats Left';
                                            }
                                        ?>
                                    </div>
                                    
                                    <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary btn-sm">
                                        <?php echo $is_past ? 'View Recap' : 'Register Now'; ?> <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- 4. Table Pagination Layout -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <!-- Page Prev Link -->
                    <?php if ($page > 1): ?>
                        <div class="page-item">
                            <a href="index.php?search=<?php echo urlencode($search_query); ?>&category=<?php echo urlencode($category_filter); ?>&page=<?php echo ($page - 1); ?>" class="page-link">&laquo;</a>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Numeric Page numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <div class="page-item">
                            <a href="index.php?search=<?php echo urlencode($search_query); ?>&category=<?php echo urlencode($category_filter); ?>&page=<?php echo $i; ?>" class="page-link <?php echo ($page == $i) ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        </div>
                    <?php endfor; ?>
                    
                    <!-- Page Next Link -->
                    <?php if ($page < $total_pages): ?>
                        <div class="page-item">
                            <a href="index.php?search=<?php echo urlencode($search_query); ?>&category=<?php echo urlencode($category_filter); ?>&page=<?php echo ($page + 1); ?>" class="page-link">&raquo;</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php endif; ?>
    </section>
</main>

<script>
// Category helper method to set filter inputs
function selectCategory(category) {
    document.getElementById('catHiddenInput').value = category;
    document.getElementById('btnFilterSubmit').click();
}
</script>

<?php require_once 'includes/footer.php'; ?>
