<?php
/**
 * The pages are made of ordinary core blocks (paragraph, heading, list, image, button, group, details),
 * so everything can be edited in the block editor. Each block carries the design's CSS classes, and,
 * in the block attribute "ara", what a core block cannot store by itself:
 *
 *   ara.tag    the element the design uses (e.g. a paragraph that is a <span>, an image in a <div>),
 *              "unwrap" = no wrapper at all
 *   ara.attrs  further attributes (aria-*, data-*, style for reveal delays, lang, id …)
 *   ara.img    attributes of the <img> inside an image block
 *   ara.arrow  the fine arrow after a button's label
 *
 * On the site, these filters turn every block back into the design's exact markup (WordPress's own
 * wrapper classes removed), so the design's CSS and motion apply unchanged.
 * The FAQ and the "binding for all offers" box are core "details" blocks in the editor and are rebuilt
 * into the design's accordion here.
 */

defined( 'ABSPATH' ) || exit;

/** Classes WordPress adds that the design does not use. */
function ara_strip_wp_classes( $classes ) {
	$keep = array();
	foreach ( preg_split( '/\s+/', trim( (string) $classes ) ) as $c ) {
		if ( '' === $c ) {
			continue;
		}
		if ( preg_match( '/^(wp-block-[a-z0-9-]+|is-layout-[a-z-]+|wp-container-[a-z0-9-]+|size-[a-z0-9-]+|ara-faq|wp-element-button)$/', $c ) ) {
			continue;
		}
		$keep[] = $c;
	}
	return implode( ' ', array_unique( $keep ) );
}

/** Set the design's attributes on the first tag of an HTML string. */
function ara_apply_attrs( $html, $attrs, $strip = true ) {
	$p = new WP_HTML_Tag_Processor( $html );
	if ( ! $p->next_tag() ) {
		return $html;
	}
	if ( $strip ) {
		$cls = ara_strip_wp_classes( (string) $p->get_attribute( 'class' ) );
		if ( '' === $cls ) {
			$p->remove_attribute( 'class' );
		} else {
			$p->set_attribute( 'class', $cls );
		}
	}
	foreach ( (array) $attrs as $k => $v ) {
		if ( ! preg_match( '/^[a-zA-Z_:][a-zA-Z0-9_.:-]*$/', $k ) ) {
			continue;
		}
		if ( 'class' === $k ) {
			$p->set_attribute( 'class', trim( $p->get_attribute( 'class' ) . ' ' . $v ) );
		} elseif ( 'style' === $k ) {
			$cur = (string) $p->get_attribute( 'style' );
			$p->set_attribute( 'style', $cur ? rtrim( $v, ';' ) . ';' . $cur : $v );
		} elseif ( true === $v || '' === $v ) {
			$p->set_attribute( $k, true );
		} else {
			$p->set_attribute( $k, (string) $v );
		}
	}
	return $p->get_updated_html();
}

/** Rename the outermost element of an HTML string (block markup: one root element). */
function ara_rename_root( $html, $tag ) {
	$html = trim( $html );
	if ( ! preg_match( '/^<([a-zA-Z0-9]+)/', $html, $m ) ) {
		return $html;
	}
	$old  = $m[1];
	$html = '<' . $tag . substr( $html, strlen( $old ) + 1 );
	$end  = '</' . $old . '>';
	if ( substr( $html, -strlen( $end ) ) === $end ) {
		$html = substr( $html, 0, -strlen( $end ) ) . '</' . $tag . '>';
	}
	return $html;
}

/** The inner HTML of the outermost element. */
function ara_inner( $html ) {
	$html = trim( $html );
	$a    = strpos( $html, '>' );
	$b    = strrpos( $html, '</' );
	return ( false === $a || false === $b || $b < $a ) ? '' : substr( $html, $a + 1, $b - $a - 1 );
}

add_filter( 'render_block', 'ara_render_block', 1000, 2 );
function ara_render_block( $html, $block ) {
	if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $html;
	}
	$name  = $block['blockName'] ?? '';
	$attrs = $block['attrs'] ?? array();
	$ara   = isset( $attrs['ara'] ) && is_array( $attrs['ara'] ) ? $attrs['ara'] : array();
	$cls   = $attrs['className'] ?? '';

	if ( 'core/group' === $name && preg_match( '/(^|\s)ara-faq(\s|$)/', $cls ) ) {
		return ara_render_faq( $block, $ara );
	}
	if ( 'core/details' === $name && preg_match( '/(^|\s)ara-bind(\s|$)/', $cls ) ) {
		return ara_render_bind( $block );
	}
	if ( 'core/image' === $name && ( $ara || $cls ) ) {
		return ara_render_image( $html, $ara, (int) ( $attrs['id'] ?? 0 ) );
	}
	if ( 'core/button' === $name && ( $ara || $cls ) ) {
		return ara_render_button( $html, $block, $ara );
	}
	if ( 'core/buttons' === $name && ( $ara || $cls ) ) {
		if ( 'unwrap' === ( $ara['tag'] ?? '' ) ) {
			return trim( ara_inner( $html ) );
		}
	}
	if ( ( 'core/paragraph' === $name || 'core/heading' === $name ) && $cls ) {
		$html = ara_text_structure( $html, $cls );
	}
	// any other block that belongs to the design: design markup, no WordPress wrapper classes
	if ( ( $ara || $cls || in_array( $name, array( 'core/group', 'core/paragraph', 'core/heading', 'core/list' ), true ) ) && '' !== trim( $html ) && 'core/html' !== $name ) {
		$html = ara_apply_attrs( trim( $html ), $ara['attrs'] ?? array() );
		if ( ! empty( $ara['tag'] ) && 'unwrap' !== $ara['tag'] ) {
			$html = ara_rename_root( $html, $ara['tag'] );
		}
	}
	return $html;
}

/** core/image → <figure|div class=…><img …></figure|div>, or the bare <img>. */
function ara_render_image( $html, $ara, $id = 0 ) {
	if ( ! preg_match( '/<img\b[^>]*>/', $html, $m ) ) {
		return $html;
	}
	$img   = $m[0];
	$extra = $ara['img'] ?? array();
	if ( ! empty( $extra ) ) {
		$p = new WP_HTML_Tag_Processor( $img );
		$p->next_tag();
		foreach ( $extra as $k => $v ) {
			if ( 'class' === $k ) {
				$p->set_attribute( 'class', trim( $v . ' ' . $p->get_attribute( 'class' ) ) );
			} else {
				$p->set_attribute( $k, (string) $v );
			}
		}
		$img = $p->get_updated_html();
	}
	// a separate crop for phones, only while the block still shows the photo it was made for
	if ( ! empty( $ara['phone'] ) && ! empty( $ara['phoneMedia'] ) && $id && (int) ( $ara['phoneFor'] ?? 0 ) === $id ) {
		$phone = wp_get_attachment_image_url( (int) $ara['phone'], 'full' );
		if ( $phone ) {
			$img = '<picture><source media="' . esc_attr( $ara['phoneMedia'] ) . '" srcset="' . esc_url( $phone ) . '"/>' . $img . '</picture>';
		}
	}
	$tag = $ara['tag'] ?? '';
	if ( 'unwrap' === $tag ) {
		return $img;
	}
	// the holder: the figure WordPress wrote, with the design's classes and attributes, holding only the picture
	preg_match( '/^\s*<figure\b[^>]*>/', $html, $f );
	$open = $f ? $f[0] : '<figure>';
	$out  = ara_apply_attrs( $open . $img . '</figure>', $ara['attrs'] ?? array() );
	if ( $tag && 'figure' !== $tag ) {
		$out = ara_rename_root( $out, $tag );
	}
	return $out;
}

/** core/button → the design's <a class="btn …">Label <svg/></a> (no WordPress wrappers). */
function ara_render_button( $html, $block, $ara ) {
	if ( ! preg_match( '/<a\b[^>]*>(.*?)<\/a>/s', $html, $m ) ) {
		return $html;
	}
	$label = $m[1];
	$p     = new WP_HTML_Tag_Processor( $m[0] );
	$p->next_tag();
	$keep = array();
	foreach ( preg_split( '/\s+/', (string) $p->get_attribute( 'class' ) ) as $c ) {
		if ( preg_match( '/^has-/', $c ) ) {
			$keep[] = $c; // colours chosen in the editor
		}
	}
	$classes = trim( ( $block['attrs']['className'] ?? '' ) . ' ' . implode( ' ', $keep ) );
	$p->set_attribute( 'class', $classes );
	foreach ( (array) ( $ara['attrs'] ?? array() ) as $k => $v ) {
		$p->set_attribute( $k, (string) $v );
	}
	$open = preg_replace( '/>.*$/s', '>', $p->get_updated_html() );
	// move href first, like the design (attribute order does not matter to browsers; kept for tidiness)
	return $open . $label . ( ! empty( $ara['arrow'] ) ? ara_arrow() : '' ) . '</a>';
}

/** FAQ: core/details blocks → the design's accordion (components/Faq.tsx); the first one open. */
function ara_render_faq( $block, $ara ) {
	static $n = 0;
	$out = '';
	foreach ( $block['innerBlocks'] as $i => $d ) {
		if ( 'core/details' !== $d['blockName'] ) {
			continue;
		}
		$id      = 'faq-' . ( $n++ );
		$open    = ! empty( $d['attrs']['showContent'] );
		$q       = $d['attrs']['summary'] ?? '';
		$qclass  = $d['attrs']['ara']['attrs']['qclass'] ?? 'display-sm text-[1.2rem] md:text-[1.4rem]';
		$answer  = '';
		foreach ( $d['innerBlocks'] as $ib ) {
			$answer .= render_block( $ib );
		}
		$out .= sprintf(
			'<div class="faq-item" data-open="%1$s"><h3><button type="button" class="faq-btn" aria-expanded="%1$s" aria-controls="%2$s-panel" id="%2$s-btn"><span class="%3$s">%4$s</span><span class="faq-icon" aria-hidden="true"></span></button></h3><div id="%2$s-panel" role="region" aria-labelledby="%2$s-btn" class="faq-panel"><div>%5$s</div></div></div>',
			$open ? 'true' : 'false',
			$id,
			esc_attr( $qclass ),
			wp_kses_post( $q ),
			$answer
		);
	}
	$cls   = ara_strip_wp_classes( $block['attrs']['className'] ?? '' );
	$attrs = $ara['attrs'] ?? array();
	return ara_apply_attrs( '<div' . ( $cls ? ' class="' . esc_attr( $cls ) . '"' : '' ) . '>' . $out . '</div>', $attrs, false );
}

/** "Binding for all offers" box: a details block → the design's foldable box (components/BindingBox.tsx). */
function ara_render_bind( $block ) {
	static $n = 0;
	$id    = $n++ ? 'verbindlich-panel-' . $n : 'verbindlich-panel';
	$title = $block['attrs']['summary'] ?? '';
	$body  = '';
	foreach ( $block['innerBlocks'] as $ib ) {
		$body .= render_block( $ib );
	}
	return sprintf(
		'<div class="bind-box"><h4><button type="button" class="bind-btn" aria-expanded="false" aria-controls="%1$s"><span class="bind-title">%2$s</span><span class="faq-icon" aria-hidden="true"></span></button></h4><div id="%1$s" class="fold" data-open="false" role="region" aria-label="%3$s"><div><div class="pb-1 pt-5">%4$s</div></div></div></div>',
		esc_attr( $id ),
		wp_kses_post( $title ),
		esc_attr( wp_strip_all_tags( $title ) ),
		$body
	);
}

/** Calendly: every button or link to "#calendly" goes to the link set in the Customizer. */
add_filter(
	'the_content',
	function ( $content ) {
		if ( false === strpos( $content, '#calendly' ) ) {
			return $content;
		}
		return str_replace( array( 'href="#calendly"', "href='#calendly'" ), 'href="' . esc_url( ara_link( 'calendly' ) ) . '"', $content );
	},
	20
);

/** Newsletter form block (server-rendered, the form of components/Newsletter.tsx). */
add_action(
	'init',
	function () {
		register_block_type(
			'ara/newsletter',
			array(
				'api_version'     => 3,
				'title'           => 'Newsletter-Formular',
				'category'        => 'widgets',
				'icon'            => 'email',
				'render_callback' => function () {
					return ara_newsletter_form();
				},
				'supports'        => array( 'html' => false ),
			)
		);
	}
);

/** WordPress 7 adds "wp-block-paragraph" after the general block filter; design paragraphs do without it. */
add_filter(
	'render_block_core/paragraph',
	function ( $html, $block ) {
		if ( is_admin() || '' === trim( $html ) ) {
			return $html;
		}
		return ara_apply_attrs( $html, array() );
	},
	1000,
	2
);


/*
 * Line structure of design texts.
 *
 * In the editor these texts are plain: a line break is Shift+Enter (<br>) and the
 * gold separator is a plain "•". Here the design markup is rebuilt from that:
 * each line gets its wrapper span (masked line animation, nowrap lines …) and
 * each "•" its gold span. Older content that still holds the wrapper spans is
 * read the same way, so a half-edited structure cannot break the layout.
 */

/** Classes whose lines are wrapped: "class [class …]" (all required) => array( open, close, separator ). */
function ara_line_classes() {
	return array(
		'lines'           => array( '<span class="line "><span>', '</span></span>', '' ),
		'about-h1'        => array( '<span>', '</span>', ' ' ),
		'ab2-byline'      => array( '<span>', '</span>', '' ),
		'pill-note is-two' => array( '<span>', '</span>', ' ' ),
		'gold-line-title' => array( '<span>', '</span>', '' ),
		'mr-flow'         => array( '<span>', '</span>', '' ),
		'about-say is-pair' => array( '<span>', '</span>', ' ' ),
		'legal-lines'     => array( '<span>', '</span>', '' ),
	);
}

function ara_text_structure( $html, $cls ) {
	$classes = preg_split( '/\s+/', trim( $cls ) );
	$rule    = null;
	foreach ( ara_line_classes() as $c => $r ) {
		if ( ! array_diff( explode( ' ', $c ), $classes ) ) {
			$rule = $r;
			break;
		}
	}
	if ( false !== strpos( $html, '•' ) && false === strpos( $html, 'text-gold-line">•' ) ) {
		$html = str_replace( '•', '<span class="mx-1 text-gold-line">•</span>', $html );
	}
	if ( ! $rule ) {
		return $html;
	}
	$html  = trim( $html );
	$inner = ara_inner( $html );
	$open  = substr( $html, 0, strpos( $html, '>' ) + 1 );
	$close = substr( $html, strrpos( $html, '</' ) );
	$lines = ara_split_lines( $inner );
	if ( ! $lines ) {
		return $html;
	}
	$out = array();
	foreach ( $lines as $line ) {
		if ( null !== $line['wrap'] && '<span>' === $rule[0] ) {
			$out[] = $line['wrap'] . $line['html'] . '</span>'; // keeps e.g. <span lang="en">
		} else {
			$out[] = $rule[0] . $line['html'] . $rule[1];
		}
	}
	return $open . implode( $rule[2], $out ) . $close;
}

/**
 * Split inline HTML into lines: at <br>, and around old wrapper spans
 * (span.line, span.block, or a plain/lang-only span at the top level).
 * Returns list of array( 'html' => inner HTML, 'wrap' => original span open tag or null ).
 */
function ara_split_lines( $inner ) {
	if ( ! class_exists( 'DOMDocument' ) ) {
		return array_map(
			function ( $l ) {
				return array( 'html' => trim( $l ), 'wrap' => null );
			},
			array_filter( preg_split( '/<br\s*\/?>/i', $inner ), 'strlen' )
		);
	}
	$doc  = new DOMDocument();
	$prev = libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8"?><div id="ara-root">' . $inner . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
	libxml_clear_errors();
	libxml_use_internal_errors( $prev );
	$root = $doc->getElementById( 'ara-root' );
	if ( ! $root ) {
		return array();
	}
	$lines = array();
	$cur   = '';
	$flush = function () use ( &$lines, &$cur ) {
		$t = trim( preg_replace( '/^(\s|&nbsp;)+|(\s|&nbsp;)+$/u', '', $cur ) );
		if ( '' !== $t ) {
			$lines[] = array( 'html' => $t, 'wrap' => null );
		}
		$cur = '';
	};
	// A plain or lang span counts as a line of its own only when nothing but such spans stands between two
	// line breaks. Text typed next to it ("<span lang=en>at its highest level</span> today") stays on its line.
	$nodes = iterator_to_array( $root->childNodes );
	$inline = array();
	$seg    = array();
	$close  = function () use ( &$seg, &$inline ) {
		$mixed = false;
		foreach ( $seg as $n ) {
			if ( XML_TEXT_NODE === $n->nodeType ? '' !== trim( str_replace( "\xc2\xa0", ' ', $n->nodeValue ) ) : 'span' !== strtolower( $n->nodeName ) ) {
				$mixed = true;
			}
		}
		if ( $mixed ) {
			foreach ( $seg as $n ) {
				$inline[] = $n;
			}
		}
		$seg = array();
	};
	foreach ( $nodes as $node ) {
		if ( XML_ELEMENT_NODE === $node->nodeType && 'br' === strtolower( $node->nodeName ) ) {
			$close();
		} else {
			$seg[] = $node;
		}
	}
	$close();
	foreach ( $nodes as $node ) {
		if ( XML_ELEMENT_NODE === $node->nodeType && 'br' === strtolower( $node->nodeName ) ) {
			$flush();
			continue;
		}
		if ( XML_ELEMENT_NODE === $node->nodeType && 'span' === strtolower( $node->nodeName ) && ( ! in_array( $node, $inline, true ) || preg_match( '/(^|\s)(line|block)(\s|$)/', (string) $node->getAttribute( 'class' ) ) ) ) {
			$class  = trim( $node->getAttribute( 'class' ) );
			$lang   = $node->getAttribute( 'lang' );
			$others = 0;
			foreach ( $node->attributes as $a ) {
				if ( ! in_array( $a->name, array( 'class', 'lang' ), true ) ) {
					++$others;
				}
			}
			$is_line = preg_match( '/(^|\s)(line|block)(\s|$)/', $class );
			if ( ! $others && ( $is_line || '' === $class ) ) {
				$flush();
				$content = $node;
				// span.line > span: the inner plain span is part of the old wrapper
				if ( $is_line && 1 === $node->childNodes->length && 'span' === strtolower( (string) $node->firstChild->nodeName ) && ! $node->firstChild->hasAttributes() ) {
					$content = $node->firstChild;
				}
				$html = '';
				foreach ( $content->childNodes as $c ) {
					$html .= $doc->saveHTML( $c );
				}
				foreach ( ara_split_lines( $html ) as $l ) {
					if ( ! $is_line && $lang ) {
						$l['wrap'] = '<span lang="' . esc_attr( $lang ) . '">';
					}
					$lines[] = $l;
				}
				continue;
			}
		}
		$cur .= $doc->saveHTML( $node );
	}
	$flush();
	return $lines;
}
