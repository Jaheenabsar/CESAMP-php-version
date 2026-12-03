<?php
$cur = basename($_SERVER['PHP_SELF']);
$adminLinks = [
    'Overview' => [
        ['dashboard.php','fa-tachometer-alt','Dashboard'],
    ],
    'Events' => [
        ['events.php','fa-calendar','All Events'],
        ['create_event.php','fa-plus-circle','Create Event'],
    ],
    'People' => [
        ['users.php','fa-users','All Users'],
        ['approve_user.php','fa-user-check','Approve Users'],
    ],
    'Management' => [
        ['registrations.php','fa-ticket-alt','Registrations'],
        ['attendance.php','fa-clipboard-check','Attendance'],
        ['results.php','fa-trophy','Results'],
        ['payments.php','fa-credit-card','Payments'],
    ],
    'Communication' => [
        ['announcements.php','fa-bullhorn','Announcements'],
        ['notifications.php','fa-bell','Notifications'],
    ],
    'Reports' => [
        ['analytics.php','fa-chart-bar','Analytics'],
        ['reports.php','fa-file-export','Export Reports'],
    ],
    'Settings' => [
        ['categories.php','fa-tags','Categories'],
        ['../logout.php','fa-sign-out-alt','Logout'],
    ],
];
?>
<?php foreach($adminLinks as $section => $links): ?>
<div class="sidebar-section">
    <div class="sidebar-label"><?php echo $section; ?></div>
    <?php foreach($links as $link): ?>
    <a href="<?php echo $link[0]; ?>" class="sidebar-link <?php echo $cur==$link[0]?'active':''; ?>">
        <i class="fas <?php echo $link[1]; ?>"></i> <?php echo $link[2]; ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
