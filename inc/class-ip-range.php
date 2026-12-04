<?php

namespace WildWolf\WordPress\LockUser;

final class IP_Range {
	/**
	 * @return array{string, string}|null
	 */
	private static function bounds( string $entry ): ?array {
		if ( str_contains( $entry, '/' ) ) {
			$parts = explode( '/', $entry );
			if ( 2 !== count( $parts ) || ! ctype_digit( $parts[1] ) ) {
				return null;
			}

			$address = inet_pton( $parts[0] );
			if ( false === $address || strlen( $parts[1] ) > 3 || (int) $parts[1] > strlen( $address ) * 8 ) {
				return null;
			}

			$prefix = (int) $parts[1];
			$start  = $address;
			$end    = $address;
			$length = strlen( $address );
			for ( $i = 0; $i < $length; ++$i ) {
				$bits        = max( 0, min( 8, $prefix - $i * 8 ) );
				$mask        = ( 0xff << ( 8 - $bits ) ) & 0xff;
				$start[ $i ] = chr( ord( $address[ $i ] ) & $mask );
				$end[ $i ]   = chr( ord( $address[ $i ] ) | ( 0xff ^ $mask ) );
			}

			return [ $start, $end ];
		}

		$parts = explode( '-', $entry );
		if ( count( $parts ) > 2 ) {
			return null;
		}

		$start = inet_pton( trim( $parts[0] ) );
		$end   = isset( $parts[1] ) ? inet_pton( trim( $parts[1] ) ) : $start;
		if ( false === $start || false === $end || strlen( $start ) !== strlen( $end ) || strcmp( $start, $end ) > 0 ) {
			return null;
		}

		return [ $start, $end ];
	}

	public static function is_valid( string $entry ): bool {
		return null !== self::bounds( $entry );
	}

	public static function contains( string $entry, string $address ): bool {
		$bounds = self::bounds( $entry );
		$packed = inet_pton( $address );
		return null !== $bounds && false !== $packed && strlen( $packed ) === strlen( $bounds[0] )
			&& strcmp( $packed, $bounds[0] ) >= 0 && strcmp( $packed, $bounds[1] ) <= 0;
	}
}
