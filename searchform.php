<?php
/**
 * Search form template
 * Path: agenix-theme/searchform.php
 */
?>

<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
    <label for="search-field" class="screen-reader-text">
        <?php esc_html_e( 'Search for:', 'agenix' ); ?>
    </label>
    <input type="search" id="search-field" class="search-field" placeholder="<?php esc_attr_e( 'Search …', 'agenix' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s" />
    <button type="submit" class="search-submit" aria-label="<?php esc_attr_e( 'Submit search', 'agenix' ); ?>">
        <?php esc_html_e( 'Search', 'agenix' ); ?>
    </button>
</form>
