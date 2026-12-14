<?php
/**
 * Blog overview (app/blog of the design, after the client's example): the newest article large, its text card
 * over the picture; the other articles beneath in rows of three; then the newsletter block of the homepage.
 * Also used for category, tag and search listings.
 */

defined( 'ABSPATH' ) || exit;
get_header();

$ara_title = is_home() ? ara_t( 'blog_title' ) : wp_strip_all_tags( is_search() ? ara_t( 'search_label' ) . ': ' . get_search_query() : get_the_archive_title() );
$ara_first = ! is_paged();
?><main class="sub" lang="<?php echo esc_attr( ara_lang() ); ?>"><section class="mx-auto max-w-[1400px] px-6 md:px-10 lg:px-14 pb-24 pt-10 md:pb-32 md:pt-16"><div class="reveal"><h1 class="display text-[3rem] leading-[1] text-brown sm:text-[4.2rem] lg:text-[5.4rem]"><?php echo esc_html( $ara_title ); ?></h1><div class="rule rule-draw mt-8 w-20"></div></div><?php

if ( ! have_posts() ) :
	?><p class="copy copy-soft mt-12"><?php echo esc_html( ara_t( 'no_posts' ) ); ?></p><?php
else :
	if ( $ara_first ) :
		the_post();
		$ara_link = get_permalink();
		?><article class="post-feature mt-12 md:mt-16"><div class="img-reveal post-feature-img mat"><a href="<?php echo esc_url( $ara_link ); ?>" class="frame is-whole block" aria-hidden="true" tabindex="-1"><?php
		if ( has_post_thumbnail() ) {
			the_post_thumbnail( 'full', array( 'alt' => '', 'fetchpriority' => 'high', 'loading' => false, 'sizes' => '(min-width: 900px) 40vw, 432px' ) );
		} else {
			// no featured image: the monogram on a quiet surface, as on the cards below
			?><span class="post-feature-blank"><img src="<?php echo esc_url( ARA_URI . '/assets/images/logo/monogram-original@2x.png' ); ?>" alt="" width="654" height="660"/></span><?php
		}
		?></a></div><div class="post-feature-card"><div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2"><span class="label text-burgundy"><?php echo esc_html( ara_t( 'latest' ) ); ?></span><span class="label text-brown-soft"><?php echo esc_html( sprintf( ara_t( 'reading' ), ara_reading_minutes() ) ); ?></span></div><div class="rule-accent mt-6"></div><h2 class="display mt-7 text-[1.6rem] leading-[1.16] text-brown md:text-[1.95rem] xl:text-[2.3rem]"><a href="<?php echo esc_url( $ara_link ); ?>" class="post-title-link"><?php the_title(); ?></a></h2><p class="mt-5 text-[1rem] leading-[1.75] text-brown-soft lg:text-[1.05rem]"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p><a href="<?php echo esc_url( $ara_link ); ?>" class="btn btn-solid mt-8"><?php echo esc_html( ara_t( 'read_more' ) ); ?><?php echo ara_arrow(); // phpcs:ignore ?></a></div></article><?php
	endif;

	if ( have_posts() ) :
		?><div class="post-more mt-24 md:mt-32"><?php
		if ( $ara_first ) :
			?><h2 class="gold-line-title is-left"><span><?php echo esc_html( ara_t( 'more_posts' ) ); ?></span></h2><?php
		endif;
		?><div class="mt-12 grid gap-x-8 gap-y-14 sm:grid-cols-2 md:mt-14 lg:grid-cols-3"><?php
		while ( have_posts() ) :
			the_post();
			$ara_link = get_permalink();
			?><article class="post-card"><a href="<?php echo esc_url( $ara_link ); ?>" class="post-card-img<?php echo has_post_thumbnail() ? ' has-image frame' : ''; ?>" aria-hidden="true" tabindex="-1"><?php
			if ( has_post_thumbnail() ) {
				the_post_thumbnail( 'large', array( 'alt' => '', 'sizes' => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 100vw' ) );
			} else {
				?><img src="<?php echo esc_url( ARA_URI . '/assets/images/logo/monogram-original@2x.png' ); ?>" alt="" width="654" height="660"/><?php
			}
			?></a><div class="mt-6 flex items-center justify-between gap-4"><span class="label text-brown-soft"><?php echo esc_html( ara_post_date() ); ?></span><span class="label text-brown-soft"><?php echo esc_html( sprintf( ara_t( 'reading' ), ara_reading_minutes() ) ); ?></span></div><h3 class="display mt-4 text-[1.35rem] leading-[1.22] text-brown"><a href="<?php echo esc_url( $ara_link ); ?>" class="post-title-link"><?php the_title(); ?></a></h3><p class="mt-3 text-[0.97rem] leading-[1.7] text-brown-soft"><?php echo esc_html( wp_strip_all_tags( get_the_excerpt() ) ); ?></p><a href="<?php echo esc_url( $ara_link ); ?>" class="textlink mt-5"><?php echo esc_html( ara_t( 'read_more' ) ); ?><?php echo ara_arrow(); // phpcs:ignore ?></a></article><?php
		endwhile;
		?></div></div><?php
	endif;

	$ara_pages = paginate_links(
		array(
			'prev_text' => '← ' . ara_t( 'newer' ),
			'next_text' => ara_t( 'older' ) . ' →',
			'type'      => 'plain',
		)
	);
	if ( $ara_pages ) :
		?><nav class="ara-pagination mt-20 flex flex-wrap items-center justify-center gap-6"><?php echo $ara_pages; // phpcs:ignore ?></nav><?php
	endif;
endif;
?></section><section class="bg-cream-soft px-4 py-5 md:px-8 md:py-8 lg:px-12"><div class="stagger newsletter-band mx-auto max-w-[1400px]"><div class="grid items-center gap-12 px-8 py-16 md:grid-cols-12 md:gap-10 md:px-14 md:py-24 lg:px-20"><div class="md:col-span-6 lg:col-span-5"><span data-s="true" class="label text-brown-soft"><?php echo esc_html( ara_t( 'nl_label' ) ); ?></span><p data-s="true" class="display mt-6 text-[2.2rem] italic leading-[1.12] text-brown lg:text-[3rem]"><?php ara_e( 'nl_claim' ); ?></p></div><div data-s="true" class="md:col-span-6 md:col-start-7 lg:col-span-6 lg:col-start-7"><?php echo ara_newsletter_form(); // phpcs:ignore ?></div></div></div></section></main><?php

get_footer();
