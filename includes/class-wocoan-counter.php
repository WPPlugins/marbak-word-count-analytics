<?php
/**
 * Counter class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles word counting logic.
 */
class WOCOAN_Counter {

	/**
	 * Settings instance.
	 *
	 * @var WOCOAN_Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param WOCOAN_Settings $settings Settings instance.
	 */
	public function __construct( $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Count words for a post ID.
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	public function count_post_words( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post || ! $post instanceof WP_Post ) {
			return 0;
		}

		$text = $this->get_post_text_source( $post );

		return $this->count_text_words( $text );
	}

	/**
	 * Build the text source used for counting.
	 *
	 * @param WP_Post $post Post object.
	 * @return string
	 */
	protected function get_post_text_source( $post ) {
		$settings = $this->settings->get_settings();
		$content  = (string) $post->post_content;

		if ( ! empty( $settings['include_excerpt'] ) && ! empty( $post->post_excerpt ) ) {
			$content .= ' ' . $post->post_excerpt;
		}

		return $this->prepare_content( $content );
	}

	/**
	 * Normalize content before counting.
	 *
	 * @param string $content Raw content.
	 * @return string
	 */
	protected function prepare_content( $content ) {
		$settings = $this->settings->get_settings();
		$content  = (string) $content;

		if ( ! empty( $settings['strip_shortcodes'] ) ) {
			$content = strip_shortcodes( $content );
		}

		$content = wp_strip_all_tags( $content, true );
		$content = html_entity_decode( $content, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$content = preg_replace( '/[\r\n\t]+/u', ' ', $content );
		$content = preg_replace( '/\s+/u', ' ', $content );

		return trim( $content );
	}

	/**
	 * Count words in plain text.
	 *
	 * @param string $text Prepared plain text.
	 * @return int
	 */
	public function count_text_words( $text ) {
		$text = trim( (string) $text );

		if ( '' === $text ) {
			return 0;
		}

		$parts = preg_split( '/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY );

		return is_array( $parts ) ? count( $parts ) : 0;
	}
}