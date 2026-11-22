<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-header">
  <div class="inner">
    <a class="site-title" href="<?php echo esc_url(home_url('/')); ?>"><?php bloginfo('name'); ?></a>
    <nav class="main-nav">
      <?php
      wp_nav_menu([
          'theme_location' => 'primary',
          'container'      => false,
          'fallback_cb'    => 'sd_fallback_menu',
      ]);
      ?>
    </nav>
    <div class="header-user">
      <?php if (is_user_logged_in()) :
          $u = wp_get_current_user();
          $link = function_exists('sl_profile_url') ? sl_profile_url($u) : home_url('/');
          ?>
        <a href="<?php echo esc_url($link); ?>"><?php echo get_avatar($u->ID, 28); ?> <?php echo esc_html($u->display_name); ?></a>
        <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>">Log out</a>
      <?php else : ?>
        <a href="<?php echo esc_url(wp_login_url()); ?>">Log in</a>
        <?php if (get_option('users_can_register')) : ?>
          <a href="<?php echo esc_url(wp_registration_url()); ?>">Register</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</header>
