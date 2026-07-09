<?php

declare(strict_types=1);

namespace WordAvatars\Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Registry {
	/** @var array<string, Theme> */
	private array $themes = [];

	private bool $loaded = false;

	/** @return array<string, Theme> */
	public function all(): array {
		$this->load();

		return $this->themes;
	}

	public function get( string $slug ): ?Theme {
		$this->load();

		return $this->themes[ $slug ] ?? null;
	}

	public function default_slug(): string {
		return 'avataaars';
	}

	private function load(): void {
		if ( $this->loaded ) {
			return;
		}

		$base = WORDAVATARS_DIR . '/assets/themes';

		foreach ( glob( $base . '/*', GLOB_ONLYDIR ) ?: [] as $dir ) {
			$slug = basename( $dir );

			if ( file_exists( $dir . '/theme.json' ) ) {
				$this->themes[ $slug ] = Theme::from_json( $slug, $dir );
			}
		}

		$this->loaded = true;
	}
}
