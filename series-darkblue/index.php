<?php get_header(); ?>
<main class="site-main">
<?php if (have_posts()) : while (have_posts()) : the_post(); ?>
  <article <?php post_class('entry'); ?>>
    <h1 class="entry-title"><?php the_title(); ?></h1>
    <div class="entry-content">
      <?php is_singular() ? the_content() : the_excerpt(); ?>
    </div>
  </article>
<?php endwhile; else : ?>
  <p>No results found.</p>
<?php endif; ?>
</main>
<?php get_footer(); ?>
