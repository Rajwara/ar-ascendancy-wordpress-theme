<?php
/**
 * Blog article (app/blog/[article] of the design): label, title as the only H1, featured picture with its alt
 * text, then the article text with the large initials on the H2 headings, and "All articles".
 * SEO title and meta description come from Rank Math (box under the editor).
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$ara_blog = ara_page_url( 'blog' );
	?><main class="sub" lang="<?php echo esc_attr( ara_lang() ); ?>"><article><header class="mx-auto max-w-[980px] px-6 pb-12 pt-10 text-center md:px-10 md:pb-16 md:pt-16"><div class="reveal"><span class="label text-brown-soft"><?php echo esc_html( ara_t( 'blog_title' ) ); ?></span></div><div class="reveal" style="transition-delay:80ms"><h1 class="display mt-7 text-[2.4rem] leading-[1.12] text-brown [text-wrap:balance] sm:text-[2.6rem] lg:text-[3.4rem]"><?php the_title(); ?></h1></div></header><?php
	if ( has_post_thumbnail() ) :
		?><div class="img-reveal post-photo mx-auto px-6 md:px-8"><div class="frame is-whole"><?php
		$ara_meta = wp_get_attachment_metadata( get_post_thumbnail_id() );
		$ara_ratio = ( ! empty( $ara_meta['width'] ) && ! empty( $ara_meta['height'] ) ) ? 'aspect-ratio:' . (int) $ara_meta['width'] . '/' . (int) $ara_meta['height'] : '';
		// the proportions of the original file, so a resized copy from srcset cannot round the height differently
		the_post_thumbnail( 'full', array( 'fetchpriority' => 'high', 'loading' => false, 'sizes' => '(min-width: 560px) 496px, 100vw', 'style' => $ara_ratio ) );
		?></div></div><?php
	endif;
	?><div class="post mx-auto max-w-[760px] px-6 pb-20 pt-12 md:px-8 md:pb-28 md:pt-16" data-cap="2"><div class="post-body"><?php the_content(); ?></div><?php
	// an article split into pages with the "Page break" block
	wp_link_pages( array( 'before' => '<nav class="ara-pagination mt-14 flex flex-wrap items-center gap-6">', 'after' => '</nav>', 'link_before' => '<span class="page-numbers">', 'link_after' => '</span>' ) );
	if ( $ara_blog ) :
		?><a href="<?php echo esc_url( $ara_blog ); ?>" class="textlink mt-14"><?php echo esc_html( ara_t( 'all_posts' ) ); ?><?php echo ara_arrow(); // phpcs:ignore ?></a><?php
	endif;
	?></div></article></main><?php
endwhile;

get_footer();
