/* eslint-disable no-console */
/**
 * Script: version.
 *
 * Runs on `npm version` to sync the plugin header and readme.txt with package.json,
 * and to stamp the `= Unreleased =` changelog heading with the date and version.
 */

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

console.info( `Updated plugin version to ${ version }.` );
