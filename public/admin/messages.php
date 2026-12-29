<?php
require __DIR__ . '/../../src/bootstrap.php';
require_staff();
if (is_post()) {
    q('UPDATE messages SET handled = 1 WHERE id = ?', [(int) post('id')]);
    flash('Message marked as handled.');
    redirect('admin/messages.php');
}
$messages = rows('SELECT * FROM messages ORDER BY handled, id DESC LIMIT 200');
page_start('Messages');
?>
<h1>Messages</h1>
<?php if ($messages): ?>
<div class="scroll"><table>
  <thead><tr><th>Received</th><th>From</th><th>Message</th><th><span class="sr">Action</span></th></tr></thead>
  <tbody><?php foreach ($messages as $m): ?>
  <tr><td><?= day($m['created_at']) ?></td><td><?= e($m['name']) ?><br><?= e($m['phone']) ?><br><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></td>
    <td class="text"><?= e($m['message']) ?></td>
    <td><?php if ($m['handled']): ?>Handled<?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn small">Mark handled</button></form><?php endif ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php else: ?><p>Messages from the contact page appear here.</p><?php endif;
page_end();
