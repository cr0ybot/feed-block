/* eslint-disable no-console */
/**
 * Script: version.
 *
 * Runs on `npm version` to sync the plugin header and readme.txt with
 * package.json, to stamp the `= Unreleased =` changelog heading with the date
 * and version, and to replace `NEXT_VERSION` placeholders (like
 * `@since NEXT_VERSION`) in the plugin code.
 */

const { execFileSync } = require( 'child_process' );
const fs = require( 'fs' );
const path = require( 'path' );

const root = path.resolve( __dirname, '..' );
const { version } = require( path.join( root, 'package.json' ) );
// The Swedish locale formats local dates as YYYY-MM-DD.
const date = new Date().toLocaleDateString( 'sv' );

const replacements = {
	'feed-block.php': [ [ /^(\s*\*\s*Version:\s*).+$/m, `$1${ version }` ] ],
	'readme.txt': [
		[ /^(Stable tag:\s*).+$/m, `$1${ version }` ],
		[ /^= Unreleased =$/m, `= ${ date } ${ version } =` ],
	],
};

for ( const [ file, pairs ] of Object.entries( replacements ) ) {
	const filePath = path.join( root, file );
	let contents = fs.readFileSync( filePath, 'utf8' );

	for ( const [ from, to ] of pairs ) {
		if ( ! from.test( contents ) ) {
			console.error( `No match for ${ from } in ${ file }.` );
			process.exit( 1 );
		}
		contents = contents.replace( from, to );
	}

	fs.writeFileSync( filePath, contents );
}

const codeFiles = execFileSync(
	'git',
	[ 'ls-files', '--', 'feed-block.php', 'includes', 'lib', 'src' ],
	{ cwd: root, encoding: 'utf8' }
)
	.split( '\n' )
	.filter( Boolean );

for ( const file of codeFiles ) {
	const filePath = path.join( root, file );
	const contents = fs.readFileSync( filePath, 'utf8' );

	if ( contents.includes( 'NEXT_VERSION' ) ) {
		fs.writeFileSync(
			filePath,
			contents.replaceAll( 'NEXT_VERSION', version )
		);
		console.info( `Replaced NEXT_VERSION in ${ file }.` );
	}
}

console.info( `Updated plugin version to ${ version }.` );
