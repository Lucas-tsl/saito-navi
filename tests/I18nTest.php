<?php

use PHPUnit\Framework\TestCase;

final class I18nTest extends TestCase {

    public function test_sanitize_language_accepts_known_codes() {
        $this->assertSame( 'auto', navi_sanitize_language( 'auto' ) );
        $this->assertSame( 'fr', navi_sanitize_language( 'fr' ) );
        $this->assertSame( 'en', navi_sanitize_language( 'en' ) );
    }

    public function test_sanitize_language_defaults_to_auto_on_unknown_code() {
        $this->assertSame( 'auto', navi_sanitize_language( 'de' ) );
        $this->assertSame( 'auto', navi_sanitize_language( '' ) );
        $this->assertSame( 'auto', navi_sanitize_language( null ) );
    }

    // Toute chaîne du text-domain 'saito-navi' doit avoir une entrée dans le
    // dictionnaire anglais, sinon elle reste en français sur un site en anglais.
    public function test_every_string_has_an_english_translation() {
        $dictionary = navi_dictionary_en();
        $missing    = array();
        $checked    = 0;
        foreach ( $this->php_files() as $file ) {
            foreach ( $this->translatable_strings( $file ) as $string ) {
                ++$checked;
                if ( ! isset( $dictionary[ $string ] ) ) {
                    $missing[] = basename( $file ) . ' : ' . $string;
                }
            }
        }
        $this->assertGreaterThan( 100, $checked );
        $this->assertSame( array(), $missing );
    }

    private function php_files() {
        $root  = dirname( __DIR__ );
        $files = array( $root . '/navi.php' );
        $tree  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/includes', FilesystemIterator::SKIP_DOTS ) );
        foreach ( $tree as $file ) {
            // Menu Saito commun : traduit et testé dans le dépôt saito-hub.
            $is_hub = false !== strpos( str_replace( '\\', '/', $file->getPathname() ), '/includes/saito-hub/' );
            if ( 'php' === $file->getExtension() && ! $is_hub ) {
                $files[] = $file->getPathname();
            }
        }
        return $files;
    }

    // Premier argument littéral de chaque appel __(), _e(), esc_html__()...
    private function translatable_strings( $file ) {
        $functions = array( '__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e' );
        $tokens    = array();
        foreach ( token_get_all( file_get_contents( $file ) ) as $token ) {
            if ( ! is_array( $token ) || ! in_array( $token[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
                $tokens[] = $token;
            }
        }
        $strings = array();
        foreach ( $tokens as $i => $token ) {
            if ( is_array( $token ) && T_STRING === $token[0] && in_array( $token[1], $functions, true )
                && '(' === ( $tokens[ $i + 1 ] ?? '' )
                && T_CONSTANT_ENCAPSED_STRING === ( $tokens[ $i + 2 ][0] ?? '' ) ) {
                $raw       = $tokens[ $i + 2 ][1];
                $body      = substr( $raw, 1, -1 );
                $strings[] = "'" === $raw[0]
                    ? str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), $body )
                    : stripcslashes( $body );
            }
        }
        return $strings;
    }
}
