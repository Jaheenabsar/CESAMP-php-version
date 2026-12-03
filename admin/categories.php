<?php
if(session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../includes/dbconnect.php';
requireRole('admin');
$page_title = 'Event Categories';

$error = ''; $success = '';

// Add/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = sanitize($_POST['name']);
    $icon  = sanitize($_POST['icon']);
    $color = sanitize($_POST['color']);
    $desc  = sanitize($_POST['description']);
    $edit_id = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;

    if (strlen($name) < 2) { $error = 'Category name is required.'; }
    else {
        if ($edit_id) {
            query("UPDATE event_categories SET name='$name', icon='$icon', color='$color', description='$desc' WHERE id=$edit_id");
            $success = 'Category updated!';
        } else {
            query("INSERT INTO event_categories (name, icon, color, description) VALUES ('$name','$icon','$color','$desc')");
            $success = 'Category added!';
        }
    }
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    query("DELETE FROM event_categories WHERE id=$id");
    redirect(BASE_URL . '/admin/categories.php?msg=Category+deleted');
}

$edit_cat = null;
if (isset($_GET['edit'])) {
    $edit_cat = fetchOne("SELECT * FROM event_categories WHERE id=" . (int)$_GET['edit']);
}

$categories = fetchAll("SELECT ec.*, (SELECT COUNT(*) FROM events e WHERE e.category_id=ec.id) as event_count FROM event_categories ec ORDER BY ec.name");

include '../includes/header.php';
?>
<div class="layout">
  <div class="sidebar"><?php include 'sidebar.php';?></div>
  <div class="main-content">
    <div class="page-header"><h1>Event Categories</h1><p>Manage event categories and icons</p></div>

    <?php if(isset($_GET['msg'])):?><div class="alert alert-success"><?php echo sanitize($_GET['msg']);?></div><?php endif;?>
    <?php if($error):?><div class="alert alert-danger"><?php echo $error;?></div><?php endif;?>
    <?php if($success):?><div class="alert alert-success"><?php echo $success;?></div><?php endif;?>

    <div style="display:grid;grid-template-columns:350px 1fr;gap:1.5rem;align-items:start;">
      <!-- Form -->
      <div class="card" style="position:sticky;top:90px;">
        <div class="card-title" style="margin-bottom:1.5rem;"><?php echo $edit_cat ? 'Edit Category' : 'Add Category';?></div>
        <form method="POST">
          <?php if($edit_cat):?><input type="hidden" name="edit_id" value="<?php echo $edit_cat['id'];?>"><?php endif;?>
          <div class="form-group">
            <label>Name *</label>
            <input type="text" name="name" placeholder="e.g. Technical" required value="<?php echo htmlspecialchars($edit_cat['name']??'');?>">
          </div>
          <div class="form-group">
            <label>FontAwesome Icon Class</label>
            <input type="text" name="icon" placeholder="fa-laptop-code" value="<?php echo htmlspecialchars($edit_cat['icon']??'');?>">
            <small style="color:var(--muted);font-size:0.75rem;">e.g. fa-music, fa-running, fa-code</small>
          </div>
          <div class="form-group">
            <label>Color</label>
            <div style="display:flex;gap:0.5rem;align-items:center;">
              <input type="color" name="color" value="<?php echo htmlspecialchars($edit_cat['color']??'#6c63ff');?>" style="width:60px;height:40px;padding:2px;cursor:pointer;">
              <input type="text" id="colorText" value="<?php echo htmlspecialchars($edit_cat['color']??'#6c63ff');?>" style="flex:1;" readonly>
            </div>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="2" placeholder="Brief description..."><?php echo htmlspecialchars($edit_cat['description']??'');?></textarea>
          </div>
          <div style="display:flex;gap:0.5rem;">
            <button type="submit" class="btn btn-primary" style="flex:1;justify-content:center;"><?php echo $edit_cat ? 'Update' : 'Add Category';?></button>
            <?php if($edit_cat):?><a href="categories.php" class="btn btn-outline">Cancel</a><?php endif;?>
          </div>
        </form>
      </div>

      <!-- List -->
      <div class="card">
        <div class="card-title" style="margin-bottom:1.5rem;">All Categories (<?php echo count($categories);?>)</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:1rem;">
          <?php foreach($categories as $cat):?>
          <div style="background:var(--dark2);border:1px solid var(--border);border-radius:12px;padding:1.2rem;position:relative;border-top:3px solid <?php echo htmlspecialchars($cat['color']??'var(--primary)');?>;">
            <div style="font-size:1.8rem;color:<?php echo htmlspecialchars($cat['color']??'var(--primary)');?>;margin-bottom:0.5rem;">
              <i class="fas <?php echo htmlspecialchars($cat['icon']??'fa-tag');?>"></i>
            </div>
            <div style="font-weight:700;"><?php echo htmlspecialchars($cat['name']);?></div>
            <div style="font-size:0.78rem;color:var(--muted);margin-top:2px;"><?php echo $cat['event_count'];?> events</div>
            <?php if($cat['description']):?><div style="font-size:0.75rem;color:var(--muted);margin-top:6px;"><?php echo htmlspecialchars($cat['description']);?></div><?php endif;?>
            <div style="display:flex;gap:6px;margin-top:1rem;">
              <a href="categories.php?edit=<?php echo $cat['id'];?>" class="btn btn-outline btn-sm"><i class="fas fa-edit"></i></a>
              <?php if($cat['event_count']==0):?>
              <a href="categories.php?delete=<?php echo $cat['id'];?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this category?')"><i class="fas fa-trash"></i></a>
              <?php endif;?>
            </div>
          </div>
          <?php endforeach;?>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
document.querySelector('input[type="color"]').addEventListener('input', function(){
  document.getElementById('colorText').value = this.value;
});
</script>
<?php include '../includes/footer.php';?>
