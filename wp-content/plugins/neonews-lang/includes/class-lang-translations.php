<?php
/**
 * Runtime string translator.
 *
 * Hooks into WordPress gettext filters to swap every `__()` / `_e()` / `esc_html_e()`
 * call that uses the 'neonews' text domain, replacing the English source string with
 * the Hindi or Marathi equivalent based on the active language cookie.
 *
 * No .mo / .po files needed — translations live as PHP arrays.
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Translations {

	/** Cached translation table for the current request */
	private static $strings = null;

	public static function init() {
		// Skip wp-admin. Use path check — is_admin() is unreliable at plugins_loaded priority 1.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
		if ( false !== strpos( $request_uri, '/wp-admin' ) ) {
			return;
		}

		$lang = NeoNews_Lang_Switcher::current();
		if ( 'en' === $lang ) {
			return;
		}

		self::$strings = self::get_strings( $lang );
		if ( empty( self::$strings ) ) {
			return;
		}

		// Attach to all three gettext functions WordPress uses.
		add_filter( 'gettext',              array( __CLASS__, 'translate' ),        99, 3 );
		add_filter( 'gettext_with_context', array( __CLASS__, 'translate_ctx' ),    99, 4 );
		add_filter( 'ngettext',             array( __CLASS__, 'translate_plural' ), 99, 5 );

		// Swap translatable fields inside neonews_platform_settings option.
		add_filter( 'option_neonews_platform_settings', array( __CLASS__, 'translate_settings' ), 20 );

		// Debug bar: add ?nn_debug_lang=1 to any URL to confirm filter is active.
		if ( ! empty( $_GET['nn_debug_lang'] ) ) { // phpcs:ignore
			add_action( 'wp_footer', array( __CLASS__, 'debug_bar' ) );
		}
	}

	public static function debug_bar() {
		$lang = NeoNews_Lang_Switcher::current();
		$test = self::$strings['Search'] ?? 'NOT FOUND';

		// Also test a live __() call right now — if filter works this will be translated
		$live = __( 'Search', 'neonews' );

		// Scan the page output for a sample of strings to see what's actually rendering
		$sample_keys = array( 'Sign In', 'Sign up', 'Read more', 'By', 'Latest News', 'Breaking', 'Menu', 'Search', 'View all posts', 'Related Articles' );
		$rows = '';
		foreach ( $sample_keys as $k ) {
			$expected = self::$strings[ $k ] ?? '—';
			$actual   = __( $k, 'neonews' );
			$ok       = ( $actual === $expected );
			$color    = $ok ? '#4ade80' : '#f87171';
			$rows    .= '<tr><td style="padding:2px 8px;color:#aaa">' . esc_html( $k ) . '</td>'
				. '<td style="padding:2px 8px;color:' . $color . '">' . esc_html( $actual ) . '</td>'
				. '<td style="padding:2px 8px;color:#666">' . ( $ok ? '✓' : '✗ expected: ' . esc_html( $expected ) ) . '</td></tr>';
		}

		echo '<div id="nn-debug" style="position:fixed;bottom:0;left:0;right:0;background:#0f0f1a;color:#eee;font:12px monospace;padding:10px 16px;z-index:99999;overflow:auto;max-height:260px;border-top:2px solid #333;">'
			. '<div style="display:flex;gap:20px;margin-bottom:8px;font-size:13px;">'
			. '<span>🌐 cookie: <b style="color:#fbbf24">' . esc_html( $lang ) . '</b></span>'
			. '<span>Filter: <b style="color:#4ade80">ACTIVE</b></span>'
			. '<span>Strings: <b>' . count( self::$strings ) . '</b></span>'
			. '<span>__("Search") = <b style="color:' . ( $live === ( self::$strings['Search'] ?? '' ) ? '#4ade80' : '#f87171' ) . '">' . esc_html( $live ) . '</b></span>'
			. '</div>'
			. '<table>' . $rows . '</table>'
			. '</div>';
	}

	/* ------------------------------------------------------------------ */
	/*  Gettext filters                                                    */
	/* ------------------------------------------------------------------ */

	public static function translate( $translation, $text, $domain ) {
		if ( 'neonews' !== $domain ) {
			return $translation;
		}
		return self::$strings[ $text ] ?? $translation;
	}

	public static function translate_ctx( $translation, $text, $context, $domain ) {
		if ( 'neonews' !== $domain ) {
			return $translation;
		}
		return self::$strings[ $text ] ?? $translation;
	}

	public static function translate_plural( $translation, $single, $plural, $number, $domain ) {
		if ( 'neonews' !== $domain ) {
			return $translation;
		}
		$key = ( 1 === (int) $number ) ? $single : $plural;
		return self::$strings[ $key ] ?? $translation;
	}

	/* ------------------------------------------------------------------ */
	/*  Settings option translator                                        */
	/* ------------------------------------------------------------------ */

	/**
	 * Keys in neonews_platform_settings that contain visible frontend text
	 * and should be swapped per language.
	 * Format: [ 'option_key' => [ 'hi' => '...', 'mr' => '...' ] ]
	 */
	private static function settings_translations() {
		return array(
			// Hero section
			'home_hero_title' => array(
				'hi' => 'आज की सबसे महत्वपूर्ण खबरें,',
				'mr' => 'आजच्या सर्वात महत्त्वाच्या बातम्या,',
			),
			'home_hero_title_accent' => array(
				'hi' => 'आपके लिए चुनी गई।',
				'mr' => 'तुमच्यासाठी निवडलेल्या।',
			),
			'home_hero_subtitle' => array(
				'hi' => 'हर क्षेत्र की स्मार्ट रिपोर्टिंग। बिना शोर, बिना बेकार बातों के — सिर्फ़ सार।',
				'mr' => 'प्रत्येक क्षेत्रातील स्मार्ट रिपोर्टिंग। कोणताही आवाज नाही, फक्त महत्त्वाचे।',
			),
			// Footer tagline
			'footer_tagline' => array(
				'hi' => 'स्वतंत्र समाचार, उन लोगों के लिए जो बिना शोर के पूरी कहानी जानना चाहते हैं।',
				'mr' => 'स्वतंत्र बातम्या, ज्यांना आवाजाशिवाय पूर्ण कथा हवी आहे त्यांच्यासाठी।',
			),
			// Newsletter / footer
			'footer_newsletter_title' => array(
				'hi' => 'लूप में रहें',
				'mr' => 'अपडेट राहा',
			),
			'footer_newsletter_text' => array(
				'hi' => 'आज की सबसे महत्वपूर्ण खबरें, सुबह 7 बजे आपके इनबॉक्स में।',
				'mr' => 'आजच्या सर्वात महत्त्वाच्या बातम्या, सकाळी 7 वाजता तुमच्या इनबॉक्समध्ये.',
			),
			// Tipline / pitch section
			'tipline_badge' => array(
				'hi' => 'पाठक टिपलाइन',
				'mr' => 'वाचक टिपलाइन',
			),
			'tipline_title' => array(
				'hi' => 'क्या आपके पास कोई खबर है जो हमें कवर करनी चाहिए?',
				'mr' => 'तुमच्याकडे अशी बातमी आहे जी आम्ही कव्हर करावी?',
			),
			'tipline_text' => array(
				'hi' => 'इसे लिखकर हमारे संपादकों को भेजें — स्वीकृत खबरें आपके नाम के साथ साइट पर लाइव होती हैं।',
				'mr' => 'ती लिहा आणि आमच्या संपादकांना पाठवा — मंजूर बातम्या तुमच्या नावासह साइटवर लाइव्ह होतात.',
			),
			'tipline_form_title' => array(
				'hi' => 'अपनी कहानी भेजें',
				'mr' => 'तुमची बातमी पाठवा',
			),
			'tipline_form_desc' => array(
				'hi' => 'हमारे संपादक हर कहानी प्रकाशित होने से पहले समीक्षा करते हैं।',
				'mr' => 'आमचे संपादक प्रत्येक बातमी प्रकाशित होण्यापूर्वी तपासतात.',
			),
			'tipline_cta_open' => array(
				'hi' => 'कहानी भेजें',
				'mr' => 'बातमी पाठवा',
			),
			'tipline_cta_locked' => array(
				'hi' => 'प्रीमियम से अनलॉक करें',
				'mr' => 'प्रीमियमसह अनलॉक करा',
			),
			'tipline_locked_text' => array(
				'hi' => 'खबर भेजना प्रीमियम सदस्य सुविधा है।',
				'mr' => 'बातमी पाठवणे ही प्रीमियम सदस्य सुविधा आहे.',
			),
			// Watch / videos section
			'home_watch_title' => array(
				'hi' => 'देखें',
				'mr' => 'पहा',
			),
			'home_watch_subtitle' => array(
				'hi' => 'मूल वीडियो रिपोर्टिंग',
				'mr' => 'मूळ व्हिडिओ वार्तांकन',
			),
			// Latest section label
			'home_latest_title' => array(
				'hi' => 'ताज़ा समाचार',
				'mr' => 'ताज्या बातम्या',
			),
			// Search placeholders
			'search_placeholder_desktop' => array(
				'hi' => 'समाचार, विषय, लेखक खोजें…',
				'mr' => 'बातम्या, विषय, लेखक शोधा…',
			),
			'search_placeholder_mobile' => array(
				'hi' => 'समाचार खोजें…',
				'mr' => 'बातम्या शोधा…',
			),
			// Breaking labels
			'breaking_label_live' => array(
				'hi' => 'लाइव',
				'mr' => 'लाइव्ह',
			),
			'breaking_label_tag' => array(
				'hi' => 'ब्रेकिंग',
				'mr' => 'ब्रेकिंग',
			),
		);
	}

	public static function translate_settings( $settings ) {
		if ( empty( $settings ) || ! is_array( $settings ) ) {
			return $settings;
		}
		$lang = NeoNews_Lang_Switcher::current();
		if ( 'en' === $lang ) {
			return $settings;
		}

		// Translate top-level text settings.
		foreach ( self::settings_translations() as $key => $translations ) {
			if ( isset( $translations[ $lang ] ) && '' !== $translations[ $lang ] ) {
				$settings[ $key ] = $translations[ $lang ];
			}
		}

		// Translate custom homepage section field values (newsletter, promo, stats, etc.)
		if ( ! empty( $settings['home_custom_sections'] ) && is_array( $settings['home_custom_sections'] ) ) {
			$cs_trans = self::custom_section_translations();
			foreach ( $settings['home_custom_sections'] as $i => $section ) {
				$tid = $section['template'] ?? '';
				if ( isset( $cs_trans[ $tid ][ $lang ] ) ) {
					foreach ( $cs_trans[ $tid ][ $lang ] as $field => $value ) {
						// Only replace if field exists and isn't intentionally customised differently
						if ( isset( $section[ $field ] ) ) {
							$settings['home_custom_sections'][ $i ][ $field ] = $value;
						}
					}
				}
			}
		}

		return $settings;
	}

	/**
	 * Translations for custom homepage section field values, keyed by template ID.
	 */
	private static function custom_section_translations() {
		return array(
			'newsletter_cta' => array(
				'hi' => array(
					'headline' => 'सुबह की ब्रीफिंग पाएं',
					'subtext'  => 'शीर्ष खबरें आपके इनबॉक्स में — मुफ्त, कभी भी अनसब्सक्राइब करें।',
				),
				'mr' => array(
					'headline' => 'सकाळची ब्रीफिंग मिळवा',
					'subtext'  => 'शीर्ष बातम्या तुमच्या इनबॉक्समध्ये — मोफत, केव्हाही अनसब्सक्राइब करा.',
				),
			),
			'promo_split' => array(
				'hi' => array(
					'headline'  => 'प्रीमियम के साथ गहराई से पढ़ें',
					'subtext'   => 'एक्सक्लूसिव विश्लेषण और विज्ञापन-मुक्त पढ़ाई अनलॉक करें।',
					'btn_label' => 'प्लान देखें',
				),
				'mr' => array(
					'headline'  => 'प्रीमियमसह सखोल वाचा',
					'subtext'   => 'एक्सक्लुझिव्ह विश्लेषण आणि जाहिरात-मुक्त वाचन अनलॉक करा.',
					'btn_label' => 'योजना पहा',
				),
			),
			'cta_strip' => array(
				'hi' => array(
					'headline'  => 'स्वतंत्र पत्रकारिता का समर्थन करें',
					'subtext'   => 'सदस्य बनें और बिना सीमा के पढ़ें।',
					'btn_label' => 'आज ही जुड़ें',
				),
				'mr' => array(
					'headline'  => 'स्वतंत्र पत्रकारितेला पाठिंबा द्या',
					'subtext'   => 'सदस्य व्हा आणि मर्यादाशिवाय वाचा.',
					'btn_label' => 'आज सामील व्हा',
				),
			),
			'pull_quote' => array(
				'hi' => array(
					'quote'       => 'समाचार सूचित करने चाहिए, overwhelm नहीं।',
					'attribution' => '— प्रधान संपादक',
					'link_label'  => 'हमारा मिशन',
				),
				'mr' => array(
					'quote'       => 'बातम्या माहिती देणाऱ्या असाव्यात, भारावून टाकणाऱ्या नव्हे.',
					'attribution' => '— मुख्य संपादक',
					'link_label'  => 'आमचे ध्येय',
				),
			),
		);
	}

	/* ------------------------------------------------------------------ */
	/*  Language dispatcher                                               */
	/* ------------------------------------------------------------------ */

	public static function get_strings( $lang ) {
		if ( 'hi' === $lang ) {
			return self::hindi();
		}
		if ( 'mr' === $lang ) {
			return self::marathi();
		}
		return array();
	}

	/* ================================================================== */
	/*  HINDI (hi_IN)                                                      */
	/* ================================================================== */

	private static function hindi() {
		return array(
			// ---- Navigation & header ----------------------------------- //
			'Skip to content'                             => 'सामग्री पर जाएं',
			'Search'                                      => 'खोजें',
			'Search stories, topics, authors…'           => 'समाचार, विषय, लेखक खोजें…',
			'Search stories…'                            => 'समाचार खोजें…',
			'Search...'                                   => 'खोजें...',
			'Search Results'                             => 'खोज परिणाम',
			'Search Results for: %s'                     => '%s के लिए खोज परिणाम',
			'Search unavailable, try again.'             => 'खोज अनुपलब्ध, पुनः प्रयास करें।',
			'Type at least 2 letters.'                   => 'कम से कम 2 अक्षर टाइप करें।',
			'Toggle dark mode'                           => 'डार्क मोड टॉगल करें',
			'Menu'                                       => 'मेनू',
			'Close menu'                                 => 'मेनू बंद करें',
			'Close'                                      => 'बंद करें',
			'Primary'                                    => 'मुख्य',
			'Mobile menu'                                => 'मोबाइल मेनू',
			'Back to top'                                => 'ऊपर जाएं',
			'Home'                                       => 'होम',

			// ---- Breaking news ----------------------------------------- //
			'LIVE'                                       => 'लाइव',
			'Breaking'                                   => 'ब्रेकिंग',

			// ---- Auth / Sign in --------------------------------------- //
			'Sign In'                                    => 'साइन इन करें',
			'Sign in'                                    => 'साइन इन करें',
			'Sign up'                                    => 'साइन अप करें',
			'Sign in to like'                            => 'पसंद करने के लिए साइन इन करें',
			'Sign in to save'                            => 'सहेजने के लिए साइन इन करें',
			'Sign in to pitch'                           => 'पिच करने के लिए साइन इन करें',
			'Sign in to pitch your story.'               => 'अपनी कहानी पिच करने के लिए साइन इन करें।',
			'Sign in to track your reading, likes, and comments.' => 'अपने पढ़ने, पसंद और टिप्पणियों को ट्रैक करने के लिए साइन इन करें।',
			'Sign in to view your account'               => 'अपना खाता देखने के लिए साइन इन करें',
			'Sign in to like posts.'                     => 'पोस्ट पसंद करने के लिए साइन इन करें।',
			'Sign in to save posts.'                     => 'पोस्ट सहेजने के लिए साइन इन करें।',
			'Sign-up fields'                             => 'साइन-अप फ़ील्ड',
			'Show Sign Up tab and registration buttons'  => 'साइन अप टैब और पंजीकरण बटन दिखाएं',
			'My Activity'                                => 'मेरी गतिविधि',
			'Profile'                                    => 'प्रोफ़ाइल',
			'Log Out'                                    => 'लॉग आउट',
			'Welcome back'                               => 'वापस स्वागत है',
			'Create Account'                             => 'खाता बनाएं',
			'Create an account'                          => 'खाता बनाएं',
			'Create your account'                        => 'अपना खाता बनाएं',
			'Already have an account?'                   => 'पहले से खाता है?',
			'Back to sign in'                            => 'साइन इन पर वापस',
			'Remember me'                                => 'मुझे याद रखें',
			'Email'                                      => 'ईमेल',
			'Email address'                              => 'ईमेल पता',
			'Email or username'                          => 'ईमेल या यूज़रनेम',
			'Password'                                   => 'पासवर्ड',
			'Forgot password?'                           => 'पासवर्ड भूल गए?',
			'Reset your password'                        => 'अपना पासवर्ड रीसेट करें',
			'Send reset link'                            => 'रीसेट लिंक भेजें',
			'Username'                                   => 'यूज़रनेम',
			'First name'                                 => 'पहला नाम',
			'Last name'                                  => 'अंतिम नाम',
			'Education'                                  => 'शिक्षा',
			'Occupation'                                 => 'व्यवसाय',
			'Show password'                              => 'पासवर्ड दिखाएं',
			'User logs in with email or username'        => 'उपयोगकर्ता ईमेल या यूज़रनेम से लॉगिन करता है',
			'(uncheck to auto-generate username from email)' => '(ईमेल से यूज़रनेम स्वतः बनाने के लिए अनचेक करें)',
			'Allow registration'                         => 'पंजीकरण की अनुमति दें',
			'Registration is currently disabled.'        => 'पंजीकरण अभी अक्षम है।',
			'Join'                                       => 'जुड़ें',
			'Join to save likes, follow stories, and submit news.' => 'पसंद सहेजने, कहानियां फॉलो करने और समाचार सबमिट करने के लिए जुड़ें।',
			'Guest'                                      => 'अतिथि',

			// ---- Auth messages ---------------------------------------- //
			'Signed in successfully!'                    => 'सफलतापूर्वक साइन इन हो गए!',
			'Account created successfully!'             => 'खाता सफलतापूर्वक बनाया गया!',
			'You have been logged out successfully.'     => 'आप सफलतापूर्वक लॉग आउट हो गए।',
			'Session expired — please try again.'       => 'सत्र समाप्त हो गया — कृपया पुनः प्रयास करें।',
			'Invalid request.'                           => 'अमान्य अनुरोध।',
			'Email and password are required.'          => 'ईमेल और पासवर्ड आवश्यक हैं।',
			'No account found with that username or email.' => 'उस यूज़रनेम या ईमेल से कोई खाता नहीं मिला।',
			'No account found with that email. Please sign up to create one.' => 'उस ईमेल से कोई खाता नहीं मिला। कृपया साइन अप करें।',
			'Incorrect password. Please try again.'     => 'गलत पासवर्ड। कृपया पुनः प्रयास करें।',
			'Password must be at least 8 characters.'   => 'पासवर्ड कम से कम 8 अक्षर का होना चाहिए।',
			'That email is already registered. Try signing in or reset your password.' => 'यह ईमेल पहले से पंजीकृत है। साइन इन करें या पासवर्ड रीसेट करें।',
			'That username is already taken.'            => 'यह यूज़रनेम पहले से लिया जा चुका है।',
			'That username is already taken. Please choose another.' => 'यह यूज़रनेम पहले से लिया जा चुका है। कृपया दूसरा चुनें।',
			'Username is available!'                     => 'यूज़रनेम उपलब्ध है!',
			'Username must be at least 3 characters.'   => 'यूज़रनेम कम से कम 3 अक्षर का होना चाहिए।',
			'Username can only contain letters, numbers, spaces, _, -, and .' => 'यूज़रनेम में केवल अक्षर, अंक, रिक्त स्थान, _, -, और . हो सकते हैं।',
			'Please choose a username.'                  => 'कृपया एक यूज़रनेम चुनें।',
			'Please enter a valid email address.'        => 'कृपया एक वैध ईमेल पता दर्ज करें।',
			'Please enter your username and password.'   => 'कृपया अपना यूज़रनेम और पासवर्ड दर्ज करें।',
			'Please fill in %s.'                         => 'कृपया %s भरें।',
			'3–60 characters: letters, numbers, _ - .'  => '3–60 अक्षर: अक्षर, अंक, _ - .',

			// ---- Membership ------------------------------------------- //
			'Premium'                                    => 'प्रीमियम',
			'Premium Member'                             => 'प्रीमियम सदस्य',
			'Member'                                     => 'सदस्य',
			'Member since %s'                            => '%s से सदस्य',
			'Subscriber'                                 => 'सब्सक्राइबर',

			// ---- Article / Single post --------------------------------- //
			'By'                                         => 'द्वारा',
			'By %s'                                      => '%s द्वारा',
			'min read'                                   => 'मिनट पढ़ें',
			'min'                                        => 'मि.',
			'views'                                      => 'व्यूज़',
			'Read more'                                  => 'और पढ़ें',
			'View all posts'                             => 'सभी पोस्ट देखें',
			'View All'                                   => 'सभी देखें',
			'View all %d'                                => 'सभी %d देखें',
			'Related Articles'                           => 'संबंधित लेख',
			'Pages:'                                     => 'पृष्ठ:',
			'Next'                                       => 'अगला',
			'Previous'                                   => 'पिछला',
			'Next slide'                                 => 'अगला स्लाइड',
			'Previous slide'                             => 'पिछला स्लाइड',
			'Go to slide %d'                             => 'स्लाइड %d पर जाएं',
			'Play video: %s'                             => 'वीडियो चलाएं: %s',
			'Show less'                                  => 'कम दिखाएं',
			'Posted in'                                  => 'श्रेणी',
			'Tagged'                                     => 'टैग',
			'Edit <span class="screen-reader-text">%s</span>' => 'संपादित करें <span class="screen-reader-text">%s</span>',

			// ---- Sharing ---------------------------------------------- //
			'Share:'                                     => 'शेयर करें:',
			'Share on Facebook'                          => 'फेसबुक पर शेयर करें',
			'Share on Twitter'                           => 'ट्विटर पर शेयर करें',
			'Share on LinkedIn'                          => 'लिंक्डइन पर शेयर करें',
			'Share on WhatsApp'                          => 'व्हाट्सएप पर शेयर करें',
			'Share via Email'                            => 'ईमेल से शेयर करें',
			'Copy link'                                  => 'लिंक कॉपी करें',
			'Save'                                       => 'सहेजें',
			'Saved'                                      => 'सहेजा गया',
			'Save to favorites'                          => 'पसंदीदा में सहेजें',
			'Remove from favorites'                      => 'पसंदीदा से हटाएं',

			// ---- Comments --------------------------------------------- //
			'Leave a Comment'                            => 'टिप्पणी करें',
			'Leave a Comment<span class="screen-reader-text"> on %s</span>' => 'टिप्पणी करें<span class="screen-reader-text"> %s पर</span>',
			'comments'                                   => 'टिप्पणियां',
			'Comments are closed.'                       => 'टिप्पणियां बंद हैं।',
			'No comments yet.'                           => 'अभी तक कोई टिप्पणी नहीं।',
			'&larr; Older Comments'                      => '← पुरानी टिप्पणियां',
			'Newer Comments &rarr;'                      => 'नई टिप्पणियां →',
			'Name'                                       => 'नाम',
			'Comment'                                    => 'टिप्पणी',
			'Website'                                    => 'वेबसाइट',

			// ---- Homepage sections ------------------------------------ //
			'Latest News'                                => 'ताज़ा समाचार',
			'Fresh Reads'                                => 'ताज़ा पढ़ें',
			'Latest'                                     => 'ताज़ा',
			'Featured Posts'                             => 'विशेष पोस्ट',
			'All news'                                   => 'सभी समाचार',
			'See all'                                    => 'सभी देखें',
			'No posts found.'                            => 'कोई पोस्ट नहीं मिली।',
			'No posts yet.'                              => 'अभी कोई पोस्ट नहीं।',
			'Nothing Found'                              => 'कुछ नहीं मिला',
			'Nothing here yet — start exploring!'        => 'अभी यहां कुछ नहीं — खोजना शुरू करें!',

			// ---- Tipline / pitch -------------------------------------- //
			'Pitch a story'                              => 'कहानी भेजें',
			'Sign in to pitch your story.'               => 'अपनी कहानी पिच करने के लिए साइन इन करें।',
			'Our editors review every story before it goes live.' => 'हमारे संपादक हर कहानी प्रकाशित होने से पहले समीक्षा करते हैं।',
			'Story headline'                             => 'कहानी की सुर्खी',
			'Your story headline…'                       => 'आपकी कहानी की सुर्खी…',
			'Tell us about the story…'                   => 'हमें कहानी के बारे में बताएं…',
			'How story submissions work'                 => 'कहानी सबमिशन कैसे काम करती है',
			'Send Message'                               => 'संदेश भेजें',
			'Send a message'                             => 'संदेश भेजें',
			'YouTube URL'                                => 'यूट्यूब URL',
			'YouTube Video'                              => 'यूट्यूब वीडियो',
			'Duration'                                   => 'अवधि',

			// ---- Account / profile ------------------------------------ //
			'Your reading activity'                      => 'आपकी पढ़ने की गतिविधि',
			'Track your reading history, likes, comments, and shares.' => 'अपना पढ़ने का इतिहास, पसंद, टिप्पणियां और शेयर ट्रैक करें।',
			'Recently Read'                              => 'हाल में पढ़े',
			'Liked Posts'                                => 'पसंद किए पोस्ट',
			'Liked: %s'                                  => 'पसंद: %s',
			'Saved / Favorites'                          => 'सहेजे / पसंदीदा',
			'Saved: %s'                                  => 'सहेजे: %s',
			'Your Comments'                              => 'आपकी टिप्पणियां',
			'Shared Posts'                               => 'शेयर किए पोस्ट',
			'Shared: %s'                                 => 'शेयर: %s',
			'Articles'                                   => 'लेख',
			'Articles by %s'                             => '%s के लेख',

			// ---- Contact form ----------------------------------------- //
			'Contact form'                               => 'संपर्क फ़ॉर्म',
			'Your name'                                  => 'आपका नाम',
			'Your email address'                         => 'आपका ईमेल पता',
			'Your message…'                              => 'आपका संदेश…',
			'Message'                                    => 'संदेश',
			'Notes'                                      => 'नोट्स',
			'Thank you! Your message has been sent.'     => 'धन्यवाद! आपका संदेश भेज दिया गया है।',
			'We would love to hear from you.'            => 'हम आपसे सुनना चाहते हैं।',
			'Follow us'                                  => 'हमें फॉलो करें',

			// ---- Footer ----------------------------------------------- //
			'Sections'                                   => 'अनुभाग',
			'Company'                                    => 'कंपनी',
			'© %1$s %2$s. All rights reserved.'         => '© %1$s %2$s। सर्वाधिकार सुरक्षित।',
			'Cookie Preferences'                        => 'कुकी प्राथमिकताएं',
			'Manage cookie preferences'                  => 'कुकी प्राथमिकताएं प्रबंधित करें',
			'Legal'                                      => 'कानूनी',
			'Privacy'                                    => 'गोपनीयता',
			'Advertise'                                  => 'विज्ञापन',
			'Community'                                  => 'समुदाय',
			'Editorial'                                  => 'संपादकीय',
			'Press'                                      => 'प्रेस',
			'About Us'                                   => 'हमारे बारे में',
			'Cookies Policy'                             => 'कुकी नीति',

			// ---- Cookie consent banner -------------------------------- //
			'We use cookies'                             => 'हम कुकीज़ का उपयोग करते हैं',
			'Accept all cookies'                         => 'सभी कुकीज़ स्वीकार करें',
			'Essential only'                             => 'केवल आवश्यक',
			'Cookie consent'                             => 'कुकी सहमति',

			// ---- Newsletter ------------------------------------------ //
			'Join'                                       => 'जुड़ें',
			'Daily briefing'                             => 'दैनिक ब्रीफिंग',

			// ---- Weather widget -------------------------------------- //
			'Weather'                                    => 'मौसम',
			'Loading forecast…'                          => 'पूर्वानुमान लोड हो रहा है…',
			'No forecast data.'                          => 'कोई पूर्वानुमान डेटा नहीं।',
			'Location search is disabled.'               => 'स्थान खोज अक्षम है।',
			'Could not find location.'                   => 'स्थान नहीं मिल सका।',
			'City not found.'                            => 'शहर नहीं मिला।',
			'Weather service unavailable.'               => 'मौसम सेवा अनुपलब्ध है।',
			'Weather…'                                   => 'मौसम…',
			'Clear sky'                                  => 'साफ आसमान',
			'Mainly clear'                               => 'मुख्यतः साफ',
			'Partly cloudy'                              => 'आंशिक रूप से बादल',
			'Overcast'                                   => 'बादल छाए',
			'Foggy'                                      => 'कोहरा',
			'Light drizzle'                              => 'हल्की बूंदाबांदी',
			'Rain'                                       => 'बारिश',
			'Heavy rain'                                 => 'भारी बारिश',
			'Snow'                                       => 'बर्फ',
			'Showers'                                    => 'बौछार',
			'Thunderstorm'                               => 'तूफान',
			'Variable'                                   => 'अनिश्चित',

			// ---- Archive / 404 --------------------------------------- //
			'Page Not Found'                             => 'पृष्ठ नहीं मिला',
			'Back to Homepage'                           => 'मुखपृष्ठ पर वापस',
			'Popular Articles'                           => 'लोकप्रिय लेख',
			'Breadcrumbs'                                => 'ब्रेडक्रम्ब',
			'Explore Topics'                             => 'विषय एक्सप्लोर करें',

			// ---- Topic/tag pills -------------------------------------- //
			'Login & sign up'                            => 'लॉगिन और साइन अप',
			'Field'                                      => 'फ़ील्ड',
			'Required'                                   => 'आवश्यक',
			'Show on sign-up'                            => 'साइन-अप पर दिखाएं',
			'Always required'                            => 'हमेशा आवश्यक',
			'Always shown'                               => 'हमेशा दिखाया जाता है',
			'Additional fields'                          => 'अतिरिक्त फ़ील्ड',
			'One field per line:'                        => 'प्रति पंक्ति एक फ़ील्ड:',

			// ---- Misc site taglines (homepage hero) ------------------- //
			'stories you actually want to read'          => 'खबरें जो आप वाकई पढ़ना चाहते हैं',
			'verified reporting you can trust'           => 'सत्यापित रिपोर्टिंग जिस पर आप भरोसा कर सकते हैं',
			'readers, members, and contributors together' => 'पाठक, सदस्य और योगदानकर्ता एक साथ',
			'Monthly readers'                            => 'मासिक पाठक',
			'Reporters worldwide'                        => 'दुनिया भर के संवाददाता',
			'Beats covered daily'                        => 'रोज़ाना कवर किए जाने वाले विषय',
			'Founded'                                    => 'स्थापित',
			'Design matters'                             => 'डिज़ाइन मायने रखता है',
			'Truth first'                                => 'सच सबसे पहले',
			'Our Story'                                  => 'हमारी कहानी',
			'Our Values'                                 => 'हमारे मूल्य',

			// ---- JS dynamic strings (via neonewsData.i18n) ------------ //
			'Loading...'                                 => 'लोड हो रहा है...',
			'An error occurred.'                         => 'एक त्रुटि हुई।',
			'Are you sure you want to log out?'          => 'क्या आप वाकई लॉग आउट करना चाहते हैं?',
			'Sign in to like this post'                  => 'इस पोस्ट को पसंद करने के लिए साइन इन करें',
			'Sign in to save this post'                  => 'इस पोस्ट को सहेजने के लिए साइन इन करें',
			'Close video'                                => 'वीडियो बंद करें',
			'Copied!'                                    => 'कॉपी हो गया!',
			'Please complete the CAPTCHA verification.'  => 'कृपया CAPTCHA सत्यापन पूरा करें।',
			'Change location'                            => 'स्थान बदलें',
			'Use my location'                            => 'मेरा स्थान उपयोग करें',
			'Finding your area…'                         => 'आपका क्षेत्र ढूंढ रहे हैं…',
			'Your area'                                  => 'आपका क्षेत्र',
			'Search city…'                               => 'शहर खोजें…',
			'No matching city found.'                    => 'कोई मेल खाने वाला शहर नहीं मिला।',
			'Location permission denied — search your city instead.' => 'स्थान अनुमति अस्वीकृत — अपना शहर खोजें।',
			'Reset to default'                           => 'डिफ़ॉल्ट पर रीसेट करें',
			'Saved only on this device. Never shared.'   => 'केवल इस डिवाइस पर सहेजा गया। कभी शेयर नहीं किया जाता।',

			// ---- Misc ------------------------------------------------ //
			' · '                                        => ' · ',
			', '                                         => ', ',
		);
	}

	/* ================================================================== */
	/*  MARATHI (mr)                                                       */
	/* ================================================================== */

	private static function marathi() {
		return array(
			// ---- Navigation & header ----------------------------------- //
			'Skip to content'                             => 'सामग्रीवर जा',
			'Search'                                      => 'शोधा',
			'Search stories, topics, authors…'           => 'बातम्या, विषय, लेखक शोधा…',
			'Search stories…'                            => 'बातम्या शोधा…',
			'Search...'                                   => 'शोधा...',
			'Search Results'                             => 'शोध निकाल',
			'Search Results for: %s'                     => '%s साठी शोध निकाल',
			'Search unavailable, try again.'             => 'शोध अनुपलब्ध, पुन्हा प्रयत्न करा.',
			'Type at least 2 letters.'                   => 'किमान 2 अक्षरे टाइप करा.',
			'Toggle dark mode'                           => 'डार्क मोड टॉगल करा',
			'Menu'                                       => 'मेनू',
			'Close menu'                                 => 'मेनू बंद करा',
			'Close'                                      => 'बंद करा',
			'Primary'                                    => 'मुख्य',
			'Mobile menu'                                => 'मोबाइल मेनू',
			'Back to top'                                => 'वरती जा',
			'Home'                                       => 'मुखपृष्ठ',

			// ---- Breaking news ----------------------------------------- //
			'LIVE'                                       => 'लाइव्ह',
			'Breaking'                                   => 'ब्रेकिंग',

			// ---- Auth / Sign in --------------------------------------- //
			'Sign In'                                    => 'साइन इन करा',
			'Sign in'                                    => 'साइन इन करा',
			'Sign up'                                    => 'साइन अप करा',
			'Sign in to like'                            => 'आवडण्यासाठी साइन इन करा',
			'Sign in to save'                            => 'जतन करण्यासाठी साइन इन करा',
			'Sign in to pitch'                           => 'पिच करण्यासाठी साइन इन करा',
			'Sign in to pitch your story.'               => 'तुमची बातमी पिच करण्यासाठी साइन इन करा.',
			'Sign in to track your reading, likes, and comments.' => 'वाचन, आवडी आणि टिप्पण्या ट्रॅक करण्यासाठी साइन इन करा.',
			'Sign in to view your account'               => 'खाते पाहण्यासाठी साइन इन करा',
			'Sign in to like posts.'                     => 'पोस्ट आवडण्यासाठी साइन इन करा.',
			'Sign in to save posts.'                     => 'पोस्ट जतन करण्यासाठी साइन इन करा.',
			'Sign-up fields'                             => 'साइन-अप फील्ड',
			'Show Sign Up tab and registration buttons'  => 'साइन अप टॅब आणि नोंदणी बटणे दाखवा',
			'My Activity'                                => 'माझी क्रिया',
			'Profile'                                    => 'प्रोफाइल',
			'Log Out'                                    => 'लॉग आउट',
			'Welcome back'                               => 'पुन्हा स्वागत',
			'Create Account'                             => 'खाते तयार करा',
			'Create an account'                          => 'खाते तयार करा',
			'Create your account'                        => 'तुमचे खाते तयार करा',
			'Already have an account?'                   => 'आधीच खाते आहे?',
			'Back to sign in'                            => 'साइन इनवर परत',
			'Remember me'                                => 'मला लक्षात ठेवा',
			'Email'                                      => 'ईमेल',
			'Email address'                              => 'ईमेल पत्ता',
			'Email or username'                          => 'ईमेल किंवा युजरनेम',
			'Password'                                   => 'पासवर्ड',
			'Forgot password?'                           => 'पासवर्ड विसरलात?',
			'Reset your password'                        => 'पासवर्ड रीसेट करा',
			'Send reset link'                            => 'रीसेट लिंक पाठवा',
			'Username'                                   => 'युजरनेम',
			'First name'                                 => 'पहिले नाव',
			'Last name'                                  => 'आडनाव',
			'Education'                                  => 'शिक्षण',
			'Occupation'                                 => 'व्यवसाय',
			'Show password'                              => 'पासवर्ड दाखवा',
			'User logs in with email or username'        => 'वापरकर्ता ईमेल किंवा युजरनेमने लॉगिन करतो',
			'(uncheck to auto-generate username from email)' => '(ईमेलवरून युजरनेम आपोआप तयार करण्यासाठी अनचेक करा)',
			'Allow registration'                         => 'नोंदणीस परवानगी द्या',
			'Registration is currently disabled.'        => 'नोंदणी सध्या अक्षम आहे.',
			'Join'                                       => 'सामील व्हा',
			'Join to save likes, follow stories, and submit news.' => 'आवडी जतन करण्यासाठी, बातम्या फॉलो करण्यासाठी आणि बातम्या सबमिट करण्यासाठी सामील व्हा.',
			'Guest'                                      => 'पाहुणे',

			// ---- Auth messages ---------------------------------------- //
			'Signed in successfully!'                    => 'यशस्वीरित्या साइन इन झाले!',
			'Account created successfully!'             => 'खाते यशस्वीरित्या तयार झाले!',
			'You have been logged out successfully.'     => 'तुम्ही यशस्वीरित्या लॉग आउट झालात.',
			'Session expired — please try again.'       => 'सत्र संपले — कृपया पुन्हा प्रयत्न करा.',
			'Invalid request.'                           => 'अवैध विनंती.',
			'Email and password are required.'          => 'ईमेल आणि पासवर्ड आवश्यक आहेत.',
			'No account found with that username or email.' => 'त्या युजरनेम किंवा ईमेलशी कोणतेही खाते सापडले नाही.',
			'No account found with that email. Please sign up to create one.' => 'त्या ईमेलशी कोणतेही खाते सापडले नाही. कृपया साइन अप करा.',
			'Incorrect password. Please try again.'     => 'चुकीचा पासवर्ड. कृपया पुन्हा प्रयत्न करा.',
			'Password must be at least 8 characters.'   => 'पासवर्ड किमान 8 अक्षरांचा असावा.',
			'That email is already registered. Try signing in or reset your password.' => 'हा ईमेल आधीच नोंदणीकृत आहे. साइन इन करा किंवा पासवर्ड रीसेट करा.',
			'That username is already taken.'            => 'हा युजरनेम आधीच घेतला आहे.',
			'That username is already taken. Please choose another.' => 'हा युजरनेम आधीच घेतला आहे. कृपया दुसरा निवडा.',
			'Username is available!'                     => 'युजरनेम उपलब्ध आहे!',
			'Username must be at least 3 characters.'   => 'युजरनेम किमान 3 अक्षरांचा असावा.',
			'Username can only contain letters, numbers, spaces, _, -, and .' => 'युजरनेममध्ये फक्त अक्षरे, अंक, रिकाम्या जागा, _, -, आणि . असू शकतात.',
			'Please choose a username.'                  => 'कृपया युजरनेम निवडा.',
			'Please enter a valid email address.'        => 'कृपया वैध ईमेल पत्ता टाका.',
			'Please enter your username and password.'   => 'कृपया युजरनेम आणि पासवर्ड टाका.',
			'Please fill in %s.'                         => 'कृपया %s भरा.',
			'3–60 characters: letters, numbers, _ - .'  => '3–60 अक्षरे: अक्षरे, अंक, _ - .',

			// ---- Membership ------------------------------------------- //
			'Premium'                                    => 'प्रीमियम',
			'Premium Member'                             => 'प्रीमियम सदस्य',
			'Member'                                     => 'सदस्य',
			'Member since %s'                            => '%s पासून सदस्य',
			'Subscriber'                                 => 'सदस्यता घेणारा',

			// ---- Article / Single post --------------------------------- //
			'By'                                         => 'यांनी',
			'By %s'                                      => '%s यांनी',
			'min read'                                   => 'मि. वाचन',
			'min'                                        => 'मि.',
			'views'                                      => 'दृश्ये',
			'Read more'                                  => 'अधिक वाचा',
			'View all posts'                             => 'सर्व पोस्ट पहा',
			'View All'                                   => 'सर्व पहा',
			'View all %d'                                => 'सर्व %d पहा',
			'Related Articles'                           => 'संबंधित लेख',
			'Pages:'                                     => 'पृष्ठे:',
			'Next'                                       => 'पुढे',
			'Previous'                                   => 'मागील',
			'Next slide'                                 => 'पुढील स्लाइड',
			'Previous slide'                             => 'मागील स्लाइड',
			'Go to slide %d'                             => 'स्लाइड %d वर जा',
			'Play video: %s'                             => 'व्हिडिओ चालवा: %s',
			'Show less'                                  => 'कमी दाखवा',
			'Posted in'                                  => 'श्रेणी',
			'Tagged'                                     => 'टॅग',
			'Edit <span class="screen-reader-text">%s</span>' => 'संपादित करा <span class="screen-reader-text">%s</span>',

			// ---- Sharing ---------------------------------------------- //
			'Share:'                                     => 'शेअर करा:',
			'Share on Facebook'                          => 'फेसबुकवर शेअर करा',
			'Share on Twitter'                           => 'ट्विटरवर शेअर करा',
			'Share on LinkedIn'                          => 'लिंक्डइनवर शेअर करा',
			'Share on WhatsApp'                          => 'व्हॉट्सअ‍ॅपवर शेअर करा',
			'Share via Email'                            => 'ईमेलद्वारे शेअर करा',
			'Copy link'                                  => 'लिंक कॉपी करा',
			'Save'                                       => 'जतन करा',
			'Saved'                                      => 'जतन केले',
			'Save to favorites'                          => 'आवडींमध्ये जतन करा',
			'Remove from favorites'                      => 'आवडींमधून काढा',

			// ---- Comments --------------------------------------------- //
			'Leave a Comment'                            => 'टिप्पणी करा',
			'Leave a Comment<span class="screen-reader-text"> on %s</span>' => 'टिप्पणी करा<span class="screen-reader-text"> %s वर</span>',
			'comments'                                   => 'टिप्पण्या',
			'Comments are closed.'                       => 'टिप्पण्या बंद आहेत.',
			'No comments yet.'                           => 'अद्याप टिप्पण्या नाहीत.',
			'&larr; Older Comments'                      => '← जुन्या टिप्पण्या',
			'Newer Comments &rarr;'                      => 'नवीन टिप्पण्या →',
			'Name'                                       => 'नाव',
			'Comment'                                    => 'टिप्पणी',
			'Website'                                    => 'वेबसाइट',

			// ---- Homepage sections ------------------------------------ //
			'Latest News'                                => 'ताज्या बातम्या',
			'Fresh Reads'                                => 'ताजे वाचन',
			'Latest'                                     => 'ताजे',
			'Featured Posts'                             => 'वैशिष्ट्यीकृत पोस्ट',
			'All news'                                   => 'सर्व बातम्या',
			'See all'                                    => 'सर्व पहा',
			'No posts found.'                            => 'कोणतीही पोस्ट सापडली नाही.',
			'No posts yet.'                              => 'अद्याप पोस्ट नाही.',
			'Nothing Found'                              => 'काहीही सापडले नाही',
			'Nothing here yet — start exploring!'        => 'अजून इथे काही नाही — एक्सप्लोर सुरू करा!',

			// ---- Tipline / pitch -------------------------------------- //
			'Pitch a story'                              => 'बातमी पाठवा',
			'Sign in to pitch your story.'               => 'तुमची बातमी पिच करण्यासाठी साइन इन करा.',
			'Our editors review every story before it goes live.' => 'आमचे संपादक प्रत्येक बातमी प्रकाशित होण्यापूर्वी तपासतात.',
			'Story headline'                             => 'बातमीचे शीर्षक',
			'Your story headline…'                       => 'तुमच्या बातमीचे शीर्षक…',
			'Tell us about the story…'                   => 'आम्हाला बातमीबद्दल सांगा…',
			'How story submissions work'                 => 'बातमी सबमिशन कसे काम करते',
			'Send Message'                               => 'संदेश पाठवा',
			'Send a message'                             => 'संदेश पाठवा',
			'YouTube URL'                                => 'यूट्यूब URL',
			'YouTube Video'                              => 'यूट्यूब व्हिडिओ',
			'Duration'                                   => 'कालावधी',

			// ---- Account / profile ------------------------------------ //
			'Your reading activity'                      => 'तुमची वाचन क्रिया',
			'Track your reading history, likes, comments, and shares.' => 'वाचन इतिहास, आवडी, टिप्पण्या आणि शेअर ट्रॅक करा.',
			'Recently Read'                              => 'नुकतेच वाचलेले',
			'Liked Posts'                                => 'आवडलेले पोस्ट',
			'Liked: %s'                                  => 'आवडलेले: %s',
			'Saved / Favorites'                          => 'जतन / आवडी',
			'Saved: %s'                                  => 'जतन: %s',
			'Your Comments'                              => 'तुमच्या टिप्पण्या',
			'Shared Posts'                               => 'शेअर केलेले पोस्ट',
			'Shared: %s'                                 => 'शेअर: %s',
			'Articles'                                   => 'लेख',
			'Articles by %s'                             => '%s यांचे लेख',

			// ---- Contact form ----------------------------------------- //
			'Contact form'                               => 'संपर्क फॉर्म',
			'Your name'                                  => 'तुमचे नाव',
			'Your email address'                         => 'तुमचा ईमेल पत्ता',
			'Your message…'                              => 'तुमचा संदेश…',
			'Message'                                    => 'संदेश',
			'Notes'                                      => 'नोंदी',
			'Thank you! Your message has been sent.'     => 'धन्यवाद! तुमचा संदेश पाठवला गेला.',
			'We would love to hear from you.'            => 'आम्हाला तुमच्याकडून ऐकायला आवडेल.',
			'Follow us'                                  => 'आम्हाला फॉलो करा',

			// ---- Footer ----------------------------------------------- //
			'Sections'                                   => 'विभाग',
			'Company'                                    => 'कंपनी',
			'© %1$s %2$s. All rights reserved.'         => '© %1$s %2$s. सर्व हक्क राखीव.',
			'Cookie Preferences'                        => 'कुकी प्राधान्ये',
			'Manage cookie preferences'                  => 'कुकी प्राधान्ये व्यवस्थापित करा',
			'Legal'                                      => 'कायदेशीर',
			'Privacy'                                    => 'गोपनीयता',
			'Advertise'                                  => 'जाहिरात',
			'Community'                                  => 'समुदाय',
			'Editorial'                                  => 'संपादकीय',
			'Press'                                      => 'प्रेस',
			'About Us'                                   => 'आमच्याबद्दल',
			'Cookies Policy'                             => 'कुकी धोरण',

			// ---- Cookie consent banner -------------------------------- //
			'We use cookies'                             => 'आम्ही कुकीज वापरतो',
			'Accept all cookies'                         => 'सर्व कुकीज स्वीकारा',
			'Essential only'                             => 'फक्त आवश्यक',
			'Cookie consent'                             => 'कुकी संमती',

			// ---- Newsletter ------------------------------------------ //
			'Daily briefing'                             => 'दैनिक ब्रीफिंग',
			'Subscribe'                                  => 'सदस्यता घ्या',
			'Stay in the loop'                           => 'अपडेट राहा',
			'Get the morning briefing'                   => 'सकाळची ब्रीफिंग मिळवा',
			'Top stories in your inbox — free, unsubscribe anytime.' => 'शीर्ष बातम्या तुमच्या इनबॉक्समध्ये — मोफत, केव्हाही अनसब्सक्राइब करा.',

			// ---- Weather widget -------------------------------------- //
			'Weather'                                    => 'हवामान',
			'Loading forecast…'                          => 'अंदाज लोड होत आहे…',
			'No forecast data.'                          => 'अंदाज डेटा नाही.',
			'Location search is disabled.'               => 'स्थान शोध अक्षम आहे.',
			'Could not find location.'                   => 'स्थान सापडले नाही.',
			'City not found.'                            => 'शहर सापडले नाही.',
			'Weather service unavailable.'               => 'हवामान सेवा अनुपलब्ध आहे.',
			'Weather…'                                   => 'हवामान…',
			'Clear sky'                                  => 'स्वच्छ आकाश',
			'Mainly clear'                               => 'मुख्यतः स्वच्छ',
			'Partly cloudy'                              => 'अंशतः ढगाळ',
			'Overcast'                                   => 'ढगाळ',
			'Foggy'                                      => 'धुके',
			'Light drizzle'                              => 'हलकी रिमझिम',
			'Rain'                                       => 'पाऊस',
			'Heavy rain'                                 => 'मुसळधार पाऊस',
			'Snow'                                       => 'बर्फ',
			'Showers'                                    => 'सरींचा पाऊस',
			'Thunderstorm'                               => 'वादळ',
			'Variable'                                   => 'अनिश्चित',

			// ---- Archive / 404 --------------------------------------- //
			'Page Not Found'                             => 'पृष्ठ सापडले नाही',
			'Back to Homepage'                           => 'मुखपृष्ठावर परत',
			'Popular Articles'                           => 'लोकप्रिय लेख',
			'Breadcrumbs'                                => 'ब्रेडक्रम्ब',
			'Explore Topics'                             => 'विषय एक्सप्लोर करा',

			// ---- JS dynamic strings (via neonewsData.i18n) ------------ //
			'Loading...'                                 => 'लोड होत आहे...',
			'An error occurred.'                         => 'एक त्रुटी झाली.',
			'Are you sure you want to log out?'          => 'तुम्हाला खरोखर लॉग आउट करायचे आहे का?',
			'Sign in to like this post'                  => 'ही पोस्ट आवडण्यासाठी साइन इन करा',
			'Sign in to save this post'                  => 'ही पोस्ट जतन करण्यासाठी साइन इन करा',
			'Close video'                                => 'व्हिडिओ बंद करा',
			'Copied!'                                    => 'कॉपी झाले!',
			'Please complete the CAPTCHA verification.'  => 'कृपया CAPTCHA सत्यापन पूर्ण करा.',
			'Change location'                            => 'स्थान बदला',
			'Use my location'                            => 'माझे स्थान वापरा',
			'Finding your area…'                         => 'तुमचा परिसर शोधत आहे…',
			'Your area'                                  => 'तुमचा परिसर',
			'Search city…'                               => 'शहर शोधा…',
			'No matching city found.'                    => 'जुळणारे शहर सापडले नाही.',
			'Location permission denied — search your city instead.' => 'स्थान परवानगी नाकारली — त्याऐवजी शहर शोधा.',
			'Reset to default'                           => 'डीफॉल्टवर रीसेट करा',
			'Saved only on this device. Never shared.'   => 'फक्त या डिव्हाइसवर जतन केले. कधीही शेअर केले जात नाही.',

			// ---- Misc ------------------------------------------------ //
			'Field'                                      => 'फील्ड',
			'Required'                                   => 'आवश्यक',
			'Show on sign-up'                            => 'साइन-अपवर दाखवा',
			'Always required'                            => 'नेहमी आवश्यक',
			'Always shown'                               => 'नेहमी दाखवले जाते',
			'Additional fields'                          => 'अतिरिक्त फील्ड',
			'One field per line:'                        => 'प्रति ओळ एक फील्ड:',
			'Login & sign up'                            => 'लॉगिन आणि साइन अप',
			'stories you actually want to read'          => 'बातम्या ज्या तुम्हाला खरोखर वाचायच्या आहेत',
			'verified reporting you can trust'           => 'सत्यापित वार्तांकन ज्यावर तुम्ही विश्वास ठेवू शकता',
			'readers, members, and contributors together' => 'वाचक, सदस्य आणि योगदानकर्ते एकत्र',
			'Monthly readers'                            => 'मासिक वाचक',
			'Reporters worldwide'                        => 'जगभरातील वार्ताहर',
			'Beats covered daily'                        => 'रोज कव्हर केलेले विषय',
			'Founded'                                    => 'स्थापित',
			'Design matters'                             => 'डिझाइन महत्त्वाचे आहे',
			'Truth first'                                => 'सत्य सर्वप्रथम',
			'Our Story'                                  => 'आमची कहाणी',
			'Our Values'                                 => 'आमची मूल्ये',
			' · '                                        => ' · ',
			', '                                         => ', ',
		);
	}
}
