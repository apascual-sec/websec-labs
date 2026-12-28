<h1>Maker requests</h1>
<p class="dim">Members who asked for maker status. Check the card, then decide.</p>
<ul class="member-list">
  <?php foreach ($members as $member) echo view('card', ['member' => $member]); ?>
</ul>
<?php if (!$members): ?><p class="empty">No requests.</p><?php endif; ?>
<script nonce="<?= h($nonce) ?>" src="/assets/console.js"></script>
