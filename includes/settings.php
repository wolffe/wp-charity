<?php
function fxm_members_menu_links() {
    // Add menu item as a child for the "campaign" CPT
    add_submenu_page( 'edit.php?post_type=campaign', __( 'WP Charity Settings', 'wp-charity' ), __( 'Settings & Reports', 'wp-charity' ), 'manage_options', 'fxm', 'fxm_build_admin_page' );
}

add_action( 'admin_menu', 'fxm_members_menu_links', 10 );

require_once __DIR__ . '/reports.php';
require_once __DIR__ . '/how-to.php';

/**
 * Default colours, shared with the front-end stylesheet variables.
 */
function fxm_colour_defaults() {
    return [
        'fxm_accent_background' => '#2f3542',
        'fxm_accent_text'       => '#ecf0f1',
        'fxm_cta_background'    => '#2f3542',
        'fxm_cta_text'          => '#ecf0f1',
    ];
}

function fxm_current_admin_tab() {
    $tab = sanitize_key( wp_unslash( $_GET['tab'] ?? 'settings' ) );

    return in_array( $tab, [ 'settings', 'reports', 'help' ], true ) ? $tab : 'settings';
}

function fxm_admin_tab_url( $tab, $args = [] ) {
    return add_query_arg( array_merge( [ 'post_type' => 'campaign', 'page' => 'fxm', 'tab' => $tab ], $args ), admin_url( 'edit.php' ) );
}

function fxm_save_settings() {
    if ( ! isset( $_POST['save_fxm_settings'], $_POST['save_fxm_settings_nonce_field'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['save_fxm_settings_nonce_field'] ) ), 'save_fxm_settings_nonce' ) ) {
        return false;
    }

    update_option( 'fxm_members_account_page_id', absint( $_POST['fxm_members_account_page_id'] ?? 0 ) );

    foreach ( fxm_colour_defaults() as $option => $default ) {
        $colour = sanitize_hex_color( wp_unslash( $_POST[ $option ] ?? '' ) );
        update_option( $option, $colour ? $colour : $default );
    }

    update_option( 'fxm_notifications_emails', sanitize_text_field( wp_unslash( $_POST['fxm_notifications_emails'] ?? '' ) ) );

    $status = sanitize_key( wp_unslash( $_POST['fxm_volunteer_campaign_status'] ?? 'draft' ) );
    update_option( 'fxm_volunteer_campaign_status', 'publish' === $status ? 'publish' : 'draft' );

    update_option( 'fxm_webhook_ghl', sanitize_url( wp_unslash( $_POST['fxm_webhook_ghl'] ?? '' ) ) );
    update_option( 'fxm_approval_webhook_ghl', sanitize_url( wp_unslash( $_POST['fxm_approval_webhook_ghl'] ?? '' ) ) );

    return true;
}

/**
 * Plain-language setup checklist shown above the settings.
 *
 * @return array[] Each step: label, done, help, link, link_text.
 */
function fxm_setup_steps() {
    $account_id   = (int) get_option( 'fxm_members_account_page_id' );
    $account_page = $account_id ? get_post( $account_id ) : null;
    $has_page     = $account_page && 'trash' !== $account_page->post_status;
    $has_code     = $has_page && has_shortcode( $account_page->post_content, 'fxm-account' );

    $campaigns = get_posts( [ 'post_type' => 'campaign', 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true ] );
    $linked    = get_posts(
        [
            'post_type'      => 'campaign',
            'post_status'    => [ 'publish', 'draft', 'pending', 'future' ],
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'no_found_rows'  => true,
            'meta_query'     => [ [ 'key' => '_cm_product_id', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' ] ],
        ]
    );

    return [
        [
            'label'     => __( 'Choose a volunteer account page', 'wp-charity' ),
            'done'      => $has_page,
            'help'      => __( 'This is where volunteers sign up, log in and manage their fundraising pages. Pick it below under "Volunteer account page".', 'wp-charity' ),
            'link'      => '#fxm_members_account_page_id',
            'link_text' => __( 'Choose page', 'wp-charity' ),
        ],
        [
            'label'     => __( 'Add the account form to that page', 'wp-charity' ),
            'done'      => $has_code,
            'help'      => __( 'Edit the page, add a Shortcode block and type [fxm-account] into it, then update the page.', 'wp-charity' ),
            'link'      => $has_page ? get_edit_post_link( $account_id, 'raw' ) : '',
            'link_text' => __( 'Edit page', 'wp-charity' ),
        ],
        [
            'label'     => __( 'Link a WooCommerce product to a campaign', 'wp-charity' ),
            'done'      => (bool) $linked,
            'help'      => __( 'Donations are paid through a WooCommerce product. Create a product (for example "Donation"), then choose it in the campaign’s "Donation product" box.', 'wp-charity' ),
            'link'      => admin_url( 'post-new.php?post_type=product' ),
            'link_text' => __( 'Create product', 'wp-charity' ),
        ],
        [
            'label'     => __( 'Publish your first campaign', 'wp-charity' ),
            'done'      => (bool) $campaigns,
            'help'      => __( 'Give it a title, a story, a picture and a goal, then press Publish.', 'wp-charity' ),
            'link'      => admin_url( 'post-new.php?post_type=campaign' ),
            'link_text' => __( 'Add campaign', 'wp-charity' ),
        ],
    ];
}

function fxm_render_setup_steps() {
    $steps     = fxm_setup_steps();
    $remaining = count( array_filter( $steps, function ( $step ) { return ! $step['done']; } ) );

    if ( ! $remaining ) {
        echo '<div class="notice notice-success inline"><p><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' . esc_html__( 'You’re all set up. Campaigns can take donations and volunteers can sign up.', 'wp-charity' ) . '</p></div>';
        return;
    }

    echo '<div class="fxm-setup"><h2>' . esc_html__( 'Getting started', 'wp-charity' ) . '</h2>';
    /* translators: %d: number of setup steps left. */
    echo '<p>' . esc_html( sprintf( _n( '%d step left before you can start fundraising.', '%d steps left before you can start fundraising.', $remaining, 'wp-charity' ), $remaining ) ) . '</p><ol class="fxm-setup__steps">';
    foreach ( $steps as $step ) {
        echo '<li class="' . ( $step['done'] ? 'is-done' : 'is-todo' ) . '"><span class="dashicons ' . ( $step['done'] ? 'dashicons-yes-alt' : 'dashicons-marker' ) . '" aria-hidden="true"></span> <strong>' . esc_html( $step['label'] ) . '</strong>';
        echo '<span class="screen-reader-text"> — ' . ( $step['done'] ? esc_html__( 'done', 'wp-charity' ) : esc_html__( 'to do', 'wp-charity' ) ) . '</span>';
        if ( ! $step['done'] ) {
            echo '<br><span class="description">' . esc_html( $step['help'] ) . '</span>';
            if ( $step['link'] ) {
                echo ' <a href="' . esc_url( $step['link'] ) . '">' . esc_html( $step['link_text'] ) . '</a>';
            }
        }
        echo '</li>';
    }
    echo '</ol></div>';
}

function fxm_render_colour_field( $option, $label, $help ) {
    $defaults = fxm_colour_defaults();
    $value    = sanitize_hex_color( get_option( $option, $defaults[ $option ] ) );
    $value    = $value ? $value : $defaults[ $option ];
    echo '<p><label for="' . esc_attr( $option ) . '"><input type="color" id="' . esc_attr( $option ) . '" name="' . esc_attr( $option ) . '" value="' . esc_attr( $value ) . '"> ' . esc_html( $label ) . '</label>';
    echo '<br><span class="description">' . esc_html( $help ) . ' ';
    /* translators: %s: default colour hex code. */
    echo esc_html( sprintf( __( 'Default: %s', 'wp-charity' ), $defaults[ $option ] ) ) . '</span></p>';
}

function fxm_render_settings_tab() {
    if ( fxm_save_settings() ) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Your settings have been saved.', 'wp-charity' ) . '</p></div>';
    }

    fxm_render_setup_steps();

    $status = get_option( 'fxm_volunteer_campaign_status', 'draft' );
    ?>
    <form method="post" class="fxm-settings">
        <?php wp_nonce_field( 'save_fxm_settings_nonce', 'save_fxm_settings_nonce_field' ); ?>

        <h2><?php esc_html_e( 'Volunteer account page', 'wp-charity' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="fxm_members_account_page_id"><?php esc_html_e( 'Account page', 'wp-charity' ); ?></label></th>
                <td>
                    <?php
                    wp_dropdown_pages(
                        [
                            'name'              => 'fxm_members_account_page_id',
                            'id'                => 'fxm_members_account_page_id',
                            'echo'              => 1,
                            'show_option_none'  => __( '— Choose a page —', 'wp-charity' ),
                            'option_none_value' => 0,
                            'selected'          => (int) get_option( 'fxm_members_account_page_id' ),
                        ]
                    );
                    ?>
                    <p class="description">
                        <?php esc_html_e( 'The page where volunteers sign up, log in and look after their own fundraising pages. The page needs this shortcode on it:', 'wp-charity' ); ?>
                        <code>[fxm-account]</code>
                    </p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Volunteer fundraising pages', 'wp-charity' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'When a volunteer creates a page', 'wp-charity' ); ?></th>
                <td>
                    <fieldset>
                        <legend class="screen-reader-text"><?php esc_html_e( 'When a volunteer creates a page', 'wp-charity' ); ?></legend>
                        <label><input type="radio" name="fxm_volunteer_campaign_status" value="draft" <?php checked( $status, 'draft' ); ?>> <?php esc_html_e( 'Wait for me to approve it (recommended)', 'wp-charity' ); ?></label><br>
                        <label><input type="radio" name="fxm_volunteer_campaign_status" value="publish" <?php checked( $status, 'publish' ); ?>> <?php esc_html_e( 'Make it public straight away', 'wp-charity' ); ?></label>
                    </fieldset>
                    <p class="description"><?php esc_html_e( 'If you approve pages first, new ones are saved as drafts. To approve one, open it under Campaigns and press Publish. The volunteer gets an email when you do.', 'wp-charity' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Emails', 'wp-charity' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="fxm_notifications_emails"><?php esc_html_e( 'Who should be told about new pages?', 'wp-charity' ); ?></label></th>
                <td>
                    <input type="text" id="fxm_notifications_emails" name="fxm_notifications_emails" value="<?php echo esc_attr( get_option( 'fxm_notifications_emails' ) ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
                    <p class="description"><?php esc_html_e( 'These people get an email when a volunteer creates a fundraising page. Separate several addresses with commas. Leave empty to use the site admin email shown in grey.', 'wp-charity' ); ?></p>
                    <p class="description"><?php esc_html_e( 'Campaign owners are emailed automatically when someone donates to their campaign. You don’t need to set anything up for that.', 'wp-charity' ); ?></p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e( 'Colours', 'wp-charity' ); ?></h2>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Buttons, tabs and links', 'wp-charity' ); ?></th>
                <td>
                    <?php
                    fxm_render_colour_field( 'fxm_accent_background', __( 'Background', 'wp-charity' ), __( 'Used behind buttons, tabs and links on campaign and account pages.', 'wp-charity' ) );
                    fxm_render_colour_field( 'fxm_accent_text', __( 'Text', 'wp-charity' ), __( 'Used for the writing on top of that background.', 'wp-charity' ) );
                    ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Donate button', 'wp-charity' ); ?></th>
                <td>
                    <?php
                    fxm_render_colour_field( 'fxm_cta_background', __( 'Background', 'wp-charity' ), __( 'The colour of the main Donate button.', 'wp-charity' ) );
                    fxm_render_colour_field( 'fxm_cta_text', __( 'Text', 'wp-charity' ), __( 'The colour of the writing on the Donate button.', 'wp-charity' ) );
                    ?>
                </td>
            </tr>
        </table>

        <details class="fxm-advanced" <?php echo ( get_option( 'fxm_webhook_ghl' ) || get_option( 'fxm_approval_webhook_ghl' ) ) ? 'open' : ''; ?>>
            <summary><?php esc_html_e( 'Advanced: connect to GoHighLevel (optional)', 'wp-charity' ); ?></summary>
            <p class="description"><?php esc_html_e( 'Only needed if you use GoHighLevel or a similar tool that gives you a webhook address. Leave these empty if you are not sure.', 'wp-charity' ); ?></p>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="fxm_webhook_ghl"><?php esc_html_e( 'New volunteer webhook', 'wp-charity' ); ?></label></th>
                    <td>
                        <input type="url" id="fxm_webhook_ghl" name="fxm_webhook_ghl" value="<?php echo esc_url( get_option( 'fxm_webhook_ghl', '' ) ); ?>" class="regular-text" placeholder="https://">
                        <p class="description"><?php esc_html_e( 'Receives the volunteer’s details when they register.', 'wp-charity' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="fxm_approval_webhook_ghl"><?php esc_html_e( 'Page approved webhook', 'wp-charity' ); ?></label></th>
                    <td>
                        <input type="url" id="fxm_approval_webhook_ghl" name="fxm_approval_webhook_ghl" value="<?php echo esc_url( get_option( 'fxm_approval_webhook_ghl', '' ) ); ?>" class="regular-text" placeholder="https://">
                        <p class="description"><?php esc_html_e( 'Called when you approve a volunteer’s page. Sends: name, email, phone and the account page address.', 'wp-charity' ); ?></p>
                    </td>
                </tr>
            </table>
        </details>

        <?php submit_button( __( 'Save Changes', 'wp-charity' ), 'primary', 'save_fxm_settings' ); ?>
    </form>
    <?php
}

function fxm_render_help_tab() {
    ?>
    <div class="fxm-help">
        <h2><?php esc_html_e( 'How it works', 'wp-charity' ); ?></h2>
        <ol class="fxm-help__flow">
            <li><?php esc_html_e( 'You create a campaign (for example "Build a school") and link it to a WooCommerce donation product.', 'wp-charity' ); ?></li>
            <li><?php esc_html_e( 'Visitors donate from the campaign page. WooCommerce takes the payment, just like a normal shop order.', 'wp-charity' ); ?></li>
            <li><?php esc_html_e( 'If you allow it, volunteers create their own fundraising pages for your campaign and share them with friends and family.', 'wp-charity' ); ?></li>
            <li>
                <?php
                printf(
                    /* translators: %s: link to the Reports tab. */
                    esc_html__( 'You see what each campaign has raised under %s, and can download it as a spreadsheet.', 'wp-charity' ),
                    '<a href="' . esc_url( fxm_admin_tab_url( 'reports' ) ) . '">' . esc_html__( 'Reports', 'wp-charity' ) . '</a>'
                );
                ?>
            </li>
        </ol>

        <?php cm_render_how_to(); ?>

        <h2><?php esc_html_e( 'Shortcodes', 'wp-charity' ); ?></h2>
        <p><?php esc_html_e( 'A shortcode is a short piece of text in square brackets. Paste it into a Shortcode block on any page and WordPress replaces it with the feature.', 'wp-charity' ); ?></p>
        <div class="cm-how-to">
            <details>
                <summary><code>[fxm-account]</code> — <?php esc_html_e( 'The volunteer sign-up, login and account area.', 'wp-charity' ); ?></summary>
                <p><?php esc_html_e( 'Put this on the page you chose as the Account page in Settings.', 'wp-charity' ); ?></p>
            </details>
            <details>
                <summary><code>[campaign_buttons]</code> — <?php esc_html_e( 'The Donate, Share and Volunteer buttons for a campaign.', 'wp-charity' ); ?></summary>
                <p><?php esc_html_e( 'Campaign pages show these automatically. Use the shortcode to place them somewhere else, or after ticking "Hide donation box" on a campaign.', 'wp-charity' ); ?></p>
                <ul>
                    <li><code>campaign_id="123"</code> — <?php esc_html_e( 'Which campaign to use. Leave it out on a campaign page. The ID is shown in the address bar when you edit a campaign (post=123).', 'wp-charity' ); ?></li>
                    <li><code>align="left|center|right"</code> — <?php esc_html_e( 'Where the buttons sit. Left is the default.', 'wp-charity' ); ?></li>
                </ul>
                <p><?php esc_html_e( 'Example:', 'wp-charity' ); ?> <code>[campaign_buttons campaign_id="123" align="center"]</code></p>
            </details>
            <details>
                <summary><code>[donation_box]</code> — <?php esc_html_e( 'The goal, progress bar, summary and recent donations for a campaign.', 'wp-charity' ); ?></summary>
                <ul>
                    <li><code>campaign_id="123"</code> — <?php esc_html_e( 'Which campaign to use. Leave it out on a campaign page.', 'wp-charity' ); ?></li>
                    <li><code>sticky="yes|no"</code> — <?php esc_html_e( 'Whether the box stays in view while scrolling. Yes is the default.', 'wp-charity' ); ?></li>
                </ul>
                <p><?php esc_html_e( 'Example:', 'wp-charity' ); ?> <code>[donation_box campaign_id="123" sticky="no"]</code></p>
            </details>
            <details>
                <summary><code>[fxm-login]</code> <?php esc_html_e( 'and', 'wp-charity' ); ?> <code>[fxm-signup]</code> — <?php esc_html_e( 'The login form and the sign-up form on their own.', 'wp-charity' ); ?></summary>
                <p><?php esc_html_e( 'Most sites only need [fxm-account], which already includes both. Use these to put the forms on separate pages.', 'wp-charity' ); ?></p>
            </details>
        </div>

        <hr>
        <p>
            <?php esc_html_e( 'Need help, found a bug or have an idea?', 'wp-charity' ); ?>
            <a href="https://github.com/wolffe/wp-charity" rel="external"><?php esc_html_e( 'Visit the plugin page on GitHub', 'wp-charity' ); ?></a>.
            <?php esc_html_e( 'More plugins at', 'wp-charity' ); ?> <a href="https://getbutterfly.com/wordpress-plugins/" rel="external">getButterfly.com</a>.
        </p>
        <p>&copy;<?php echo esc_html( gmdate( 'Y' ) ); ?> <a href="https://getbutterfly.com/" rel="external"><strong>getButterfly</strong>.com</a> &middot; <small><?php esc_html_e( 'Code wrangling since 2005', 'wp-charity' ); ?></small></p>
    </div>
    <?php
}

function fxm_build_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Access denied.', 'wp-charity' ) );
    }

    $tab  = fxm_current_admin_tab();
    $tabs = [
        'settings' => __( 'Settings', 'wp-charity' ),
        'reports'  => __( 'Reports', 'wp-charity' ),
        'help'     => __( 'Help', 'wp-charity' ),
    ];
    ?>
    <div class="wrap fxm-admin">
        <h1><?php esc_html_e( 'WP Charity', 'wp-charity' ); ?></h1>

        <nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'WP Charity sections', 'wp-charity' ); ?>">
            <?php foreach ( $tabs as $slug => $label ) { ?>
                <a href="<?php echo esc_url( fxm_admin_tab_url( $slug ) ); ?>" class="nav-tab <?php echo $tab === $slug ? 'nav-tab-active' : ''; ?>" <?php echo $tab === $slug ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
            <?php } ?>
        </nav>

        <?php
        if ( 'reports' === $tab ) {
            cm_render_reports_tab();
        } elseif ( 'help' === $tab ) {
            fxm_render_help_tab();
        } else {
            fxm_render_settings_tab();
        }
        ?>
    </div>
    <?php
}
