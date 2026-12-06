<?php
/**
 * Sniff: comment line length.
 *
 * @package feed-block
 */

namespace FeedBlock\Sniffs\Commenting;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Sniffs\Sniff;

/**
 * Warns about full-line comments longer than the line limit, like ESLint's
 * max-len `comments` option with a tabWidth of 0. Tabs aren't counted, since
 * their width is up to the editor. Lines with URLs or phpcs directives are
 * skipped.
 */
class CommentLineLengthSniff implements Sniff {

	/**
	 * Maximum comment line length, not counting tabs.
	 *
	 * @var int
	 */
	public $line_limit = 80;

	/**
	 * Lines already checked, keyed by file path and line number.
	 *
	 * @var array
	 */
	private $checked = array();

	/**
	 * Tokens to listen for.
	 *
	 * @return int[]
	 */
	public function register() {
		return array( T_COMMENT, T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG, T_DOC_COMMENT_CLOSE_TAG );
	}

	/**
	 * Checks the width of the line the comment token is on.
	 *
	 * @param File $phpcs_file File being checked.
	 * @param int  $stack_ptr  Position of the current token.
	 */
	public function process( File $phpcs_file, $stack_ptr ) {
		$tokens = $phpcs_file->getTokens();
		$line   = $tokens[ $stack_ptr ]['line'];
		$key    = $phpcs_file->getFilename() . ':' . $line;

		if ( isset( $this->checked[ $key ] ) ) {
			return;
		}
		$this->checked[ $key ] = true;

		// Skip trailing comments after code.
		$first = $phpcs_file->findFirstOnLine( array( T_WHITESPACE, T_DOC_COMMENT_WHITESPACE ), $stack_ptr, true );
		if ( false !== $first && ! in_array( $tokens[ $first ]['code'], array( T_COMMENT, T_DOC_COMMENT_OPEN_TAG, T_DOC_COMMENT_STAR, T_DOC_COMMENT_STRING, T_DOC_COMMENT_TAG, T_DOC_COMMENT_CLOSE_TAG ), true ) ) {
			return;
		}

		$text  = '';
		$count = count( $tokens );
		for ( $i = $stack_ptr; $i >= 0 && $tokens[ $i ]['line'] === $line; $i-- ) {
			$start = $i;
		}
		for ( $i = $start; $i < $count && $tokens[ $i ]['line'] === $line; $i++ ) {
			$text .= $tokens[ $i ]['orig_content'] ?? $tokens[ $i ]['content'];
		}
		$text = rtrim( $text, "\r\n" );

		if ( false !== strpos( $text, '://' ) || false !== strpos( $text, 'phpcs:' ) ) {
			return;
		}

		$length = preg_match_all( '/[^\t]/u', $text );
		if ( $length > $this->line_limit ) {
			$phpcs_file->addWarning(
				'Comment line is %s characters long, not counting indentation; keep comments within %s.',
				$stack_ptr,
				'TooLong',
				array( $length, $this->line_limit )
			);
		}
	}
}
