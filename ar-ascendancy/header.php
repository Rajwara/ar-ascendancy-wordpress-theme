<?php
/**
 * Header: logo, menu, DE | EN, Calendly button, mobile menu (components/Header.tsx of the design).
 */

defined( 'ABSPATH' ) || exit;
$ara_items = ara_menu_items( 'primary' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="site-header sticky top-0 z-40 transition-[background-color,box-shadow,backdrop-filter] duration-500 bg-transparent" data-scrolled="bg-cream/85 backdrop-blur-md shadow-[0_1px_0_0_rgba(201,173,140,0.45)]" data-top="bg-transparent"><div class="mx-auto flex max-w-[1400px] items-center justify-between px-6 py-3 md:px-10 md:py-4 lg:px-14"><a class="group flex flex-col items-center gap-[6px]" aria-label="<?php echo esc_attr( ara_t( 'home_label' ) ); ?>" href="<?php echo esc_url( ara_page_url( 'home' ) ); ?>"><?php
	$ara_logo = get_theme_mod( 'custom_logo' );
	if ( $ara_logo ) :
		echo wp_get_attachment_image( $ara_logo, 'full', false, array( 'class' => 'h-10 w-auto transition-opacity duration-500 group-hover:opacity-80 md:h-12', 'alt' => 'A.R. ASCENDANCY', 'loading' => false, 'decoding' => 'async' ) );
	else :
		?><img alt="" width="654" height="660" decoding="async" class="h-10 w-auto transition-opacity duration-500 group-hover:opacity-80 md:h-12" src="<?php echo esc_url( ARA_URI . '/assets/images/logo/monogram-original@2x.png' ); ?>"/><img alt="A.R. ASCENDANCY" width="926" height="66" decoding="async" class="h-[9px] w-auto md:h-[11px]" src="<?php echo esc_url( ARA_URI . '/assets/images/logo/wordmark-original@2x.png' ); ?>"/><?php
	endif;
	?><span class="label mt-[5px] whitespace-nowrap text-[0.44rem] leading-none tracking-[0.22em] text-brown md:mt-[7px] md:text-[0.5rem]"><?php echo esc_html( ara_t( 'tagline' ) ); ?></span></a><nav class="main-nav hidden items-center gap-8 lg:flex lg:gap-9" aria-label="<?php echo esc_attr( ara_t( 'main_nav' ) ); ?>"><?php
	foreach ( $ara_items as $ara_it ) {
		printf(
			'<a href="%1$s"%2$s%3$s%4$s class="navlink whitespace-nowrap text-[0.82rem] font-medium tracking-[0.12em] uppercase text-brown transition-colors duration-300 hover:text-burgundy">%5$s</a>',
			esc_url( $ara_it['url'] ),
			$ara_it['title'] ? ' title="' . esc_attr( $ara_it['title'] ) . '"' : '',
			$ara_it['current'] ? ' aria-current="page"' : '',
			$ara_it['target'] ? ' target="' . esc_attr( $ara_it['target'] ) . '"' : '',
			esc_html( $ara_it['label'] )
		);
	}
	echo ara_lang_switch( 'ml-2 flex items-center gap-2 text-[0.74rem] tracking-[0.16em] text-brown-soft' ); // phpcs:ignore WordPress.Security.EscapeOutput
	?><a href="<?php echo esc_url( ara_link( 'calendly' ) ); ?>" class="btn-pill ml-1 hidden whitespace-nowrap xl:inline-flex min-[1400px]:ml-4" title="<?php echo esc_attr( ara_t( 'cta_title' ) ); ?>"><?php echo esc_html( ara_t( 'cta' ) ); ?></a></nav><button type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="<?php echo esc_attr( ara_t( 'menu_open' ) ); ?>" data-label-open="<?php echo esc_attr( ara_t( 'menu_open' ) ); ?>" data-label-close="<?php echo esc_attr( ara_t( 'menu_close' ) ); ?>" class="menu-toggle relative z-50 flex h-10 w-10 items-center justify-center lg:hidden"><span class="relative block h-3.5 w-6"><span class="absolute left-0 top-0 h-px w-full bg-brown transition-transform duration-300 " data-open="translate-y-[7px] rotate-45"></span><span class="absolute left-0 top-[7px] h-px w-full bg-brown transition-opacity duration-300 " data-open="opacity-0"></span><span class="absolute left-0 bottom-0 h-px w-full bg-brown transition-transform duration-300 " data-open="-translate-y-[6px] -rotate-45"></span></span></button></div><div id="mobile-menu" class="fixed inset-0 z-40 flex flex-col bg-cream px-8 pt-32 pb-12 transition-opacity duration-400 lg:hidden pointer-events-none opacity-0" data-open="pointer-events-auto opacity-100" data-closed="pointer-events-none opacity-0"><nav class="flex flex-col gap-7" aria-label="<?php echo esc_attr( ara_t( 'mobile_nav' ) ); ?>"><?php
	foreach ( $ara_items as $ara_it ) {
		printf(
			'<a href="%1$s"%2$s class="display text-[2rem] text-brown">%3$s</a>',
			esc_url( $ara_it['url'] ),
			$ara_it['target'] ? ' target="' . esc_attr( $ara_it['target'] ) . '"' : '',
			esc_html( $ara_it['label'] )
		);
	}
	?></nav><?php echo ara_lang_switch( 'mt-auto flex items-center gap-3 text-[0.75rem] tracking-[0.18em] text-brown-soft' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div></header>
