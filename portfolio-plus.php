<?php
/**
 * Plugin Name:       Portfolio Plus
 * Description:       Adds Testimonials, a Portfolio CPT, and a Portfolio Grid Block.
 * Version:           1.0.1
 * Author:            Vincent Verso
 */

// Prevent direct file access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// -----------------------------------------------------------------
// 1. TESTIMONIAL MANAGER CLASS
// -----------------------------------------------------------------
class TestimonialManager {
    public function __construct() {
        add_action('init', [$this, 'register_testimonial_cpt']);
        add_action('add_meta_boxes', [$this, 'add_testimonial_meta_box']);
        add_action('save_post_testimonial', [$this, 'save_testimonial_meta_box']);
    }

    public function register_testimonial_cpt() {
        $labels = array(
            'name'          => 'Testimonials',
            'singular_name' => 'Testimonial',
            'menu_name'     => 'Testimonials',
            'add_new_item'  => 'Add New Testimonial',
            'edit_item'     => 'Edit Testimonial',
        );
        $args = array(
            'labels'        => $labels,
            'public'        => true,
            'menu_icon'     => 'dashicons-format-quote',
            'supports'      => array( 'title', 'editor', 'thumbnail' ),
            'show_in_rest'  => true,
        );
        register_post_type('testimonial', $args);
    }

    public function add_testimonial_meta_box() {
        add_meta_box('testimonial_details', 'Testimonial Details', [$this, 'render_testimonial_meta_box'], 'testimonial', 'side', 'high');
    }

    public function render_testimonial_meta_box($post) {
        wp_nonce_field('testimonial_meta_box', 'testimonial_meta_box_nonce');
        $author_title = get_post_meta($post->ID, '_author_title', true);
        ?>
        <p><label for="author_title"><strong>Author's Title/Company</strong></label></p>
        <p><input type="text" id="author_title" name="author_title" value="<?php echo esc_attr($author_title); ?>" class="widefat" placeholder="e.g. CEO of Acme Inc."></p>
        <?php
    }

    public function save_testimonial_meta_box($post_id) {
        if (!isset($_POST['testimonial_meta_box_nonce']) || !wp_verify_nonce($_POST['testimonial_meta_box_nonce'], 'testimonial_meta_box') || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
            return;
        }
        if (isset($_POST['author_title'])) {
            update_post_meta($post_id, '_author_title', sanitize_text_field($_POST['author_title']));
        }
    }
}


// -----------------------------------------------------------------
// 2. PORTFOLIO MANAGER CLASS
// (This is the class from your theme's 'inc/portfolio-cpt.php')
// -----------------------------------------------------------------
class PortfolioManager{
    public function __construct() {
        add_action('init', [$this, 'register_portfolio_cpt']);
        add_action('init', [$this, 'register_portfolio_taxonomy']);
        add_filter('manage_portfolio_posts_columns', [$this, 'custom_columns']);
        add_action('manage_portfolio_posts_custom_column', [$this, 'custom_column_content'], 10, 2);
        add_action('add_meta_boxes', [$this, 'add_portfolio_meta_boxes']);
        add_action('save_post_portfolio', [$this, 'save_portfolio_meta_box']);
        add_action('pre_get_posts', [$this, 'modify_portfoliol_query']);
    }
    
    public function register_portfolio_cpt(){
        $labels = array('name' => 'Portfolio', 'singular_name' => 'Portfolio Item', 'menu_name' => 'Portfolio', /* ... all your other labels ... */ );
        $args = array(
            'labels' => $labels,
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'query_var' => true,
            'rewrite' => array( 'slug' => 'portfolio' ),
            'capability_type' => 'post',
            'has_archive' => true,
            'hierarchical' => false,
            'menu_position' => 5,
            'menu_icon' => 'dashicons-portfolio',
            'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
            'show_in_rest' => true,
        );
        register_post_type('portfolio', $args);
    }

    public function register_portfolio_taxonomy(){
        $labels = array('name' => 'Project Types', 'singular_name' => 'Project Type', /* ... all your other labels ... */ );
        $args = array(
            'hierarchical' => true,
            'labels' => $labels,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => true,
            'rewrite' => array( 'slug' => 'project-type' ),
            'show_in_rest' => true,
        );
        register_taxonomy('project_type', array('portfolio'), $args);
    }

    public function custom_columns($columns){
        unset($columns['date']);
        $columns['project_type'] = 'Project Type';
        $columns['client'] = 'Client Name';
        $columns['featured_image'] = 'Image';
        $columns['date'] = 'Date';
        return $columns;
    }

    public function custom_column_content($column, $post_id){
        switch($column) {
            case 'project_type':
                $terms = get_the_terms($post_id, 'project_type');
                if ($terms && !is_wp_error($terms)) {
                    $output = array();
                    foreach ($terms as $term) { $output[] = $term->name; }
                    echo implode(', ', $output);
                } else { echo '--'; }
                break;
            case 'client':
                $client = get_post_meta($post_id, '_portfolio_client', true);
                echo $client ? esc_html($client) : '--';
                break;
            case 'featured_image':
                if(has_post_thumbnail($post_id)) {
                    echo get_the_post_thumbnail($post_id, array(50, 50));
                } else { echo '--'; }
                break;
        }
    }

    public function add_portfolio_meta_boxes(){
        add_meta_box('portfolio_details', 'Portfolio Details', [$this, 'render_portfolio_meta_box'], 'portfolio', 'normal', 'high');
    }

    public function render_portfolio_meta_box($post){
        wp_nonce_field('portfolio_meta_box', 'portfolio_meta_box_nonce');
        $client = get_post_meta($post->ID, '_portfolio_client', true);
        $url = get_post_meta($post->ID, '_portfolio_url', true);
        $year = get_post_meta($post->ID, '_portfolio_year', true);
        $featured = get_post_meta($post->ID, '_portfolio_featured', true);
        ?>
        <table class="form-table">
            <tr>
                <th><label for="portfolio_client">Client Name</label></th>
                <td><input type="text" id="portfolio_client" name="portfolio_client" value="<?php echo esc_attr($client); ?>" class="regular-text"></td>
            </tr>
            <tr>
                <th><label for="portfolio_url">Project URL</label></th>
                <td><input type="url" id="portfolio_url" name="portfolio_url" value="<?php echo esc_url($url); ?>" class="regular-text" placeholder="https://example.com"></td>
            </tr>
            <tr>
                <th><label for="portfolio_year">Year Completed</label></th>
                <td><input type="number" id="portfolio_year" name="portfolio_year" value="<?php echo esc_attr($year); ?>" min="2000" max="<?php echo date('Y'); ?>"></td>
            </tr>
            <tr>
                <th><label for="portfolio_featured">Featured Project</label></th>
                <td>
                    <input type="checkbox" id="portfolio_featured" name="portfolio_featured" value="1" <?php checked($featured, '1'); ?>>
                    <label for="portfolio_featured">Mark as featured</label>
                </td>
            </tr>
        </table>
        <?php
    }

    public function save_portfolio_meta_box($post_id){
        if (!isset($_POST['portfolio_meta_box_nonce']) || !wp_verify_nonce($_POST['portfolio_meta_box_nonce'], 'portfolio_meta_box') || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $post_id)) {
            return;
        }
        if(isset($_POST['portfolio_client'])) { update_post_meta($post_id, '_portfolio_client', sanitize_text_field($_POST['portfolio_client'])); }
        if(isset($_POST['portfolio_url'])) { update_post_meta($post_id, '_portfolio_url', esc_url_raw($_POST['portfolio_url'])); }
        if(isset($_POST['portfolio_year'])) { update_post_meta($post_id, '_portfolio_year', sanitize_text_field($_POST['portfolio_year'])); }
        $featured = isset($_POST['portfolio_featured']) ? '1' : '0';
        update_post_meta($post_id, '_portfolio_featured', $featured);
    }

    public function modify_portfoliol_query($query){
        if(!is_admin() && $query->is_main_query() && $query->is_post_type_archive('portfolio')) {
            $query->set('posts_per_page', 12);
            $query->set('meta_key', '_portfolio_featured');
            $query->set('orderby', array('meta_value' => 'DESC', 'date' => 'DESC'));
        }
    }
}


// -----------------------------------------------------------------
// 3. PORTFOLIO SHORTCODE FUNCTION
// (This is the function from your theme's 'functions.php')
// -----------------------------------------------------------------
function render_portfolio_shortcode($atts) {
    $atts = shortcode_atts(array('count' => 6, 'category' => '', 'featured' => 'false', 'orderby' => 'default'), $atts, 'portfolio_grid');
    $args = array('post_type' => 'portfolio', 'posts_per_page' => intval($atts['count']), 'post_status' => 'publish');
    if ( ! empty($atts['category']) ) {
        $args['tax_query'] = array(array('taxonomy' => 'project_type', 'field' => 'slug', 'terms' => sanitize_text_field($atts['category'])));
    }
    if ($atts['featured'] == 'true' || $atts['featured'] === true) {
        $args['meta_key'] = '_portfolio_featured';
        $args['meta_value'] = '1';
    }
    if ($atts['orderby'] == 'default' && ($atts['featured'] != 'true' && $atts['featured'] !== true)) {
        $args['meta_key'] = '_portfolio_featured';
        $args['orderby']  = array('meta_value' => 'DESC', 'date' => 'DESC');
    } else {
        $args['orderby'] = sanitize_text_field($atts['orderby']);
    }
    $portfolio_query = new WP_Query($args);
    ob_start();
    if ($portfolio_query->have_posts()) :
        echo '<div class="portfolio-archive-wrapper"><div class="portfolio-grid">'; 
        while ($portfolio_query->have_posts()) : $portfolio_query->the_post();
            $client = get_post_meta(get_the_ID(), '_portfolio_client', true);
            $terms = get_the_terms(get_the_ID(), 'project_type');
            $is_featured = get_post_meta(get_the_ID(), '_portfolio_featured', true);
            $term_classes = '';
            if ( $terms && ! is_wp_error( $terms ) ) {
                foreach ( $terms as $term ) { $term_classes .= ' ' . $term->slug; }
            }
            ?>
            <article class="portfolio-item<?php echo esc_attr( $term_classes ); echo $is_featured ? ' featured' : ''; ?>">
                <?php if ( $is_featured ) : ?><span class="featured-badge">Featured</span><?php endif; ?>
                <div class="portfolio-image">
                    <?php if ( has_post_thumbnail() ) : ?>
                        <a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'large' ); ?></a>
                    <?php else : ?>
                        <img src="https://via.placeholder.com/600x400" alt="Placeholder">
                    <?php endif; ?>
                    <div class="portfolio-overlay">
                        <a href="<?php the_permalink(); ?>" class="portfolio-link">View Project</a>
                    </div>
                </div>
                <div class="portfolio-content">
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <?php if ($client) : ?><p class="portfolio-client">Client: <?php echo esc_html( $client ); ?></p><?php endif; ?>
                    <?php if ($terms) : ?>
                        <div class="portfolio-terms">
                            <?php foreach ( $terms as $term ) : ?>
                                <span class="term-badge"><?php echo esc_html($term->name); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="portfolio-excerpt"><?php the_excerpt(); ?></div>
                </div>
            </article>
            <?php
        endwhile;
        echo '</div></div>';
    else :
        echo '<p>No portfolio items found.</p>';
    endif;
    wp_reset_postdata();
    return ob_get_clean();
}
add_shortcode('portfolio_grid', 'render_portfolio_shortcode');


// -----------------------------------------------------------------
// 4. LOAD YOUR NEW GUTENBERG BLOCK
// This line tells your plugin to load the 'portfolio-grid.php' file.
// -----------------------------------------------------------------
require_once plugin_dir_path( __FILE__ ) . 'portfolio-grid/portfolio-grid.php';


// -----------------------------------------------------------------
// 5. START YOUR CLASSES
// -----------------------------------------------------------------
new TestimonialManager();
new PortfolioManager();

?>