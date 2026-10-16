<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class wpReplai_HtmlConverter {

	private bool $strip_images = true;

	public function convert( string $html ): string {
		if ( '' === trim( $html ) ) {
			return '';
		}

		// Remove all HTML comments before parsing — covers Gutenberg block
		// delimiters (<!-- wp:... -->), conditional comments, and debug output.
		$html = (string) preg_replace( '/<!--[\s\S]*?-->/u', '', $html );

		$prev = libxml_use_internal_errors( true );

		$dom = new DOMDocument( '1.0', 'UTF-8' );
		$dom->loadHTML(
			'<?xml encoding="utf-8">' . $html,
			LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
		);

		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$output = '';
		foreach ( $dom->childNodes as $node ) {
			$output .= $this->convert_node( $node );
		}

		$output = preg_replace( '/\n{3,}/', "\n\n", $output );

		return trim( $output ) . "\n";
	}

	private function convert_node( DOMNode $node ): string {
		if ( XML_TEXT_NODE === $node->nodeType ) {
			return $node->nodeValue;
		}

		if ( XML_ELEMENT_NODE !== $node->nodeType ) {
			return '';
		}

		$tag      = strtolower( $node->nodeName );
		$children = $this->convert_children( $node );

		switch ( $tag ) {
			case 'h1': return "\n# "      . $this->heading_text( $node ) . "\n\n";
			case 'h2': return "\n## "     . $this->heading_text( $node ) . "\n\n";
			case 'h3': return "\n### "    . $this->heading_text( $node ) . "\n\n";
			case 'h4': return "\n#### "   . $this->heading_text( $node ) . "\n\n";
			case 'h5': return "\n##### "  . $this->heading_text( $node ) . "\n\n";
			case 'h6': return "\n###### " . $this->heading_text( $node ) . "\n\n";

			case 'p':
				return "\n" . trim( $children ) . "\n\n";

			case 'br':
				return "  \n";

			case 'blockquote':
				$lines = explode( "\n", trim( $children ) );
				$quoted = implode( "\n", array_map( function ( $l ) {
					return '> ' . $l;
				}, $lines ) );
				return "\n" . $quoted . "\n\n";

			case 'pre':
				$lang = '';
				if ( $node->hasAttribute( 'class' ) ) {
					preg_match( '/language-(\S+)/', $node->getAttribute( 'class' ), $m );
					$lang = $m[1] ?? '';
				}
				return "\n```" . $lang . "\n" . $node->textContent . "\n```\n\n";

			case 'code':
				$parent = $node->parentNode;
				if ( $parent && 'pre' === strtolower( $parent->nodeName ) ) {
					return $node->textContent;
				}
				return '`' . $node->textContent . '`';

			case 'ul':
				return "\n" . $this->convert_list( $node, false ) . "\n";

			case 'ol':
				return "\n" . $this->convert_list( $node, true ) . "\n";

			case 'li':
				return '- ' . trim( $children ) . "\n";

			case 'strong':
			case 'b':
				$text = trim( $children );
				return $text ? '**' . $text . '**' : '';

			case 'em':
			case 'i':
				$text = trim( $children );
				return $text ? '*' . $text . '*' : '';

			case 's':
			case 'del':
			case 'strike':
				$text = trim( $children );
				return $text ? '~~' . $text . '~~' : '';

			case 'a':
				$href  = $node->getAttribute( 'href' );
				$title = $node->getAttribute( 'title' );
				$label = trim( $children ) ?: $href;
				if ( $title ) {
					return '[' . $label . '](' . $href . ' "' . addslashes( $title ) . '")';
				}
				return '[' . $label . '](' . $href . ')';

			case 'img':
				if ( $this->strip_images ) {
					return '';
				}
				$src   = $node->getAttribute( 'src' );
				$alt   = $node->getAttribute( 'alt' );
				$title = $node->getAttribute( 'title' );
				if ( $title ) {
					return '![' . $alt . '](' . $src . ' "' . addslashes( $title ) . '")';
				}
				return '![' . $alt . '](' . $src . ')';

			case 'table':
				return $this->convert_table( $node );

			case 'hr':
				return "\n---\n\n";

			case 'script':
			case 'style':
			case 'noscript':
			case 'iframe':
			case 'form':
			case 'input':
			case 'button':
			case 'select':
			case 'textarea':
			case 'meta':
			case 'link':
			case 'head':
				return '';

			default:
				return $children;
		}
	}

	private function heading_text( DOMNode $node ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', $node->textContent ) );
	}

	private function convert_children( DOMNode $node ): string {
		$out = '';
		foreach ( $node->childNodes as $child ) {
			$out .= $this->convert_node( $child );
		}
		return $out;
	}

	private function convert_list( DOMNode $node, bool $ordered ): string {
		$out     = '';
		$counter = 1;

		foreach ( $node->childNodes as $child ) {
			if ( XML_ELEMENT_NODE !== $child->nodeType ) {
				continue;
			}
			if ( 'li' !== strtolower( $child->nodeName ) ) {
				continue;
			}

			$content = trim( $this->convert_children( $child ) );

			if ( $ordered ) {
				$out .= $counter . '. ' . $content . "\n";
				$counter++;
			} else {
				$out .= '- ' . $content . "\n";
			}
		}

		return $out;
	}

	private function convert_table( DOMNode $node ): string {
		$rows = [];

		foreach ( $node->childNodes as $child ) {
			$tag = strtolower( $child->nodeName );

			if ( 'thead' === $tag ) {
				foreach ( $child->childNodes as $row ) {
					if ( 'tr' === strtolower( $row->nodeName ) ) {
						$rows[] = [ 'cells' => $this->extract_table_row( $row ), 'header' => true ];
					}
				}
			} elseif ( 'tbody' === $tag ) {
				foreach ( $child->childNodes as $row ) {
					if ( 'tr' === strtolower( $row->nodeName ) ) {
						$rows[] = [ 'cells' => $this->extract_table_row( $row ), 'header' => false ];
					}
				}
			} elseif ( 'tr' === $tag ) {
				$rows[] = [ 'cells' => $this->extract_table_row( $child ), 'header' => false ];
			}
		}

		if ( empty( $rows ) ) {
			return '';
		}

		$out           = "\n";
		$separator_added = false;

		foreach ( $rows as $i => $row ) {
			$out .= '| ' . implode( ' | ', $row['cells'] ) . " |\n";

			if ( ! $separator_added && ( $i === 0 || $row['header'] ) ) {
				$sep  = array_fill( 0, count( $row['cells'] ), '---' );
				$out .= '| ' . implode( ' | ', $sep ) . " |\n";
				$separator_added = true;
			}
		}

		return $out . "\n";
	}

	private function extract_table_row( DOMNode $row ): array {
		$cells = [];
		foreach ( $row->childNodes as $cell ) {
			$tag = strtolower( $cell->nodeName );
			if ( 'td' === $tag || 'th' === $tag ) {
				$cells[] = trim( $this->convert_children( $cell ) );
			}
		}
		return $cells;
	}
}
