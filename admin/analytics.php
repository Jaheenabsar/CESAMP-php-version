<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole(['admin','faculty']);
$page_title = 'Analytics';

$stats = [
    'total_events' => fetchOne("SELECT COUNT(*) as c FROM events")['c'],
    'completed_events' => fetchOne("SELECT COUNT(*) as c FROM events WHERE status='completed'")['c'],
    'active_events' => fetchOne("SELECT COUNT(*) as c FROM events WHERE status='active'")['c'],
    'total_participants' => fetchOne("SELECT COUNT(*) as c FROM users WHERE role='participant'")['c'],
    'total_reg' => fetchOne("SELECT COUNT(*) as c FROM registrations WHERE status !='cancelled'")['c'],
    'attended' => fetchOne("SELECT COUNT(DISTINCT participant_id) as c FROM attendance")['c'],
    'revenue' => fetchOne("SELECT COALESCE(SUM(payment_amount),0) as s FROM registrations WHERE payment_status='paid'")['s'],
    'cert_issued' => fetchOne("SELECT COUNT(*) as c FROM results WHERE certificate_generated=1")['c'],
];

$cat_data = fetchAll("SELECT ec.name, ec.color, COUNT(e.id) as count FROM event_categories ec LEFT JOIN events e ON ec.id=e.category_id GROUP BY ec.id ORDER BY count DESC");
$monthly_reg = fetchAll("SELECT MONTH(registered_at) as month, COUNT(*) as count FROM registrations WHERE YEAR(registered_at)=YEAR(NOW()) GROUP BY MONTH(registered_at) ORDER BY month");
$top_events = fetchAll("SELECT e.title, COUNT(r.id) as reg_count FROM events e LEFT JOIN registrations r ON e.id=r.event_id AND r.status!='cancelled' GROUP BY e.id ORDER BY reg_count DESC LIMIT 5");
$dept_stats = fetchAll("SELECT department, COUNT(*) as count FROM users WHERE role='participant' AND department != '' GROUP BY department ORDER BY count DESC LIMIT 6");

include '../includes/header.php';
?>
<div class="layout">
    <div class="sidebar"><?php include 'sidebar.php'; ?></div>
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-chart-bar" style="color:var(--primary);"></i> Analytics Dashboard</h1>
            <p>Comprehensive insights into college events</p>
        </div>
        
        <!-- KPI Stats -->
        <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
            <div class="stat-card blue">
                <div class="stat-icon">📅</div>
                <div class="stat-number"><?php echo $stats['total_events']; ?></div>
                <div class="stat-label">Total Events</div>
            </div>
            <div class="stat-card purple">
                <div class="stat-icon">🎫</div>
                <div class="stat-number"><?php echo $stats['total_reg']; ?></div>
                <div class="stat-label">Total Registrations</div>
            </div>
            <div class="stat-card green">
                <div class="stat-icon">📍</div>
                <div class="stat-number"><?php echo $stats['attended']; ?></div>
                <div class="stat-label">Attendees</div>
            </div>
            <div class="stat-card pink">
                <div class="stat-icon">💰</div>
                <div class="stat-number">₹<?php echo number_format($stats['revenue']); ?></div>
                <div class="stat-label">Revenue</div>
            </div>
        </div>
        
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
            <!-- Events by Category -->
            <div class="card">
                <div class="card-title" style="margin-bottom:1.5rem;">Events by Category</div>
                <?php 
                $max_count = max(array_column($cat_data,'count') ?: [1]);
                foreach($cat_data as $cd): ?>
                <div style="margin-bottom:1.2rem;">
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;margin-bottom:6px;">
                        <span style="font-weight:600;"><?php echo htmlspecialchars($cd['name']); ?></span>
                        <span style="color:var(--muted);"><?php echo $cd['count']; ?> events</span>
                    </div>
                    <?php $pct = $max_count > 0 ? ($cd['count']/$max_count)*100 : 0; ?>
                    <div style="background:var(--dark2);border-radius:4px;height:10px;overflow:hidden;">
                        <div style="width:<?php echo $pct; ?>%;background:<?php echo $cd['color']??'var(--primary)'; ?>;height:100%;border-radius:4px;transition:width 0.5s;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Top Events by Registration -->
            <div class="card">
                <div class="card-title" style="margin-bottom:1.5rem;">🔥 Most Popular Events</div>
                <?php 
                $max_reg = max(array_column($top_events,'reg_count') ?: [1]);
                $colors = ['var(--primary)','var(--secondary)','var(--accent)','var(--warning)','var(--info)'];
                foreach($top_events as $i => $te): ?>
                <div style="margin-bottom:1.2rem;">
                    <div style="display:flex;justify-content:space-between;font-size:0.9rem;margin-bottom:6px;">
                        <span style="font-weight:600;"><?php echo htmlspecialchars(substr($te['title'],0,35)); ?></span>
                        <span style="color:var(--muted);"><?php echo $te['reg_count']; ?> registered</span>
                    </div>
                    <?php $pct = $max_reg > 0 ? ($te['reg_count']/$max_reg)*100 : 0; ?>
                    <div style="background:var(--dark2);border-radius:4px;height:10px;overflow:hidden;">
                        <div style="width:<?php echo max($pct,5); ?>%;background:<?php echo $colors[$i%count($colors)]; ?>;height:100%;border-radius:4px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if(empty($top_events)): ?><p style="color:var(--muted);">No event data yet</p><?php endif; ?>
            </div>
            
            <!-- Monthly Registrations -->
            <div class="card">
                <div class="card-title" style="margin-bottom:1.5rem;">Monthly Registrations (<?php echo date('Y'); ?>)</div>
                <div style="display:flex;align-items:flex-end;gap:8px;height:120px;">
                    <?php 
                    $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                    $monthly_map = [];
                    foreach($monthly_reg as $mr) $monthly_map[(int)$mr['month']] = (int)$mr['count'];
                    $max_m = max(array_values($monthly_map) ?: [1]);
                    for($m=1;$m<=12;$m++):
                        $count = $monthly_map[$m] ?? 0;
                        $h = $max_m > 0 ? max(4, ($count/$max_m)*100) : 4;
                    ?>
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;">
                        <div style="font-size:0.65rem;color:var(--muted);"><?php echo $count>0?$count:''; ?></div>
                        <div style="width:100%;height:<?php echo $h; ?>px;background:<?php echo $m==date('n')?'var(--primary)':'var(--border)'; ?>;border-radius:4px 4px 0 0;transition:height 0.5s;" title="<?php echo $months[$m-1]; ?>: <?php echo $count; ?>"></div>
                        <div style="font-size:0.65rem;color:var(--muted);"><?php echo $months[$m-1]; ?></div>
                    </div>
                    <?php endfor; ?>
                </div>
            </div>
            
            <!-- Department Distribution -->
            <div class="card">
                <div class="card-title" style="margin-bottom:1.5rem;">Participants by Department</div>
                <?php 
                $total_p = array_sum(array_column($dept_stats,'count')) ?: 1;
                foreach($dept_stats as $i => $ds): 
                    $pct = ($ds['count']/$total_p)*100;
                ?>
                <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <div style="width:12px;height:12px;border-radius:50%;background:<?php echo $colors[$i%count($colors)]; ?>;flex-shrink:0;"></div>
                    <div style="flex:1;font-size:0.85rem;"><?php echo htmlspecialchars($ds['department']??'Other'); ?></div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <div style="width:80px;background:var(--dark2);border-radius:4px;height:6px;"><div style="width:<?php echo $pct; ?>%;background:<?php echo $colors[$i%count($colors)]; ?>;height:100%;border-radius:4px;"></div></div>
                        <span style="font-size:0.8rem;color:var(--muted);width:30px;"><?php echo $ds['count']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if(empty($dept_stats)): ?><p style="color:var(--muted);">No participant data yet</p><?php endif; ?>
            </div>
        </div>
        
        <!-- Summary Boxes -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-top:1.5rem;">
            <div style="background:rgba(108,99,255,0.1);border:1px solid rgba(108,99,255,0.3);border-radius:12px;padding:1rem;text-align:center;">
                <div style="font-size:1.6rem;font-weight:800;color:var(--primary);"><?php echo $stats['active_events']; ?></div>
                <div style="font-size:0.8rem;color:var(--muted);">Active Events</div>
            </div>
            <div style="background:rgba(6,214,160,0.1);border:1px solid rgba(6,214,160,0.3);border-radius:12px;padding:1rem;text-align:center;">
                <div style="font-size:1.6rem;font-weight:800;color:var(--success);"><?php echo $stats['completed_events']; ?></div>
                <div style="font-size:0.8rem;color:var(--muted);">Completed Events</div>
            </div>
            <div style="background:rgba(76,201,240,0.1);border:1px solid rgba(76,201,240,0.3);border-radius:12px;padding:1rem;text-align:center;">
                <div style="font-size:1.6rem;font-weight:800;color:var(--info);"><?php echo $stats['total_participants']; ?></div>
                <div style="font-size:0.8rem;color:var(--muted);">Total Participants</div>
            </div>
            <div style="background:rgba(255,209,102,0.1);border:1px solid rgba(255,209,102,0.3);border-radius:12px;padding:1rem;text-align:center;">
                <div style="font-size:1.6rem;font-weight:800;color:var(--warning);"><?php echo $stats['cert_issued']; ?></div>
                <div style="font-size:0.8rem;color:var(--muted);">Certificates Issued</div>
            </div>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
