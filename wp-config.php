<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'local' );

/** Database username */
define( 'DB_USER', 'root' );

/** Database password */
define( 'DB_PASSWORD', 'root' );

/** Database hostname */
define( 'DB_HOST', 'localhost' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          'x!v7=4e0dBrRq5wHOQO5]X{2u,TC#tOHsdaMA~hm40t;^[LeIX%]yNC.e+YmjQqO' );
define( 'SECURE_AUTH_KEY',   'L&K(~MfTJeU4Z#eg${}l`9R>l|<VzHiKIoceobA1IQzp.!!wH{XfuPjI{$(3))`?' );
define( 'LOGGED_IN_KEY',     '^Lm:I$dRHKa/FBt5Mh6a(Wu)<UT$@E]o(DPgAaA>T:f?wcG4pEo($%/z{h}9CnxO' );
define( 'NONCE_KEY',         '9@j<7=~{- Bs[}*R=I2JPf!PVOKa>*m9lP_n=(}jg7yHpO5+t ru=<~c>c5eJ]Q/' );
define( 'AUTH_SALT',         'P=RI!bA;vpFjrkusg=V&t<BqS?TlC7I.yO|/E3ES<BNBAP!4FE+ftx?0{.BLg>rV' );
define( 'SECURE_AUTH_SALT',  '^=l)A[y8)3k^o`+|^0S87z}/$Z4KnD4Dppi)NZ9t`}ih{Rkv77,[M$ohLZ@~d}?Z' );
define( 'LOGGED_IN_SALT',    'QzT POf|^xAY/$WD_J/#_JMf5{P;>M0(3w@5 in;|iR)C::z}r?L1g`IFE&dS]jT' );
define( 'NONCE_SALT',        'M@.g/E4Tr1!tXO%GpdFb^@$KbK)dooMvY>^WJ|5yAQ:T7n15YFJ:,Df{_uTSh9Xd' );
define( 'WP_CACHE_KEY_SALT', 'MY{1;-;Ea5_t(r( rv8Z*Gd4C+Z[0~$qBZO4-!j={sTFUeJ1G&u{D{*E}tkPFTR,' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'WP_ENVIRONMENT_TYPE', 'local' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
