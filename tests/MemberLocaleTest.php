<?php
/**
 * The member's language home URL follows Falang's own rule (Language_Switcher::get_home_url): the default language has
 * no slug unless "show slug" is on; without pretty permalinks the language is ?lang=.
 */

namespace AwareWave\Store\Tests;

use AwareWave\Store\MemberLocale;
use PHPUnit\Framework\TestCase;

final class MemberLocaleTest extends TestCase {

	public function test_an_other_language_gets_its_slug(): void {
		$this->assertSame( 'https://aware-wave.com/en/', MemberLocale::falangHome( 'https://aware-wave.com/', 'en', false, false, true ) );
	}

	public function test_the_default_language_has_no_slug_unless_show_slug_is_on(): void {
		$this->assertSame( 'https://aware-wave.com/', MemberLocale::falangHome( 'https://aware-wave.com/', 'zh', true, false, true ) );
		$this->assertSame( 'https://aware-wave.com/zh/', MemberLocale::falangHome( 'https://aware-wave.com/', 'zh', true, true, true ) );
	}

	public function test_plain_permalinks_carry_the_language_as_a_parameter(): void {
		$this->assertSame( 'https://aware-wave.com/?lang=ja', MemberLocale::falangHome( 'https://aware-wave.com/', 'ja', false, false, false ) );
	}
}
