<?php
/**
 * Plugin Name: WebMate Schema
 * Description: Доповнює та виправляє JSON-LD, який генерує Yoast SEO на webmate.ua.
 * Version:     1.0.0
 * Requires PHP: 7.4
 *
 * Встановлення: wp-content/mu-plugins/webmate-schema.php, потім очистити кеш WP Rocket.
 * Відкат: видалити файл і знову очистити кеш.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Webmate_Schema {

	const SITE = 'https://webmate.ua';
	const ORG  = 'https://webmate.ua/#organization';

	/**
	 * URL растрового логотипа (не менше 112x112). Завантажте webmate-logo-512.png у медіатеку
	 * і вставте сюди його адресу. Поки порожньо — лишається SVG від Yoast.
	 */
	const LOGO_URL  = '';
	const LOGO_SIZE = 512;

	const PERSON      = 'https://webmate.ua/#/schema/person/229418fbc7affd11f6b8b082f5c2febf';
	const PERSON_SLUG = 'yaroslav-yakovenko';

	/** Сторінки послуг (без /ru/). Нову послугу треба додати сюди. */
	const SERVICES = array(
		'a-b-testyrovanye-targetyrovannoj-reklamy', 'asa', 'asa-apple-search-ads', 'aso',
		'aso-app-store-optimization', 'audit-i-analitika', 'digital-strategyya', 'facebook',
		'instagram', 'katalog-tovarov', 'kompleksni-reklamni-rishennya-dlya-avtobiznesu',
		'kompleksnye-reklamnye-resheniya-dlya-avtobiznesa', 'kontekstnaya-reklama',
		'korporatyvnyj-sajt', 'landing-page', 'linkbuilding', 'lokalnoe-seo',
		'marketing-v-socialnyh-setyah', 'medyjnaya-reklama', 'mobylnaya-versyya-sajta',
		'nastrojka-veb-analytyky', 'novostnoj-sajt', 'obrazovatelnyj-sajt', 'off-page-seo',
		'poyskovaya-reklama-google', 'prodvyzhenye-vydeo-na-youtube', 'reklama-facebook',
		'reklama-linkedin', 'reklama-mobylnyh-prylozhenyj', 'reklama-v-instagram',
		'sajt-dlya-startapa', 'sajt-vyzytka', 'sbor-semantycheskogo-yadra', 'seo-audit',
		'seo-prodvizhenie', 'serm-prodvyzhenye', 'smm-linkedin', 'target-reklama',
		'tehnicheskaya-podderzhka', 'tehnycheskoe-seo', 'tovarnaya-reklama',
		'videoreklama-v-youtube', 'web-razrabotka-saitov', 'webmate-kz-doodlevideo',
	);

	/** Міста: slug => [uk, ru]. Це зона обслуговування, а не окремі офіси. */
	const CITIES = array(
		'kyiv'      => array( 'Київ', 'Киев' ),
		'lviv'      => array( 'Львів', 'Львов' ),
		'odesa'     => array( 'Одеса', 'Одесса' ),
		'dnipro'    => array( 'Дніпро', 'Днепр' ),
		'vinnytsia' => array( 'Вінниця', 'Винница' ),
	);

	public static function init() {
		add_filter( 'wpseo_schema_graph', array( __CLASS__, 'filter' ), 99, 2 );
	}

	public static function filter( $graph, $context = null ) {
		if ( ! is_array( $graph ) ) {
			return $graph;
		}
		$page = self::find( $graph, array( 'WebPage', 'CollectionPage' ) );
		if ( null === $page || empty( $graph[ $page ]['url'] ) ) {
			return $graph;
		}

		$url   = $graph[ $page ]['url'];
		$path  = trim( (string) parse_url( $url, PHP_URL_PATH ), '/' );
		$ru    = 'ru' === $path || 0 === strpos( $path, 'ru/' );
		$slug  = $ru ? trim( substr( $path, 2 ), '/' ) : $path;
		$parts = explode( '/', $slug );

		$graph = self::unify_person_id( $graph );
		$graph = self::website( $graph );
		$graph = self::organization( $graph, $ru );
		$graph = self::person( $graph, $ru );
		$graph = self::article( $graph, $page );
		$graph = self::breadcrumbs( $graph, $page, $slug, $ru );

		if ( 'kontakty' === $slug ) {
			$graph[ $page ]['@type'] = array( 'WebPage', 'ContactPage' );
			$graph[ $page ]['mainEntity'] = array( '@id' => self::ORG );
		} elseif ( 'o-kompanii' === $slug ) {
			$graph[ $page ]['@type'] = array( 'WebPage', 'AboutPage' );
			$graph[ $page ]['mainEntity'] = array( '@id' => self::ORG );
		} elseif ( 'portfolio' === $parts[0] || 'uslugi' === $slug ) {
			$graph[ $page ]['@type'] = array( 'WebPage', 'CollectionPage' );
		} elseif ( self::PERSON_SLUG === $slug ) {
			$graph[ $page ]['@type'] = array( 'WebPage', 'ProfilePage' );
			$graph[ $page ]['mainEntity'] = array( '@id' => self::PERSON );
			$graph[] = self::person_node( $ru );
		} elseif ( in_array( $slug, self::SERVICES, true ) ) {
			$graph = self::service( $graph, $page, self::country( $ru ) );
		} elseif ( 2 === count( $parts ) && isset( self::CITIES[ $parts[0] ] ) ) {
			$graph = self::service( $graph, $page, array(
				'@type' => 'City',
				'name'  => self::CITIES[ $parts[0] ][ $ru ? 1 : 0 ],
			) );
		}

		return array_values( $graph );
	}

	/** Індекс першого вузла з одним із типів. */
	private static function find( $graph, $types ) {
		foreach ( $graph as $i => $node ) {
			if ( isset( $node['@type'] ) && array_intersect( (array) $node['@type'], $types ) ) {
				return $i;
			}
		}
		return null;
	}

	/** Автор мав різні @id в uk та ru версіях, тобто був двома різними людьми. */
	private static function unify_person_id( $value ) {
		if ( is_array( $value ) ) {
			return array_map( array( __CLASS__, 'unify_person_id' ), $value );
		}
		return is_string( $value ) ? str_replace( self::SITE . '/ru/#/schema/person/', self::SITE . '/#/schema/person/', $value ) : $value;
	}

	private static function website( $graph ) {
		$i = self::find( $graph, array( 'WebSite' ) );
		if ( null === $i ) {
			return $graph;
		}
		// Пошук ?s= перенаправляє на головну, а sitelinks search box Google вимкнув у 2024.
		unset( $graph[ $i ]['potentialAction'] );
		if ( empty( $graph[ $i ]['description'] ) ) {
			unset( $graph[ $i ]['description'] );
		}
		return $graph;
	}

	private static function organization( $graph, $ru ) {
		$i = self::find( $graph, array( 'Organization' ) );
		if ( null === $i ) {
			return $graph;
		}
		$org          = $graph[ $i ];
		$org['@type'] = array( 'Organization', 'LocalBusiness' );
		$org['email'] = 'info@webmate.ua';
		if ( isset( $org['address'] ) && is_array( $org['address'] ) ) {
			$org['address']['postalCode'] = '02002';
		}
		$org['openingHoursSpecification'] = array(
			'@type'     => 'OpeningHoursSpecification',
			'dayOfWeek' => array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday' ),
			'opens'     => '09:00',
			'closes'    => '18:00',
		);
		$org['contactPoint'] = array(
			'@type'             => 'ContactPoint',
			'contactType'       => 'customer service',
			'telephone'         => '+380505469989',
			'email'             => 'info@webmate.ua',
			'availableLanguage' => array( 'uk', 'ru' ),
		);
		$org['areaServed'] = self::country( $ru );
		$org['founder']    = array(
			'@type' => 'Person',
			'@id'   => self::PERSON,
			'name'  => 'Ярослав Яковенко',
			'url'   => self::person_url( $ru ),
		);
		if ( '' !== self::LOGO_URL && isset( $org['logo'] ) && is_array( $org['logo'] ) ) {
			$org['logo']['url']        = self::LOGO_URL;
			$org['logo']['contentUrl'] = self::LOGO_URL;
			$org['logo']['width']      = self::LOGO_SIZE;
			$org['logo']['height']     = self::LOGO_SIZE;
		}
		$graph[ $i ] = $org;
		return $graph;
	}

	private static function country( $ru ) {
		return array( '@type' => 'Country', 'name' => $ru ? 'Украина' : 'Україна' );
	}

	private static function person_url( $ru ) {
		return self::SITE . ( $ru ? '/ru/' : '/' ) . self::PERSON_SLUG;
	}

	private static function person_node( $ru ) {
		return array(
			'@type'    => 'Person',
			'@id'      => self::PERSON,
			'name'     => 'Ярослав Яковенко',
			'url'      => self::person_url( $ru ),
			'jobTitle' => $ru ? 'Генеральный директор, соучредитель' : 'Генеральний директор, співзасновник',
			'worksFor' => array( '@id' => self::ORG ),
			'image'    => self::SITE . '/wp-content/uploads/2025/05/cropped-yaroslav-yakovenko-1.jpg',
			'sameAs'   => array( 'https://www.linkedin.com/in/yaroslav-yakovenko-b875b627' ),
		);
	}

	/** Вузол автора в статтях: замість посилання на головну — профіль і LinkedIn. */
	private static function person( $graph, $ru ) {
		foreach ( $graph as $i => $node ) {
			if ( isset( $node['@id'] ) && self::PERSON === $node['@id'] ) {
				$graph[ $i ] = self::person_node( $ru );
			}
		}
		return $graph;
	}

	private static function article( $graph, $page ) {
		$i = self::find( $graph, array( 'Article', 'BlogPosting' ) );
		if ( null === $i ) {
			return $graph;
		}
		if ( isset( $graph[ $i ]['author']['@id'] ) && self::PERSON === $graph[ $i ]['author']['@id'] ) {
			$graph[ $i ]['author']['@type'] = 'Person';
		}
		foreach ( array( $i, $page ) as $n ) {
			if ( empty( $graph[ $n ]['dateModified'] ) && ! empty( $graph[ $n ]['datePublished'] ) ) {
				$graph[ $n ]['dateModified'] = $graph[ $n ]['datePublished'];
			}
		}
		// Запис без назви: Yoast підставляє заглушку.
		if ( in_array( $graph[ $i ]['headline'] ?? '', array( '', 'Без заголовка', 'Без назви', 'No title' ), true ) ) {
			$graph[ $i ]['headline'] = self::page_title( $graph[ $page ] );
		}
		return $graph;
	}

	private static function page_title( $page ) {
		return trim( (string) preg_replace( '/\s*\|\s*WebMate\s*$/iu', '', $page['name'] ?? '' ) );
	}

	/** Приводить BreadcrumbList до видимих на сторінці крихт. */
	private static function breadcrumbs( $graph, $page, $slug, $ru ) {
		$base    = self::SITE . ( $ru ? '/ru/' : '/' );
		$home    = array( 'name' => $ru ? 'Главная' : 'Головна', 'item' => $base );
		$article = self::find( $graph, array( 'Article', 'BlogPosting' ) );
		$i       = self::find( $graph, array( 'BreadcrumbList' ) );

		if ( '' === $slug ) { // На головній крихт немає.
			if ( null !== $i ) {
				unset( $graph[ $i ], $graph[ $page ]['breadcrumb'] );
			}
			return $graph;
		}
		if ( null === $i ) {
			if ( null === $article ) {
				return $graph;
			}
			$id = $graph[ $page ]['url'] . '#breadcrumb';
			$graph[] = array( '@type' => 'BreadcrumbList', '@id' => $id, 'itemListElement' => array() );
			$graph[ $page ]['breadcrumb'] = array( '@id' => $id );
			$i     = array_key_last( $graph );
			$items = array( $home, array( 'name' => $graph[ $article ]['headline'] ) );
		} else {
			$items = $graph[ $i ]['itemListElement'];
		}

		$items[0] = array_merge( $items[0], $home );
		if ( null !== $article && 2 === count( $items ) ) {
			$insert = array( array( 'name' => $ru ? 'Новости' : 'Новини', 'item' => $base . 'nasi-blogi' ) );
			$cat    = self::post_category();
			if ( $cat ) {
				$insert[] = $cat;
			}
			array_splice( $items, 1, 0, $insert );
		} elseif ( 0 === strpos( $slug, 'portfolio/' ) && 2 === count( $items ) ) {
			array_splice( $items, 1, 0, array( array( 'name' => $ru ? 'Портфолио' : 'Портфоліо', 'item' => $base . 'portfolio' ) ) );
		}

		$list = array();
		foreach ( array_values( $items ) as $n => $item ) {
			$row = array(
				'@type'    => 'ListItem',
				'position' => $n + 1,
				'name'     => self::clean( $item['name'] ),
			);
			if ( ! empty( $item['item'] ) ) {
				$row['item'] = $item['item'];
			}
			$list[] = $row;
		}
		$graph[ $i ]['itemListElement'] = $list;
		return $graph;
	}

	/** Перша рубрика запису — та сама, що у видимих крихтах. */
	private static function post_category() {
		$cats = get_the_category( get_queried_object_id() );
		if ( empty( $cats ) ) {
			return null;
		}
		$link = get_category_link( $cats[0]->term_id );
		return is_string( $link ) && '' !== $link ? array( 'name' => $cats[0]->name, 'item' => $link ) : null;
	}

	private static function service( $graph, $page, $area ) {
		$crumb = self::find( $graph, array( 'BreadcrumbList' ) );
		$items = null === $crumb ? array() : $graph[ $crumb ]['itemListElement'];
		$last  = end( $items );
		$node  = array(
			'@type'            => 'Service',
			'@id'              => $graph[ $page ]['url'] . '#service',
			'name'             => $last ? $last['name'] : self::page_title( $graph[ $page ] ),
			'url'              => $graph[ $page ]['url'],
			'provider'         => array( '@id' => self::ORG ),
			'areaServed'       => $area,
			'mainEntityOfPage' => array( '@id' => $graph[ $page ]['@id'] ),
		);
		if ( ! empty( $graph[ $page ]['description'] ) ) {
			$node['description'] = $graph[ $page ]['description'];
		}
		$graph[ $page ]['mainEntity'] = array( '@id' => $node['@id'] );
		$graph[] = $node;
		return $graph;
	}

	/** Прибирає невидимі пробіли (U+200B тощо) з назв. */
	private static function clean( $name ) {
		return trim( (string) preg_replace( '/[\x{200B}\x{200C}\x{200D}\x{FEFF}]/u', '', $name ) );
	}
}

Webmate_Schema::init();
