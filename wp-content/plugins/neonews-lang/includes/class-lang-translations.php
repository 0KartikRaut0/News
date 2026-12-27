<?php
/**
 * Translation compiler & runtime loader.
 *
 * Stores translations as PHP arrays (fast, no .mo needed).
 * Hooks into WordPress gettext filters to swap strings at runtime
 * based on the active language cookie — no locale restart needed.
 *
 * @package NeoNews_Lang
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class NeoNews_Lang_Translations {

	/** Cached translations for the current request */
	private static $strings = null;

	public static function init() {
		// Only run on frontend when a non-English language is active.
		if ( is_admin() ) {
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

		// Hook into every gettext function WordPress uses.
		add_filter( 'gettext',              array( __CLASS__, 'translate' ), 99, 3 );
		add_filter( 'gettext_with_context', array( __CLASS__, 'translate_ctx' ), 99, 4 );
		add_filter( 'ngettext',             array( __CLASS__, 'translate_plural' ), 99, 5 );
	}

	/* ------------------------------------------------------------------ */
	/*  Gettext filters                                                    */
	/* ------------------------------------------------------------------ */

	public static function translate( $translation, $text, $domain ) {
		if ( 'neonews' !== $domain || empty( self::$strings ) ) {
			return $translation;
		}
		return self::$strings[ $text ] ?? $translation;
	}

	public static function translate_ctx( $translation, $text, $context, $domain ) {
		if ( 'neonews' !== $domain || empty( self::$strings ) ) {
			return $translation;
		}
		return self::$strings[ $text ] ?? $translation;
	}

	public static function translate_plural( $translation, $single, $plural, $number, $domain ) {
		if ( 'neonews' !== $domain || empty( self::$strings ) ) {
			return $translation;
		}
		$key = $number === 1 ? $single : $plural;
		return self::$strings[ $key ] ?? $translation;
	}

	/* ------------------------------------------------------------------ */
	/*  Translation tables                                                 */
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

	/* ------------------------------------------------------------------ */
	/*  Hindi (hi_IN)                                                      */
	/* ------------------------------------------------------------------ */

	private static function hindi() {
		return array(
			// Header & navigation
			'Skip to content'                        => 'सामग्री पर जाएं',
			'Search'                                 => 'खोजें',
			'Search stories, topics, authors…'      => 'समाचार, विषय, लेखक खोजें…',
			'Search stories…'                        => 'समाचार खोजें…',
			'Toggle dark mode'                       => 'डार्क मोड टॉगल करें',
			'Menu'                                   => 'मेनू',
			'Close menu'                             => 'मेनू बंद करें',
			'Primary'                                => 'मुख्य',
			'Mobile menu'                            => 'मोबाइल मेनू',
			'Sign In'                                => 'साइन इन करें',
			'Sign up'                                => 'साइन अप करें',
			'My Activity'                            => 'मेरी गतिविधि',
			'Profile'                                => 'प्रोफ़ाइल',
			'Log Out'                                => 'लॉग आउट',

			// Breaking news
			'LIVE'                                   => 'लाइव',
			'Breaking'                               => 'ब्रेकिंग',

			// Homepage hero
			"The day's most important stories,"      => 'आज की सबसे महत्वपूर्ण खबरें,',
			'curated for you.'                       => 'आपके लिए चुनी गई।',
			'Smart reporting from every beat. No noise, no filler — just signal.' => 'हर क्षेत्र की स्मार्ट रिपोर्टिंग। बिना शोर, बिना बेकार बातों के।',

			// Homepage sections
			'Read more'                              => 'और पढ़ें',
			'See all'                                => 'सभी देखें',
			'Latest News'                            => 'ताज़ा समाचार',
			'Fresh Reads'                            => 'ताज़ा पढ़ें',
			'Watch'                                  => 'देखें',
			'Original video reporting'               => 'मूल वीडियो रिपोर्टिंग',
			'Trending'                               => 'ट्रेंडिंग',
			'Popular'                                => 'लोकप्रिय',
			'Featured'                               => 'विशेष',
			'Exclusive'                              => 'एक्सक्लूसिव',
			'You might also like'                    => 'आपको यह भी पसंद आ सकता है',
			'Related stories'                        => 'संबंधित खबरें',

			// Tipline
			'Reader Tipline'                         => 'पाठक टिपलाइन',
			'Got a story we should cover?'           => 'क्या आपके पास कोई खबर है जो हमें कवर करनी चाहिए?',
			'Write it up and send it to our editors — approved stories go live on the site with your name.' => 'इसे लिखकर हमारे संपादकों को भेजें — स्वीकृत खबरें आपके नाम के साथ साइट पर लाइव होती हैं।',
			'Pitch a story'                          => 'कहानी भेजें',
			'Continue to write'                      => 'लिखना जारी रखें',
			'Unlock with Premium'                    => 'प्रीमियम से अनलॉक करें',
			'Pitching stories is a Premium member feature.' => 'खबर भेजना प्रीमियम सदस्य सुविधा है।',

			// Article / Single post
			'By'                                     => 'द्वारा',
			'Published'                              => 'प्रकाशित',
			'Updated'                                => 'अपडेट किया',
			'Share'                                  => 'शेयर करें',
			'Share on WhatsApp'                      => 'व्हाट्सएप पर शेयर करें',
			'Share on Facebook'                      => 'फेसबुक पर शेयर करें',
			'Share on Twitter'                       => 'ट्विटर पर शेयर करें',
			'Copy link'                              => 'लिंक कॉपी करें',
			'Link copied!'                           => 'लिंक कॉपी हो गया!',
			'Like'                                   => 'पसंद',
			'Liked'                                  => 'पसंद किया',
			'Save'                                   => 'सहेजें',
			'Saved'                                  => 'सहेजा गया',
			'views'                                  => 'व्यूज़',
			'min read'                               => 'मिनट पढ़ें',
			'Story at a glance'                      => 'एक नज़र में खबर',
			'Back'                                   => 'वापस',

			// Comments / engagement
			'Leave a comment'                        => 'टिप्पणी करें',
			'Comments'                               => 'टिप्पणियां',
			'No comments yet'                        => 'अभी तक कोई टिप्पणी नहीं',

			// Footer
			'Independent news, written for people who want the full story without the noise.' => 'स्वतंत्र समाचार, उन लोगों के लिए जो बिना शोर के पूरी कहानी जानना चाहते हैं।',
			'Sections'                               => 'अनुभाग',
			'Company'                                => 'कंपनी',
			'About'                                  => 'हमारे बारे में',
			'Contact'                                => 'संपर्क',
			'Careers'                                => 'करियर',
			'Advertise'                              => 'विज्ञापन',
			'Privacy Policy'                         => 'गोपनीयता नीति',
			'Terms of Service'                       => 'सेवा की शर्तें',
			'Cookie Policy'                          => 'कुकी नीति',
			'Subscribe'                              => 'सदस्यता लें',
			'Your email address'                     => 'आपका ईमेल पता',
			'Subscribe to our newsletter'            => 'हमारे न्यूज़लेटर की सदस्यता लें',
			'Get the top stories delivered to your inbox.' => 'शीर्ष समाचार अपने इनबॉक्स में पाएं।',
			'Subscribe now'                          => 'अभी सदस्यता लें',

			// Auth pages
			'Welcome back'                           => 'वापस स्वागत है',
			'Sign in to your account'                => 'अपने खाते में साइन इन करें',
			'Email'                                  => 'ईमेल',
			'Password'                               => 'पासवर्ड',
			'Forgot password?'                       => 'पासवर्ड भूल गए?',
			'Create an account'                      => 'खाता बनाएं',
			'Full name'                              => 'पूरा नाम',
			'Already have an account?'               => 'पहले से खाता है?',
			'Confirm password'                       => 'पासवर्ड की पुष्टि करें',

			// Membership
			'Premium'                                => 'प्रीमियम',
			'Upgrade to Premium'                     => 'प्रीमियम में अपग्रेड करें',
			'Premium member'                         => 'प्रीमियम सदस्य',
			'Free articles remaining'                => 'बची हुई मुफ्त खबरें',
			'You\'ve reached your free article limit' => 'आप अपनी मुफ्त खबरों की सीमा पर पहुंच गए हैं',

			// Search results
			'Search results for'                     => 'के लिए खोज परिणाम',
			'No results found'                       => 'कोई परिणाम नहीं मिला',
			'Try different keywords'                 => 'अलग कीवर्ड आज़माएं',

			// 404 / expiry
			'Page Not Found'                         => 'पृष्ठ नहीं मिला',
			'The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.' => 'जो पृष्ठ आप खोज रहे हैं वह हटाया जा सकता है, उसका नाम बदला गया हो सकता है, या अस्थायी रूप से अनुपलब्ध हो सकता है।',
			'Back to Homepage'                       => 'मुखपृष्ठ पर वापस',
			'Popular Articles'                       => 'लोकप्रिय लेख',
			'This news is no longer available'       => 'यह समाचार अब उपलब्ध नहीं है',

			// Sidebar widgets
			'Topic pills'                            => 'विषय',
			'Topics'                                 => 'विषय',
			'Weather'                                => 'मौसम',
			'Feels like'                             => 'महसूस होता है',
			'Humidity'                               => 'आर्द्रता',
			'Wind'                                   => 'हवा',

			// PWA / install
			'Add to home screen'                     => 'होम स्क्रीन पर जोड़ें',
			'Install app'                            => 'ऐप इंस्टॉल करें',
			'Install'                                => 'इंस्टॉल करें',
			'Not now'                                => 'अभी नहीं',

			// Cookie consent
			'We use cookies'                         => 'हम कुकीज़ का उपयोग करते हैं',
			'Accept'                                 => 'स्वीकार करें',
			'Decline'                                => 'अस्वीकार करें',
			'Cookie preferences'                     => 'कुकी प्राथमिकताएं',

			// General UI
			'Loading…'                               => 'लोड हो रहा है…',
			'Error'                                  => 'त्रुटि',
			'Close'                                  => 'बंद करें',
			'Next'                                   => 'अगला',
			'Previous'                               => 'पिछला',
			'More'                                   => 'और',
			'less'                                   => 'कम',
			'Yes'                                    => 'हां',
			'No'                                     => 'नहीं',
			'Submit'                                 => 'सबमिट करें',
			'Send'                                   => 'भेजें',
			'Cancel'                                 => 'रद्द करें',
			'Save changes'                           => 'परिवर्तन सहेजें',
			'Saved!'                                 => 'सहेजा गया!',
			'Home'                                   => 'होम',
			'Author'                                 => 'लेखक',
			'Category'                               => 'श्रेणी',
			'Tag'                                    => 'टैग',
			'Tags'                                   => 'टैग',
			'Date'                                   => 'तारीख',
			'ago'                                    => 'पहले',
		);
	}

	/* ------------------------------------------------------------------ */
	/*  Marathi (mr)                                                       */
	/* ------------------------------------------------------------------ */

	private static function marathi() {
		return array(
			// Header & navigation
			'Skip to content'                        => 'सामग्रीवर जा',
			'Search'                                 => 'शोधा',
			'Search stories, topics, authors…'      => 'बातम्या, विषय, लेखक शोधा…',
			'Search stories…'                        => 'बातम्या शोधा…',
			'Toggle dark mode'                       => 'डार्क मोड टॉगल करा',
			'Menu'                                   => 'मेनू',
			'Close menu'                             => 'मेनू बंद करा',
			'Primary'                                => 'मुख्य',
			'Mobile menu'                            => 'मोबाइल मेनू',
			'Sign In'                                => 'साइन इन करा',
			'Sign up'                                => 'साइन अप करा',
			'My Activity'                            => 'माझी क्रिया',
			'Profile'                                => 'प्रोफाइल',
			'Log Out'                                => 'लॉग आउट',

			// Breaking news
			'LIVE'                                   => 'लाइव्ह',
			'Breaking'                               => 'ब्रेकिंग',

			// Homepage hero
			"The day's most important stories,"      => 'आजच्या सर्वात महत्त्वाच्या बातम्या,',
			'curated for you.'                       => 'तुमच्यासाठी निवडलेल्या।',
			'Smart reporting from every beat. No noise, no filler — just signal.' => 'प्रत्येक क्षेत्रातील स्मार्ट रिपोर्टिंग। कोणताही आवाज नाही, फक्त महत्त्वाचे।',

			// Homepage sections
			'Read more'                              => 'अधिक वाचा',
			'See all'                                => 'सर्व पहा',
			'Latest News'                            => 'ताज्या बातम्या',
			'Fresh Reads'                            => 'ताजे वाचन',
			'Watch'                                  => 'पहा',
			'Original video reporting'               => 'मूळ व्हिडिओ वार्तांकन',
			'Trending'                               => 'ट्रेंडिंग',
			'Popular'                                => 'लोकप्रिय',
			'Featured'                               => 'वैशिष्ट्यीकृत',
			'Exclusive'                              => 'एक्सक्लुझिव्ह',
			'You might also like'                    => 'तुम्हाला हे देखील आवडेल',
			'Related stories'                        => 'संबंधित बातम्या',

			// Tipline
			'Reader Tipline'                         => 'वाचक टिपलाइन',
			'Got a story we should cover?'           => 'तुमच्याकडे अशी बातमी आहे जी आम्ही कव्हर करावी?',
			'Write it up and send it to our editors — approved stories go live on the site with your name.' => 'ती लिहा आणि आमच्या संपादकांना पाठवा — मंजूर बातम्या तुमच्या नावासह साइटवर लाइव्ह होतात।',
			'Pitch a story'                          => 'बातमी पाठवा',
			'Continue to write'                      => 'लिहित राहा',
			'Unlock with Premium'                    => 'प्रीमियमसह अनलॉक करा',
			'Pitching stories is a Premium member feature.' => 'बातमी पाठवणे ही प्रीमियम सदस्य सुविधा आहे।',

			// Article / Single post
			'By'                                     => 'यांनी',
			'Published'                              => 'प्रकाशित',
			'Updated'                                => 'अपडेट केले',
			'Share'                                  => 'शेअर करा',
			'Share on WhatsApp'                      => 'व्हॉट्सअ‍ॅपवर शेअर करा',
			'Share on Facebook'                      => 'फेसबुकवर शेअर करा',
			'Share on Twitter'                       => 'ट्विटरवर शेअर करा',
			'Copy link'                              => 'लिंक कॉपी करा',
			'Link copied!'                           => 'लिंक कॉपी झाली!',
			'Like'                                   => 'आवडले',
			'Liked'                                  => 'आवडले',
			'Save'                                   => 'जतन करा',
			'Saved'                                  => 'जतन केले',
			'views'                                  => 'दृश्ये',
			'min read'                               => 'मि. वाचन',
			'Story at a glance'                      => 'एका दृष्टीत बातमी',
			'Back'                                   => 'मागे',

			// Comments / engagement
			'Leave a comment'                        => 'टिप्पणी करा',
			'Comments'                               => 'टिप्पण्या',
			'No comments yet'                        => 'अद्याप टिप्पण्या नाहीत',

			// Footer
			'Independent news, written for people who want the full story without the noise.' => 'स्वतंत्र बातम्या, ज्यांना आवाजाशिवाय पूर्ण कथा हवी आहे त्यांच्यासाठी लिहिल्या आहेत।',
			'Sections'                               => 'विभाग',
			'Company'                                => 'कंपनी',
			'About'                                  => 'आमच्याबद्दल',
			'Contact'                                => 'संपर्क',
			'Careers'                                => 'करिअर',
			'Advertise'                              => 'जाहिरात',
			'Privacy Policy'                         => 'गोपनीयता धोरण',
			'Terms of Service'                       => 'सेवा अटी',
			'Cookie Policy'                          => 'कुकी धोरण',
			'Subscribe'                              => 'सदस्यता घ्या',
			'Your email address'                     => 'तुमचा ईमेल पत्ता',
			'Subscribe to our newsletter'            => 'आमच्या वृत्तपत्राची सदस्यता घ्या',
			'Get the top stories delivered to your inbox.' => 'शीर्ष बातम्या तुमच्या इनबॉक्समध्ये मिळवा।',
			'Subscribe now'                          => 'आत्ता सदस्यता घ्या',

			// Auth pages
			'Welcome back'                           => 'पुन्हा स्वागत आहे',
			'Sign in to your account'                => 'तुमच्या खात्यात साइन इन करा',
			'Email'                                  => 'ईमेल',
			'Password'                               => 'पासवर्ड',
			'Forgot password?'                       => 'पासवर्ड विसरलात?',
			'Create an account'                      => 'खाते तयार करा',
			'Full name'                              => 'पूर्ण नाव',
			'Already have an account?'               => 'आधीच खाते आहे?',
			'Confirm password'                       => 'पासवर्ड पुष्टी करा',

			// Membership
			'Premium'                                => 'प्रीमियम',
			'Upgrade to Premium'                     => 'प्रीमियमवर अपग्रेड करा',
			'Premium member'                         => 'प्रीमियम सदस्य',
			'Free articles remaining'                => 'उर्वरित मोफत लेख',
			'You\'ve reached your free article limit' => 'तुम्ही तुमच्या मोफत लेखांच्या मर्यादेपर्यंत पोहोचलात',

			// Search results
			'Search results for'                     => 'यासाठी शोध निकाल',
			'No results found'                       => 'कोणतेही निकाल सापडले नाहीत',
			'Try different keywords'                 => 'वेगळे कीवर्ड वापरून पहा',

			// 404 / expiry
			'Page Not Found'                         => 'पृष्ठ सापडले नाही',
			'The page you are looking for might have been removed, had its name changed, or is temporarily unavailable.' => 'तुम्ही शोधत असलेले पृष्ठ काढले गेले असेल, त्याचे नाव बदलले गेले असेल किंवा तात्पुरते अनुपलब्ध असेल।',
			'Back to Homepage'                       => 'मुखपृष्ठावर परत',
			'Popular Articles'                       => 'लोकप्रिय लेख',
			'This news is no longer available'       => 'ही बातमी आता उपलब्ध नाही',

			// Sidebar widgets
			'Topic pills'                            => 'विषय',
			'Topics'                                 => 'विषय',
			'Weather'                                => 'हवामान',
			'Feels like'                             => 'जाणवते',
			'Humidity'                               => 'आर्द्रता',
			'Wind'                                   => 'वारा',

			// PWA / install
			'Add to home screen'                     => 'होम स्क्रीनवर जोडा',
			'Install app'                            => 'अ‍ॅप इन्स्टॉल करा',
			'Install'                                => 'इन्स्टॉल करा',
			'Not now'                                => 'आत्ता नाही',

			// Cookie consent
			'We use cookies'                         => 'आम्ही कुकीज वापरतो',
			'Accept'                                 => 'स्वीकारा',
			'Decline'                                => 'नाकारा',
			'Cookie preferences'                     => 'कुकी प्राधान्ये',

			// General UI
			'Loading…'                               => 'लोड होत आहे…',
			'Error'                                  => 'त्रुटी',
			'Close'                                  => 'बंद करा',
			'Next'                                   => 'पुढे',
			'Previous'                               => 'मागील',
			'More'                                   => 'अधिक',
			'less'                                   => 'कमी',
			'Yes'                                    => 'होय',
			'No'                                     => 'नाही',
			'Submit'                                 => 'सबमिट करा',
			'Send'                                   => 'पाठवा',
			'Cancel'                                 => 'रद्द करा',
			'Save changes'                           => 'बदल जतन करा',
			'Saved!'                                 => 'जतन केले!',
			'Home'                                   => 'मुखपृष्ठ',
			'Author'                                 => 'लेखक',
			'Category'                               => 'श्रेणी',
			'Tag'                                    => 'टॅग',
			'Tags'                                   => 'टॅग',
			'Date'                                   => 'तारीख',
			'ago'                                    => 'पूर्वी',
		);
	}
}
