<?php
/**
 * Renders the `create-block/portfolio-grid` block on the server.
 *
 * @param array    $attributes Block attributes.
 * @param string   $content    Block default content.
 * @param WP_Block $block      Block instance.
 *
 * @return string Returns the portfolio grid HTML.
 */

// We already wrote the logic! Let's just call our shortcode function,
// which is now in the main portfolio-plus.php file.
if ( function_exists( 'render_portfolio_shortcode' ) ) {
    // Pass the block's attributes directly to our existing shortcode function.
    echo render_portfolio_shortcode( $attributes );
} else {
    echo '<div>[ERROR: render_portfolio_shortcode function not found]</div>';
}

?>
