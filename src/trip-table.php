<?php /* Expects $trips. Used by the overview and the trips page. */ ?>
<?php if (!$trips): ?><p>There are no trips on this day.</p><?php else: ?>
<div class="scroll"><table>
  <thead><tr><th>Departs</th><th>Route</th><th>Bus</th><th>Seats sold or held</th><th>Fare</th><th>Status</th><th><span class="sr">Actions</span></th></tr></thead>
  <tbody><?php foreach ($trips as $trip): $state = trip_status($trip); ?>
  <tr><td><?= clock($trip['departs_at']) ?></td><td><?= e($trip['origin']) ?> to <?= e($trip['destination']) ?></td>
    <td><?= e($trip['bus_name']) ?>, <?= e($trip['plate']) ?></td><td><?= $trip['taken'] ?> of <?= $trip['capacity'] ?></td>
    <td><?= money($trip['fare']) ?></td><td><?= status_tag($state) ?></td>
    <td><a href="trip.php?id=<?= $trip['id'] ?>">Passengers</a><?php if ($state === 'scheduled'): ?> &nbsp; <a href="<?= url('trip.php?id=' . $trip['id']) ?>">Sell seats</a><?php endif ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
