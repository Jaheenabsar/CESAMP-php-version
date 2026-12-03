<?php
$cur = basename($_SERVER['PHP_SELF']);
$links = [
    'Overview' => [['dashboard.php','fa-home','Dashboard']],
    'Events' => [
        ['events.php','fa-calendar','My Events'],
        ['create_event.php','fa-plus-circle','Create Event'],
    ],
    'Participants' => [
        ['registrations.php','fa-users','Registrations'],
        ['attendance.php','fa-clipboard-check','Attendance'],
        ['volunteers.php','fa-hands-helping','Volunteers'],
    ],
    'Communication' => [
        ['../admin/announcements.php','fa-bullhorn','Announcements'],
    ],
    'Results' => [
        ['../admin/results.php','fa-trophy','Upload Results'],
    ],
    'Account' => [
        ['profile.php','fa-user','My Profile'],
        ['../logout.php','fa-sign-out-alt','Logout'],
    ],
];
foreach($links as $sec => $ls):?>
<div class="sidebar-section">
    <div class="sidebar-label"><?php echo $sec; ?></div>
    <?php foreach($ls as $l): ?>
    <a href="<?php echo $l[0]; ?>" class="sidebar-link <?php echo $cur==$l[0]?'active':''; ?>">
        <i class="fas <?php echo $l[1]; ?>"></i> <?php echo $l[2]; ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
