<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>

<?php
the_post();
the_content();
?>

<?php wp_footer(); ?>
</body>
</html>