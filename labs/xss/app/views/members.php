<h1>Members</h1>
<p class="lede">Everybody who swaps here, newest first.</p>
<p><input id="member-filter" type="search" placeholder="Filter by name" aria-label="Filter members by name"></p>
<ul class="member-list" id="member-list">
  <?php foreach ($members as $member) echo view('card', ['member' => $member]); ?>
</ul>
<script nonce="<?= h($nonce) ?>" src="/assets/directory.js"></script>
