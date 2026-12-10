<?php
/** Page not found, in the design's quiet style. */

defined( 'ABSPATH' ) || exit;
get_header();
?><main class="sub" lang="<?php echo esc_attr( ara_lang() ); ?>"><section class="mx-auto flex min-h-[55vh] max-w-[900px] flex-col items-center justify-center px-6 pb-24 pt-16 text-center md:px-10"><span class="label text-brown-soft"><?php echo esc_html( ara_t( 'nf_label' ) ); ?></span><h1 class="display mt-7 text-[2.4rem] leading-[1.1] text-brown sm:text-[3rem] lg:text-[3.6rem]"><?php echo esc_html( ara_t( 'nf_title' ) ); ?></h1><div class="rule mt-9 w-16"></div><p class="copy measure mt-9"><?php echo esc_html( ara_t( 'nf_text' ) ); ?></p><a href="<?php echo esc_url( ara_page_url( 'home' ) ); ?>" class="btn btn-solid mt-10"><?php echo esc_html( ara_t( 'nf_button' ) ); ?><?php echo ara_arrow(); // phpcs:ignore ?></a></section></main><?php
get_footer();
