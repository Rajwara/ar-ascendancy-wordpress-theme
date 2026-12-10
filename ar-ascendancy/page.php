<?php
/**
 * Pages. Pages built from the design (created by A.R. Setup, or set to the template "Design – volle Breite")
 * show their blocks edge to edge, exactly as designed. Any other new page gets a calm reading layout with its
 * title, in the style of the legal pages.
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	if ( ara_is_design_page() ) :
		?><main class="<?php echo esc_attr( ara_main_class( '' ) ); ?>" lang="<?php echo esc_attr( ara_lang() ); ?>"><?php the_content(); ?></main><?php
	else :
		?><main class="sub" lang="<?php echo esc_attr( ara_lang() ); ?>"><article class="legal ara-page mx-auto max-w-[820px] px-6 pb-20 pt-10 md:px-8 md:pb-28 md:pt-16"><header><h1 class="display legal-h1 text-brown"><?php the_title(); ?></h1></header><div class="ara-prose"><?php the_content(); ?></div></article></main><?php
	endif;
endwhile;

get_footer();
