<?php
if (!defined('WP_UNINSTALL_PLUGIN')) exit;
delete_option('plio_options');

delete_metadata('user', 0, '_gazzzo_menu_location', '', true);
