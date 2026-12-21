<?php
/**
 * The coming soon page. Self-contained: own styles and local fonts, nothing is loaded from other servers,
 * no cookies are set (only the optional guest preview link sets one, for the invited person).
 *
 * @package ar-coming-soon
 * @var string        $lang       de|en
 * @var WP_Post|null  $arcs_legal Impressum or Datenschutz to show inside the page, or null
 */

defined( 'ABSPATH' ) || exit;

$arcs_legal = isset( $arcs_legal ) && $arcs_legal instanceof WP_Post ? $arcs_legal : null;

$arcs_o        = arcs_options();
$arcs_headline = $arcs_o[ 'headline_' . $lang ];
$arcs_text     = $arcs_o[ 'text_' . $lang ];
$arcs_tagline  = function_exists( 'ara_t' ) ? ara_t( 'tagline', $lang ) : 'Clarity - Decision - Ascent';
$arcs_mail     = function_exists( 'ara_link' ) ? ara_link( 'email' ) : 'office@ar-ascendancy.com';
$arcs_linkedin = function_exists( 'ara_link' ) ? ara_link( 'linkedin' ) : 'https://www.linkedin.com/in/alina-rogall-502749411/';
$arcs_imprint  = arcs_page( 'legal', $lang );
$arcs_privacy  = arcs_page( 'privacy', $lang );
$arcs_other    = 'en' === $lang ? 'de' : 'en';
$arcs_switch   = ( function_exists( 'pll_home_url' ) && function_exists( 'pll_languages_list' ) && in_array( $arcs_other, (array) pll_languages_list( array( 'fields' => 'slug' ) ), true ) ) ? pll_home_url( $arcs_other ) : '';
if ( $arcs_switch && $arcs_legal && function_exists( 'pll_get_post' ) ) {
	$arcs_tr     = pll_get_post( $arcs_legal->ID, $arcs_other );
	$arcs_switch = $arcs_tr ? get_permalink( $arcs_tr ) : $arcs_switch;
}
$arcs_home   = arcs_page( 'home', $lang );
$arcs_login  = $arcs_o['login'] ? arcs_login_url() : '';
$arcs_launch = arcs_launch_ts();
$arcs_left   = $arcs_launch ? $arcs_launch - time() : 0;
$arcs_nl       = ! $arcs_legal && $arcs_o['newsletter'] && arcs_newsletter_available() && function_exists( 'ara_t' );
$arcs_notice   = '';
if ( $arcs_nl && isset( $_GET['newsletter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
	$arcs_k = sanitize_key( wp_unslash( $_GET['newsletter'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	if ( in_array( $arcs_k, array( 'nl_ok', 'nl_known', 'nl_inactive', 'nl_invalid', 'nl_error' ), true ) ) {
		$arcs_notice = ara_t( $arcs_k, $lang );
	}
}
$arcs_c = array(
	'cream'     => arcs_color( 'cream', '#efe6df' ),
	'soft'      => arcs_color( 'cream-soft', '#f4ede7' ),
	'brown'     => arcs_color( 'brown', '#4a3434' ),
	'brownsoft' => arcs_color( 'brown-soft', '#6e5a5a' ),
	'gold'      => arcs_color( 'gold', '#d2b799' ),
	'line'      => arcs_color( 'gold-line', '#c9ad8c' ),
	'burgundy'  => arcs_color( 'burgundy', '#7c4242' ),
);
$arcs_f   = ARCS_URL . 'assets/fonts/';
$arcs_ver = '?ver=' . ARCS_VERSION;
?><!DOCTYPE html>
<html lang="<?php echo esc_attr( $lang ); ?>">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( ( $arcs_legal ? get_the_title( $arcs_legal ) : arcs_t( 'title', $lang ) ) . ' | ' . get_bloginfo( 'name' ) ); ?></title>
<meta name="description" content="<?php echo esc_attr( $arcs_text ); ?>">
<link rel="preload" href="<?php echo esc_url( $arcs_f . 'BodoniModa.woff2' . $arcs_ver ); ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?php echo esc_url( $arcs_f . 'Manrope.woff2' . $arcs_ver ); ?>" as="font" type="font/woff2" crossorigin>
<?php wp_site_icon(); ?>
<style>
@font-face{font-family:"Bodoni Moda";src:url("<?php echo esc_url( $arcs_f . 'BodoniModa.woff2' . $arcs_ver ); ?>") format("woff2");font-weight:400 900;font-display:swap}
@font-face{font-family:"Manrope";src:url("<?php echo esc_url( $arcs_f . 'Manrope.woff2' . $arcs_ver ); ?>") format("woff2");font-weight:200 800;font-display:swap}
@font-face{font-family:"Caviar Dreams";src:url("<?php echo esc_url( $arcs_f . 'CaviarDreams-Regular.woff2' . $arcs_ver ); ?>") format("woff2");font-weight:400;font-display:swap}
:root{--deep:<?php echo esc_attr( arcs_color( 'cream-deep', '#e7dcd3' ) ); ?>;--cream:<?php echo esc_attr( $arcs_c['cream'] ); ?>;--soft:<?php echo esc_attr( $arcs_c['soft'] ); ?>;--brown:<?php echo esc_attr( $arcs_c['brown'] ); ?>;--brown-soft:<?php echo esc_attr( $arcs_c['brownsoft'] ); ?>;--gold:<?php echo esc_attr( $arcs_c['gold'] ); ?>;--line:<?php echo esc_attr( $arcs_c['line'] ); ?>;--burgundy:<?php echo esc_attr( $arcs_c['burgundy'] ); ?>}
*,*::before,*::after{box-sizing:border-box}
html,body{margin:0;min-height:100%}
body{min-height:100vh;min-height:100svh;display:flex;flex-direction:column;background:var(--soft);color:var(--brown);font-family:"Manrope",system-ui,sans-serif;font-size:1rem;line-height:1.7;-webkit-font-smoothing:antialiased}
.cs{position:relative;flex:1;display:flex;flex-direction:column;margin:.75rem;border-radius:28px;background:var(--cream);padding:2.75rem 1.5rem 1.5rem;overflow:hidden}
.cs::before{content:"";position:absolute;inset:.9rem;border:1px solid color-mix(in srgb,var(--line) 55%,transparent);border-radius:20px;pointer-events:none}
.cs-main{position:relative;flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;max-width:40rem;margin:0 auto;width:100%;padding:1rem 0 2rem}
.cs-logo{display:flex;flex-direction:column;align-items:center}
.cs-logo img{display:block;height:9.5rem;width:auto}
.cs-tag{margin-top:-2px;font-family:"Caviar Dreams","Manrope",sans-serif;font-size:.62rem;letter-spacing:.24em;text-transform:uppercase;white-space:nowrap;color:var(--brown)}
.cs-label{display:inline-flex;align-items:center;gap:.9rem;margin-top:2.6rem;font-size:.7rem;font-weight:600;letter-spacing:.28em;text-transform:uppercase;color:var(--line)}
.cs-label::before,.cs-label::after{content:"";width:2.2rem;height:1px;background:var(--line)}
h1{margin:1.1rem 0 0;font-family:"Bodoni Moda",Georgia,serif;font-weight:400;font-size:clamp(2.1rem,7vw,3.6rem);line-height:1.08;letter-spacing:-.01em;text-wrap:balance}
.cs-text{margin:1.4rem auto 0;max-width:31rem;font-size:1.02rem;color:var(--brown-soft);text-wrap:pretty}
.cs-contact{display:flex;flex-wrap:wrap;justify-content:center;gap:.6rem 1.6rem;margin-top:2rem}
.cs a{color:inherit}
.cs-contact a{font-size:.98rem;text-decoration:underline;text-decoration-color:var(--line);text-underline-offset:5px;transition:color .3s}
.cs-contact a:hover,.cs-foot a:hover{color:var(--burgundy)}
.cs-nl{width:100%;max-width:31rem;margin-top:2.6rem;padding-top:2.2rem;border-top:1px solid color-mix(in srgb,var(--line) 60%,transparent);text-align:left}
.cs-nl h2{margin:0 0 1.2rem;font-family:"Bodoni Moda",Georgia,serif;font-weight:400;font-size:1.35rem;line-height:1.3;text-align:center}
.cs-grid{display:grid;gap:1rem}
@media (min-width:560px){.cs-grid{grid-template-columns:1fr 1fr}}
.cs-nl label.f{display:block;font-size:.66rem;font-weight:600;letter-spacing:.2em;text-transform:uppercase;color:var(--brown-soft)}
.cs-nl input[type=text],.cs-nl input[type=email]{width:100%;margin-top:.35rem;padding:.55rem 0;border:0;border-bottom:1px solid var(--line);background:transparent;color:var(--brown);font:inherit;font-size:1rem;border-radius:0}
.cs-nl input:focus-visible{outline:none;border-bottom-color:var(--brown)}
.cs-check{display:flex;gap:.7rem;align-items:flex-start;margin-top:1.2rem;font-size:.8rem;line-height:1.6;color:var(--brown-soft);cursor:pointer}
.cs-check input{margin-top:.25rem;accent-color:var(--brown)}
.cs-btn{display:inline-flex;align-items:center;justify-content:center;gap:.8rem;width:100%;margin-top:1.3rem;padding:.95rem 1.4rem;border:0;border-radius:999px;background:var(--brown);color:var(--cream);font:inherit;font-size:.72rem;font-weight:600;letter-spacing:.2em;text-transform:uppercase;cursor:pointer;transition:background-color .3s}
.cs-btn:hover{background:var(--burgundy)}
.cs-btn:disabled{opacity:.6}
.cs-small{margin:.8rem 0 0;font-size:.74rem;line-height:1.6;color:var(--brown-soft)}
.cs-status{min-height:1.6em;margin:.6rem 0 0;font-size:.88rem;text-align:center}
.cs-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.cs-foot{position:relative;display:flex;flex-wrap:wrap;justify-content:center;gap:.4rem 1.4rem;padding-top:1rem;font-size:.8rem;color:var(--brown-soft)}
.cs-foot a{text-decoration:none;transition:color .3s}
.cs-foot .lang{letter-spacing:.14em;text-transform:uppercase;font-weight:600;font-size:.72rem}
:focus-visible{outline:1px solid var(--brown);outline-offset:4px}
@media (min-width:768px){.cs{margin:1.25rem;border-radius:32px;padding:3.5rem 3rem 2rem}.cs::before{inset:1.25rem;border-radius:22px}.cs-logo img{height:11.5rem}.cs-tag{font-size:.7rem}}
.up{opacity:0;transform:translateY(14px);animation:up 1.1s cubic-bezier(.22,.61,.36,1) forwards}
.d1{animation-delay:.1s}.d2{animation-delay:.3s}.d3{animation-delay:.45s}.d4{animation-delay:.6s}.d5{animation-delay:.75s}.d6{animation-delay:.9s}
.cs-count{display:flex;flex-direction:column;align-items:center;margin-top:2.2rem}
.cs-count-l{font-size:.66rem;font-weight:600;letter-spacing:.26em;text-transform:uppercase;color:var(--line)}
.cs-units{display:flex;gap:.6rem;margin-top:.9rem}
.cs-unit{display:flex;flex-direction:column;align-items:center;min-width:4.2rem;padding:.8rem .4rem .7rem;border:1px solid color-mix(in srgb,var(--line) 60%,transparent);border-radius:16px;background:var(--soft)}
.cs-num{font-family:"Bodoni Moda",Georgia,serif;font-size:clamp(1.7rem,7vw,2.4rem);line-height:1;font-variant-numeric:lining-nums tabular-nums;color:var(--brown)}
.cs-unit small{margin-top:.45rem;font-size:.58rem;font-weight:600;letter-spacing:.16em;text-transform:uppercase;color:var(--brown-soft)}
@media (min-width:768px){.cs-units{gap:.9rem}.cs-unit{min-width:5.6rem;padding:1rem .6rem .85rem}}
.cs-main.is-legal{justify-content:flex-start;max-width:52rem}
.cs-top{display:flex;align-items:center;justify-content:space-between;width:100%;gap:1rem}
.cs-top img{display:block;height:4.2rem;width:auto}
.cs-back{display:inline-flex;align-items:center;gap:.5rem;font-size:.72rem;font-weight:600;letter-spacing:.2em;text-transform:uppercase;text-decoration:none;color:var(--brown-soft);transition:color .3s}
.cs-back:hover{color:var(--burgundy)}
<?php
if ( $arcs_legal ) {
	echo file_get_contents( ARCS_DIR . '/assets/legal.css' ); // phpcs:ignore -- the plugin's own static CSS
}
?>
@keyframes up{to{opacity:1;transform:none}}
@media (prefers-reduced-motion:reduce){.up{opacity:1;transform:none;animation:none}}
</style>
</head>
<body>
<div class="cs">
<?php if ( $arcs_legal ) : ?>
	<main class="cs-main is-legal" lang="<?php echo esc_attr( $lang ); ?>">
		<div class="cs-top">
			<a href="<?php echo esc_url( $arcs_home ); ?>" aria-label="<?php echo esc_attr( arcs_t( 'title', $lang ) ); ?>"><img src="<?php echo esc_url( ARCS_URL . 'assets/logo.png' . $arcs_ver ); ?>" width="624" height="624" alt="A.R. ASCENDANCY"></a>
			<a class="cs-back" href="<?php echo esc_url( $arcs_home ); ?>"><span aria-hidden="true">←</span> <?php echo esc_html( arcs_t( 'back', $lang ) ); ?></a>
		</div>
		<?php
		$GLOBALS['post'] = $arcs_legal; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $arcs_legal );
		echo apply_filters( 'the_content', $arcs_legal->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput -- the page's own content
		wp_reset_postdata();
		?>
	</main>
<?php else : ?>
	<main class="cs-main">
		<div class="cs-logo up d1">
			<img src="<?php echo esc_url( ARCS_URL . 'assets/logo.png' . $arcs_ver ); ?>" width="624" height="624" alt="A.R. ASCENDANCY">
			<span class="cs-tag"><?php echo esc_html( $arcs_tagline ); ?></span>
		</div>
		<p class="cs-label up d2"><?php echo esc_html( arcs_t( 'label', $lang ) ); ?></p>
		<h1 class="up d3"><?php echo esc_html( $arcs_headline ); ?></h1>
		<?php if ( '' !== trim( $arcs_text ) ) : ?>
			<p class="cs-text up d4"><?php echo nl2br( esc_html( $arcs_text ) ); // phpcs:ignore ?></p>
		<?php endif; ?>
		<?php if ( $arcs_left > 0 ) : ?>
			<?php
			$arcs_units = arcs_t( 'units', $lang );
			$arcs_vals  = array( floor( $arcs_left / 86400 ), floor( $arcs_left % 86400 / 3600 ), floor( $arcs_left % 3600 / 60 ), $arcs_left % 60 );
			?>
			<div class="cs-count up d4" data-end="<?php echo esc_attr( $arcs_launch * 1000 ); ?>" data-reload="<?php echo $arcs_o['auto_off'] ? '1' : ''; ?>" role="timer" aria-label="<?php echo esc_attr( arcs_t( 'count', $lang ) . ' ' . wp_date( 'j.n.Y, H:i', $arcs_launch ) ); ?>">
				<span class="cs-count-l"><?php echo esc_html( arcs_t( 'count', $lang ) ); ?></span>
				<div class="cs-units" aria-hidden="true">
					<?php foreach ( $arcs_units as $arcs_i => $arcs_u ) : ?>
						<span class="cs-unit"><span class="cs-num"><?php echo esc_html( str_pad( (string) $arcs_vals[ $arcs_i ], 2, '0', STR_PAD_LEFT ) ); ?></span><small><?php echo esc_html( $arcs_u ); ?></small></span>
					<?php endforeach; ?>
				</div>
			</div>
			<script>
			(function(){var c=document.querySelector(".cs-count");if(!c)return;var end=+c.getAttribute("data-end"),n=c.querySelectorAll(".cs-num"),done=false;
			function p(v){return(v<10?"0":"")+v}
			function tick(){var s=Math.max(0,Math.floor((end-Date.now())/1000));n[0].textContent=p(Math.floor(s/86400));n[1].textContent=p(Math.floor(s%86400/3600));n[2].textContent=p(Math.floor(s%3600/60));n[3].textContent=p(s%60);
			if(!s&&!done){done=true;if(c.getAttribute("data-reload"))setTimeout(function(){location.reload()},3000);return}if(s)setTimeout(tick,1000-Date.now()%1000)}tick()})();
			</script>
		<?php endif; ?>
		<div class="cs-contact up d5">
			<?php if ( $arcs_mail ) : ?><a href="mailto:<?php echo esc_attr( $arcs_mail ); ?>"><?php echo esc_html( $arcs_mail ); ?></a><?php endif; ?>
			<?php if ( $arcs_linkedin ) : ?><a href="<?php echo esc_url( $arcs_linkedin ); ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a><?php endif; ?>
		</div>
		<?php if ( $arcs_nl ) : ?>
			<form id="newsletter" class="cs-nl up d6" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-error="<?php echo esc_attr( ara_t( 'nl_error', $lang ) ); ?>">
				<h2><?php echo esc_html( arcs_t( 'nl_title', $lang ) ); ?></h2>
				<div class="cs-grid">
					<div><label class="f" for="cs-name"><?php echo esc_html( ara_t( 'nl_name', $lang ) ); ?></label><input id="cs-name" name="fname" type="text" autocomplete="given-name" placeholder="<?php echo esc_attr( ara_t( 'nl_name_ph', $lang ) ); ?>" required></div>
					<div><label class="f" for="cs-mail"><?php echo esc_html( ara_t( 'nl_mail', $lang ) ); ?></label><input id="cs-mail" name="email" type="email" autocomplete="email" placeholder="<?php echo esc_attr( ara_t( 'nl_mail_ph', $lang ) ); ?>" required></div>
				</div>
				<label class="cs-check" for="cs-consent"><input id="cs-consent" name="consent" value="1" type="checkbox" required><span><?php echo esc_html( ara_t( 'nl_consent_a', $lang ) ); ?> <a href="<?php echo esc_url( $arcs_privacy ? $arcs_privacy : '#' ); ?>"><?php echo esc_html( ara_t( 'nl_policy', $lang ) ); ?></a><?php echo esc_html( ara_t( 'nl_consent_b', $lang ) ); ?></span></label>
				<input type="hidden" name="action" value="ara_newsletter">
				<input type="hidden" name="lang" value="<?php echo esc_attr( $lang ); ?>">
				<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'ara_newsletter' ) ); ?>">
				<div class="cs-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off" value=""></div>
				<button type="submit" class="cs-btn"><?php echo esc_html( ara_t( 'nl_button', $lang ) ); ?> <span aria-hidden="true">→</span></button>
				<p class="cs-small"><?php echo esc_html( ara_t( 'nl_optin', $lang ) ); ?></p>
				<p class="cs-status" role="status" aria-live="polite"><?php echo esc_html( $arcs_notice ); ?></p>
			</form>
			<script>
			(function(){var f=document.getElementById("newsletter");if(!f||!window.fetch||!window.FormData)return;var s=f.querySelector("[role=status]"),b=f.querySelector("button");
			f.addEventListener("submit",function(e){e.preventDefault();b.disabled=true;
			fetch(f.getAttribute("action"),{method:"POST",body:new FormData(f),credentials:"same-origin",headers:{"X-Requested-With":"XMLHttpRequest"}})
			.then(function(r){return r.json()}).then(function(r){s.textContent=r.message;if(r.ok)f.reset()})
			.catch(function(){s.textContent=f.getAttribute("data-error")||""}).then(function(){b.disabled=false})})})();
			</script>
		<?php endif; ?>
	</main>
<?php endif; ?>
	<footer class="cs-foot">
		<?php if ( $arcs_imprint ) : ?><a href="<?php echo esc_url( $arcs_imprint ); ?>"><?php echo esc_html( arcs_t( 'imprint', $lang ) ); ?></a><?php endif; ?>
		<?php if ( $arcs_privacy ) : ?><a href="<?php echo esc_url( $arcs_privacy ); ?>"><?php echo esc_html( arcs_t( 'privacy', $lang ) ); ?></a><?php endif; ?>
		<?php if ( $arcs_login ) : ?><a href="<?php echo esc_url( $arcs_login ); ?>" rel="nofollow"><?php echo esc_html( arcs_t( 'login', $lang ) ); ?></a><?php endif; ?>
		<?php if ( $arcs_switch ) : ?><a class="lang" href="<?php echo esc_url( $arcs_switch ); ?>" hreflang="<?php echo esc_attr( $arcs_other ); ?>" lang="<?php echo esc_attr( $arcs_other ); ?>"><?php echo esc_html( strtoupper( $arcs_other ) ); ?></a><?php endif; ?>
	</footer>
</div>
</body>
</html>
