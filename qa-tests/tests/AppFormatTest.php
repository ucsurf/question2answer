<?php
require_once QA_INCLUDE_DIR.'app/format.php';
require_once QA_INCLUDE_DIR.'app/options.php';

class AppFormatTest extends \PHPUnit\Framework\TestCase
{
	/**
	 * Test basic number formatting (no compact numbers)
	 */
	public function test__qa_format_number()
	{
		// set options/lang cache to bypass database
		global $qa_options_cache, $qa_phrases_full;
		$qa_options_cache['show_compact_numbers'] = '0';

		$qa_phrases_full['main']['_decimal_point'] = '.';
		$qa_phrases_full['main']['_thousands_separator'] = ',';

		$this->assertSame('5.5', qa_format_number(5.452, 1));
		$this->assertSame('5', qa_format_number(5.452, 0));
		$this->assertSame('5', qa_format_number(4.5, 0));
		$this->assertSame('9,123', qa_format_number(9123, 0));
		$this->assertSame('9,123.0', qa_format_number(9123, 1));

		// not shortened unless 'show_compact_numbers' is true
		$this->assertSame('5.0', qa_format_number(5, 1, true));
		$this->assertSame('5.5', qa_format_number(5.452, 1, true));
		$this->assertSame('5', qa_format_number(5.452, 0, true));
		$this->assertSame('9,123', qa_format_number(9123, 0, true));
		$this->assertSame('123,456,789', qa_format_number(123456789, 0, true));

		// change separators
		$qa_phrases_full['main']['_decimal_point'] = ',';
		$qa_phrases_full['main']['_thousands_separator'] = '.';

		$this->assertSame('5,5', qa_format_number(5.452, 1));
		$this->assertSame('5', qa_format_number(5.452, 0));
		$this->assertSame('9.123', qa_format_number(9123, 0));
		$this->assertSame('9.123,0', qa_format_number(9123, 1));
	}

	/**
	 * Test number formatting including compact numbers (e.g. 1.3k)
	 */
	public function test__qa_format_number__compact()
	{
		// set options/lang cache to bypass database
		global $qa_options_cache, $qa_phrases_full;
		$qa_options_cache['show_compact_numbers'] = '1';

		$qa_phrases_full['main']['_decimal_point'] = '.';
		$qa_phrases_full['main']['_thousands_separator'] = ',';
		$qa_phrases_full['main']['_thousands_suffix'] = 'k';
		$qa_phrases_full['main']['_millions_suffix'] = 'm';

		$this->assertSame('5', qa_format_number(5.452, 0, true));
		$this->assertSame('5.5', qa_format_number(5.452, 1, true));
		$this->assertSame('5.0', qa_format_number(5, 1, true));

		// $decimal parameter ignored when numbers are compacted
		$this->assertSame('9.1k', qa_format_number(9123, 0, true));
		$this->assertSame('9.1k', qa_format_number(9123, 1, true));
		$this->assertSame('9.0k', qa_format_number(9040, 0, true));
		$this->assertSame('9.0k', qa_format_number(9040, 1, true));
		$this->assertSame('9.1k', qa_format_number(9050, 0, true));

		$this->assertSame('123m', qa_format_number(123456789, 0, true));
		$this->assertSame('23.5m', qa_format_number(23456789, 1, true));
		$this->assertSame('123m', qa_format_number(123456789, 1, true));
		$this->assertSame('235m', qa_format_number(234567891, 1, true));
		$this->assertSame('1,223m', qa_format_number(1223456789, 0, true));

		$this->assertSame('9,000', qa_format_number(9000, 0, false));
		$this->assertSame('912.3', qa_format_number(912.3, 1, false));
		$this->assertSame('123,456,789', qa_format_number(123456789, 0, false));

		// change separators and compact suffixes
		$qa_phrases_full['main']['_decimal_point'] = ',';
		$qa_phrases_full['main']['_thousands_separator'] = '.';
		$qa_phrases_full['main']['_thousands_suffix'] = 'th';
		$qa_phrases_full['main']['_millions_suffix'] = 'mi';

		$this->assertSame('9,1th', qa_format_number(9123, 0, true));
		$this->assertSame('123mi', qa_format_number(123456789, 0, true));
	}

	/**
	 * Test linking of plain URLs and escaping of unsafe URL schemes
	 */
	public function test__qa_url_to_html_link()
	{
		// plain http(s) and bare addresses are still linked
		$this->assertSame('<a href="http://www.question2answer.org" rel="nofollow">http://www.question2answer.org</a>', qa_url_to_html_link('http://www.question2answer.org'));
		$this->assertSame('<a href="http://www.question2answer.org" rel="nofollow" target="_blank">www.question2answer.org</a>', qa_url_to_html_link('www.question2answer.org', true));

		// unsafe schemes are never linked, shown as plain escaped text
		$this->assertSame('javascript:/*://*/alert(document.cookie)', qa_url_to_html_link('javascript:/*://*/alert(document.cookie)'));
		$this->assertSame('JavaScript:alert(document.cookie)', qa_url_to_html_link('JavaScript:alert(document.cookie)'));
		$this->assertSame("java\tscript:alert(document.cookie)", qa_url_to_html_link("java\tscript:alert(document.cookie)"));
		$this->assertSame('data:text/html,&lt;img src=x.y onerror=alert(1)&gt;', qa_url_to_html_link('data:text/html,<img src=x.y onerror=alert(1)>'));
	}
}
