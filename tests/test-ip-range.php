<?php

use WildWolf\WordPress\LockUser\IP_Range;

/**
 * @covers \WildWolf\WordPress\LockUser\IP_Range
 */
final class Test_IP_Range extends WP_UnitTestCase {
	/**
	 * @dataProvider valid_entries
	 */
	public function test_valid_entries( string $entry, bool $expected ): void {
		self::assertSame( $expected, IP_Range::is_valid( $entry ) );
	}

	/**
	 * @return iterable<string, array{string, bool}>
	 */
	public function valid_entries(): iterable {
		return [
			'IPv4 address'          => [ '192.0.2.1', true ],
			'IPv6 address'          => [ '2001:db8::1', true ],
			'equal range endpoints' => [ '192.0.2.1-192.0.2.1', true ],
			'spaces around range'   => [ '192.0.2.1 - 192.0.2.2', true ],
			'IPv6 maximum prefix'   => [ '2001:db8::1/128', true ],
			'empty entry'           => [ '', false ],
			'invalid address'       => [ '192.0.2.256', false ],
			'missing range start'   => [ '-192.0.2.1', false ],
			'missing range end'     => [ '192.0.2.1-', false ],
			'three endpoints'       => [ '192.0.2.1-192.0.2.2-192.0.2.3', false ],
			'reversed range'        => [ '192.0.2.2-192.0.2.1', false ],
			'mixed address family'  => [ '192.0.2.1-2001:db8::1', false ],
			'missing CIDR address'  => [ '/24', false ],
			'missing prefix'        => [ '192.0.2.1/', false ],
			'multiple prefixes'     => [ '192.0.2.1/24/1', false ],
			'negative prefix'       => [ '192.0.2.1/-1', false ],
			'non-numeric prefix'    => [ '192.0.2.1/abc', false ],
			'oversized prefix text' => [ '192.0.2.1/0000', false ],
			'IPv4 prefix too large' => [ '192.0.2.1/33', false ],
			'IPv6 prefix too large' => [ '2001:db8::1/129', false ],
		];
	}

	/**
	 * @dataProvider membership_cases
	 */
	public function test_membership( string $entry, string $address, bool $expected ): void {
		self::assertSame( $expected, IP_Range::contains( $entry, $address ) );
	}

	/**
	 * @return iterable<string, array{string, string, bool}>
	 */
	public function membership_cases(): iterable {
		return [
			'single address matches'     => [ '192.0.2.1', '192.0.2.1', true ],
			'single address differs'     => [ '192.0.2.1', '192.0.2.2', false ],
			'range below start'          => [ '192.0.2.10-192.0.2.20', '192.0.2.9', false ],
			'range start inclusive'      => [ '192.0.2.10-192.0.2.20', '192.0.2.10', true ],
			'range interior'             => [ '192.0.2.10-192.0.2.20', '192.0.2.15', true ],
			'range end inclusive'        => [ '192.0.2.10-192.0.2.20', '192.0.2.20', true ],
			'range above end'            => [ '192.0.2.10-192.0.2.20', '192.0.2.21', false ],
			'IPv4 non-octet first'       => [ '192.0.2.129/25', '192.0.2.128', true ],
			'IPv4 non-octet last'        => [ '192.0.2.129/25', '192.0.2.255', true ],
			'IPv4 non-octet outside'     => [ '192.0.2.129/25', '192.0.2.127', false ],
			'IPv4 zero prefix'           => [ '192.0.2.1/0', '255.255.255.255', true ],
			'IPv4 full prefix matches'   => [ '192.0.2.1/32', '192.0.2.1', true ],
			'IPv4 full prefix differs'   => [ '192.0.2.1/32', '192.0.2.2', false ],
			'IPv6 non-octet first'       => [ '2001:db8::abcd/113', '2001:db8::8000', true ],
			'IPv6 non-octet last'        => [ '2001:db8::abcd/113', '2001:db8::ffff', true ],
			'IPv6 non-octet outside'     => [ '2001:db8::abcd/113', '2001:db8::7fff', false ],
			'IPv6 zero prefix'           => [ '2001:db8::1/0', 'ffff:ffff:ffff:ffff:ffff:ffff:ffff:ffff', true ],
			'IPv6 full prefix matches'   => [ '2001:db8::1/128', '2001:db8::1', true ],
			'IPv6 full prefix differs'   => [ '2001:db8::1/128', '2001:db8::2', false ],
			'IPv6 range below'           => [ '2001:db8::1-2001:db8::3', '2001:db8::', false ],
			'IPv6 range inside'          => [ '2001:db8::1-2001:db8::3', '2001:db8::2', true ],
			'IPv6 range above'           => [ '2001:db8::1-2001:db8::3', '2001:db8::4', false ],
			'IPv4 entry IPv6 address'    => [ '0.0.0.0/0', '::ffff:192.0.2.1', false ],
			'IPv6 entry IPv4 address'    => [ '::/0', '192.0.2.1', false ],
			'invalid entry fails closed' => [ '192.0.2.1/33', '192.0.2.1', false ],
			'invalid client address'     => [ '0.0.0.0/0', 'not-an-ip', false ],
		];
	}
}
