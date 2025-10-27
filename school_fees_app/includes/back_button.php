<?php
// back_button.php - reusable back link
// usage: set $back_url before including to override referer
if (!isset($back_url)) {
    $back_url = $_SERVER['HTTP_REFERER'] ?? null;
}
if ($back_url):
    // sanitize relative urls only (prevent external redirects)
    $u = parse_url($back_url);
    $safe = '';
    if (empty($u['host'])) {
        $safe = $back_url;
    } elseif (isset($_SERVER['HTTP_HOST']) && $u['host'] === $_SERVER['HTTP_HOST']) {
        $safe = $back_url;
    }
    if ($safe): ?>
      <p><a class="btn btn-sm btn-outline-secondary mb-3" href="<?=htmlspecialchars($safe)?>">&larr; Back</a></p>
    <?php
    endif;
endif;

?>
