<?php
defined( 'ABSPATH' ) || exit;
$current_user = wp_get_current_user();
?>
<?php // the sidebar carries 登出; the greeting is one quiet line above the wallet card (MyAccountDoors::CSS) ?>
<p class="awbridge-hello"><?php /* translators: %s: the member's display name */ echo esc_html( sprintf( __( '%s，您好', 'aware-wave-store' ), $current_user->display_name ) ); ?></p>
<?php
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' );
do_action( 'woocommerce_after_my_account' );
