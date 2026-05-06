<?php
// includes/recaptcha.php

/**
 * Renders the reCAPTCHA widget div.
 * 
 * @param string $id Optional ID attribute for explicit rendering.
 */
function render_recaptcha(string $id = ''): void {
    $idAttr = $id ? ' id="' . htmlspecialchars($id) . '"' : '';
    echo '<div' . $idAttr . ' class="g-recaptcha" data-sitekey="' . htmlspecialchars(RECAPTCHA_SITE_KEY) . '"></div>';
}
