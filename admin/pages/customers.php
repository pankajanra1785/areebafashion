<?php
$customers = User::customers();
?>
<div class="panel">
  <table>
    <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td><?= e($c['email']) ?></td>
          <td><?= e($c['phone'] ?? '') ?></td>
          <td><?= e($c['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$customers): ?><tr><td colspan="4">No customers yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
