<?php
require __DIR__ . '/../../src/bootstrap.php';
$me = require_staff(admin_only: true);
if (is_post()) {
    $target = row('SELECT * FROM users WHERE id = ?', [(int) post('id')]);
    if (!$target || $target['id'] === $me['id']) {
        flash('You cannot change your own role or reset your own password here.', 'bad');
    } elseif (post('action') === 'reset') {
        $password = bin2hex(random_bytes(5));
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $target['id']]);
        flash("New password for {$target['name']}: $password. Give it to them privately; it is shown only once.");
    } elseif (in_array(post('role'), ['customer', 'agent', 'admin'], true)) {
        q('UPDATE users SET role = ? WHERE id = ?', [post('role'), $target['id']]);
        flash("{$target['name']}'s role is saved.");
    }
    redirect('admin/users.php?q=' . urlencode(get('q')));
}
$like = '%' . addcslashes(get('q'), '%_\\') . '%';
$users = rows("SELECT * FROM users WHERE name LIKE ? OR email LIKE ? OR phone LIKE ? ORDER BY role = 'customer', name LIMIT 100", [$like, $like, $like]);
page_start('Users');
?>
<h1>Users</h1>
<p>Agents sell seats, take cash and check passengers in. Administrators can also change trips, routes, buses, refunds and users. To add an agent, ask them to create an account, then change their role here.</p>
<form class="toolbar"><?= field('q', 'Name, email or phone', get('q'), 'search', '') ?><button class="btn">Search</button></form>
<div class="scroll"><table>
  <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Password</th></tr></thead>
  <tbody><?php foreach ($users as $u): ?>
  <tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td>
  <?php if ($u['id'] === $me['id']): ?><td>Administrator (you)</td><td></td><?php else: ?>
    <td><form method="post" class="actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>">
      <select class="short" name="role" aria-label="Role for <?= e($u['name']) ?>"><?php foreach (['customer' => 'Customer', 'agent' => 'Agent', 'admin' => 'Administrator'] as $value => $label): ?>
        <option value="<?= $value ?>" <?= $u['role'] === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach ?></select>
      <button class="btn small quiet" name="action" value="role">Save</button></form></td>
    <td><form method="post" data-confirm="Reset this person's password? Make sure you know who is asking."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn small quiet" name="action" value="reset">Reset</button></form></td>
  <?php endif ?></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php page_end();
