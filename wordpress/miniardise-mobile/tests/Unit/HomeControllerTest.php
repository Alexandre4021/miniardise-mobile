<?php

declare(strict_types=1);

namespace MiniarDise\Mobile\Tests\Unit;

use MiniarDise\Mobile\Rest\HomeController;
use PHPUnit\Framework\TestCase;

final class HomeControllerTest extends TestCase {
	public function test_slide_keeps_only_http_links_and_normalizes_fit(): void {
		$s = HomeController::slide( 7, 'https://x/i.jpg', 1200, 800, 'Salon', 'Nouveau', 'javascript:alert(1)', '', 'contain' );
		self::assertSame( '', $s['link'] );
		self::assertSame( 'contain', $s['fit'] );
		$s = HomeController::slide( 7, 'https://x/i.jpg', 1200, 800, 'Salon', 'Nouveau', 'https://epiceriefineminiardise.fr/boutique/', 'cover', 'contain' );
		self::assertSame( 'https://epiceriefineminiardise.fr/boutique/', $s['link'] );
		self::assertSame( 'cover', $s['fit'] );
	}

	public function test_badge_is_truncated(): void {
		$s = HomeController::slide( 1, 'https://x/i.jpg', 1, 1, '', str_repeat( 'é', 60 ), '', 'zoom', 'contain' );
		self::assertSame( 40, mb_strlen( (string) $s['badge'] ) );
		self::assertSame( 'contain', $s['fit'] );
	}

	public function test_product_fields_for_a_promotion(): void {
		$f = HomeController::product_fields( array( 'product' => 12, 'kind' => 'promo', 'title' => 'Pistaches', 'price' => '3,90 €', 'price_old' => '4,90 €' ) );
		self::assertSame( array( 'kind' => 'promo', 'title' => 'Pistaches', 'price' => '3,90 €', 'price_old' => '4,90 €' ), $f );
	}

	public function test_product_fields_empty_for_a_photo_and_unknown_kind_dropped(): void {
		self::assertSame( array( 'kind' => '', 'title' => '', 'price' => '', 'price_old' => '' ), HomeController::product_fields( array( 'product' => 0, 'kind' => 'promo', 'title' => 'x' ) ) );
		self::assertSame( '', HomeController::product_fields( array( 'product' => 3, 'kind' => 'soldes' ) )['kind'] );
	}
}
