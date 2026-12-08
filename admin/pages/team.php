<?php
declare(strict_types=1);

require_super_admin();
ensure_user_roles_schema();

$roles = admin_role_definitions();
$editableRoles = array_keys($roles); // admin can assign any panel role
$me = current_user();

if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('error', 'Invalid session.');
        redirect('admin/index.php?page=team');
    }

    $action = (string) ($_POST['action'] ?? 'create');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role = (string) ($_POST['role'] ?? 'shop_manager');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            flash('error', 'Name, valid email and password (min 6) required.');
            redirect('admin/index.php?page=team');
        }
        if (!isset($roles[$role]) || $role === 'customer') {
            flash('error', 'Invalid role.');
            redirect('admin/index.php?page=team');
        }
        if (User::findByEmail($email)) {
            flash('error', 'Email already registered.');
            redirect('admin/index.php?page=team');
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'role' => $role,
            'status' => 1,
        ]);
        flash('success', admin_role_label($role) . ' created. They can login at /admin with this email & password.');
        redirect('admin/index.php?page=team');
    }

    if ($action === 'update' && $id > 0) {
        $target = User::find($id);
        if (!$target || !in_array($target['role'], admin_panel_roles(), true)) {
            flash('error', 'User not found.');
            redirect('admin/index.php?page=team');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $role = (string) ($_POST['role'] ?? $target['role']);
        $status = isset($_POST['status']) ? 1 : 0;
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '') {
            flash('error', 'Name is required.');
            redirect('admin/index.php?page=team');
        }
        if (!isset($roles[$role])) {
            flash('error', 'Invalid role.');
            redirect('admin/index.php?page=team');
        }

        // Never lock yourself out / demote last admin accidentally for self
        if ((int) $me['id'] === $id) {
            $role = 'admin';
            $status = 1;
        }

        $data = [
            'name' => $name,
            'phone' => $phone,
            'role' => $role,
            'status' => $status,
        ];
        if ($password !== '') {
            if (strlen($password) < 6) {
                flash('error', 'Password must be at least 6 characters.');
                redirect('admin/index.php?page=team');
            }
            $data['password'] = $password;
        }
        User::update($id, $data);
        flash('success', 'Team member updated.');
        redirect('admin/index.php?page=team');
    }

    if ($action === 'delete' && $id > 0) {
        if ((int) $me['id'] === $id) {
            flash('error', 'You cannot delete your own account.');
            redirect('admin/index.php?page=team');
        }
        $target = User::find($id);
        if (!$target || !in_array($target['role'], admin_panel_roles(), true)) {
            flash('error', 'User not found.');
            redirect('admin/index.php?page=team');
        }
        // Soft-disable instead of hard delete (keeps order history links safe)
        User::update($id, ['status' => 0]);
        flash('success', 'Team member disabled.');
        redirect('admin/index.php?page=team');
    }

    flash('error', 'Unknown action.');
    redirect('admin/index.php?page=team');
}

$team = User::team();
$editId = (int) ($_GET['edit'] ?? 0);
$editUser = $editId ? User::find($editId) : null;
if ($editUser && !in_array($editUser['role'], admin_panel_roles(), true)) {
    $editUser = null;
}
?>
<div class="panel" style="margin-bottom:16px">
  <h3 style="margin:0 0 6px"><?= $editUser ? 'Edit team member' : 'Add team member' ?></h3>
  <p class="hint" style="margin:0 0 14px;color:#777;font-size:.88rem">
    Har role ka alag email + password hoga. Shop Manager sirf shop manage karega — Settings / Team / SEO keys nahi dekh payega.
  </p>
  <form method="post" class="form-grid two">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="<?= $editUser ? 'update' : 'create' ?>">
    <?php if ($editUser): ?><input type="hidden" name="id" value="<?= (int) $editUser['id'] ?>"><?php endif; ?>

    <label>Name<input name="name" required value="<?= e($editUser['name'] ?? '') ?>"></label>
    <?php if ($editUser): ?>
      <label>Email (login ID)<input type="email" value="<?= e($editUser['email']) ?>" disabled></label>
    <?php else: ?>
      <label>Email (login ID)<input type="email" name="email" required placeholder="manager@example.com"></label>
    <?php endif; ?>

    <label>Phone<input name="phone" value="<?= e($editUser['phone'] ?? '') ?>"></label>
    <label>Role
      <select name="role" <?= $editUser && (int) $editUser['id'] === (int) $me['id'] ? 'disabled' : '' ?>>
        <?php foreach ($editableRoles as $r): ?>
          <option value="<?= e($r) ?>" <?= ($editUser['role'] ?? 'shop_manager') === $r ? 'selected' : '' ?>>
            <?= e($roles[$r]['label']) ?> — <?= e($roles[$r]['description']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <?php if ($editUser && (int) $editUser['id'] === (int) $me['id']): ?>
        <input type="hidden" name="role" value="admin">
      <?php endif; ?>
    </label>

    <label><?= $editUser ? 'New password (optional)' : 'Password' ?>
      <input type="password" name="password" <?= $editUser ? '' : 'required' ?> minlength="6" autocomplete="new-password" placeholder="<?= $editUser ? 'Leave blank to keep' : 'Min 6 characters' ?>">
    </label>

    <?php if ($editUser && (int) $editUser['id'] !== (int) $me['id']): ?>
      <label class="check" style="align-self:end;padding-bottom:8px">
        <input type="checkbox" name="status" <?= (int) ($editUser['status'] ?? 1) === 1 ? 'checked' : '' ?>> Active (can login)
      </label>
    <?php else: ?>
      <div></div>
    <?php endif; ?>

    <div style="grid-column:1/-1;display:flex;gap:10px;flex-wrap:wrap">
      <button class="btn" type="submit"><?= $editUser ? 'Save changes' : 'Create user' ?></button>
      <?php if ($editUser): ?>
        <a class="btn btn-outline" href="index.php?page=team">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="panel">
  <h3 style="margin:0 0 12px">Team &amp; roles</h3>
  <table>
    <thead>
      <tr>
        <th>Name</th>
        <th>Login email</th>
        <th>Role</th>
        <th>Status</th>
        <th>Joined</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($team as $u): ?>
        <tr>
          <td><?= e($u['name']) ?><?= (int) $u['id'] === (int) $me['id'] ? ' <small>(you)</small>' : '' ?></td>
          <td><?= e($u['email']) ?></td>
          <td><span class="badge"><?= e(admin_role_label($u['role'])) ?></span></td>
          <td><?= (int) $u['status'] === 1 ? 'Active' : 'Disabled' ?></td>
          <td><?= e($u['created_at'] ?? '') ?></td>
          <td style="white-space:nowrap">
            <a class="btn btn-outline btn-sm" href="index.php?page=team&edit=<?= (int) $u['id'] ?>">Edit</a>
            <?php if ((int) $u['id'] !== (int) $me['id'] && (int) $u['status'] === 1): ?>
              <form method="post" style="display:inline" onsubmit="return confirm('Disable this user?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit">Disable</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$team): ?>
        <tr><td colspan="6">No team members yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<div class="panel" style="margin-top:16px">
  <h3 style="margin:0 0 8px">Role access</h3>
  <ul style="margin:0;padding-left:18px;color:#555;font-size:.9rem;line-height:1.6">
    <li><strong>Admin</strong> — sab kuch (Settings, Razorpay, SMTP, Team, Marketing)</li>
    <li><strong>Shop Manager / Staff</strong> — Products, Categories, Orders, Customers, Coupons, Banners, Pages, Reports</li>
  </ul>
</div>
